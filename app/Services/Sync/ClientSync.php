<?php

namespace App\Services\Sync;

use App\Models\SyncConflict;
use App\Models\SyncState;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * The PC's side of sync. Nothing moves until the user taps Pull or Push.
 *
 * Pull applies origin's rows: new rows are inserted, clean rows and origin-owned columns (schedules, earn rows)
 * are overwritten, and a row edited here and on origin becomes a SyncConflict and is left alone. Push sends every
 * dirty row with the version it was based on; origin rejects the whole push if any of them is out of date.
 */
class ClientSync
{
    private const TIMEOUT_SECONDS = 30;

    /** How long a status check is trusted before the next page load asks origin again. */
    private const STATUS_TTL_SECONDS = 60;

    private const CHECK_TIMEOUT_SECONDS = 2;

    public function __construct(private SyncRecords $records) {}

    /**
     * Badge counts for the nav. Asks origin for pending pulls at most once a minute, with a short timeout, so a
     * slow or offline origin never holds up a page.
     *
     * @return array{to_push: int, to_pull: int, conflicts: int, last_error: string|null}|null
     */
    public function badge(): ?array
    {
        if (! SyncConfig::isClient()) {
            return null;
        }

        $state = SyncState::current();

        if ($state->last_checked_at === null || $state->last_checked_at->diffInSeconds(now()) > self::STATUS_TTL_SECONDS) {
            $this->checkStatus($state);
        }

        return [
            'to_push' => $this->dirtyCount(),
            'to_pull' => $state->pending_pull,
            'conflicts' => SyncConflict::query()->count(),
            'last_error' => $state->last_error,
        ];
    }

    /**
     * @return int rows applied
     */
    public function pull(): int
    {
        $state = SyncState::current();

        return $this->recordingErrors($state, function () use ($state) {
            $response = $this->request(self::TIMEOUT_SECONDS)->get('/sync/pull', ['cursor' => $state->pulled_cursor])->throw()->json();

            DB::transaction(function () use ($response, $state) {
                SyncConfig::$applyingPull = true;

                try {
                    foreach ($response['changes'] as $change) {
                        $this->applyChange($change);
                    }
                } finally {
                    SyncConfig::$applyingPull = false;
                }

                // The cursor moves only after every row applied: a failed pull is simply retried from the same place.
                $state->forceFill(['pulled_cursor' => $response['cursor'], 'pending_pull' => 0, 'last_synced_at' => now()])->save();
            });

            return count($response['changes']);
        });
    }

    /**
     * Push every dirty row, then pull origin's recomputed schedules and earns. On a 409 the push changed nothing:
     * pull so the rejected rows show up as conflicts to resolve.
     *
     * @return array{accepted: int}|array{conflicts: int}
     */
    public function push(): array
    {
        $state = SyncState::current();
        $pending = $this->dirtyRows();

        $response = $this->recordingErrors($state, fn () => $this->request(self::TIMEOUT_SECONDS)->post('/sync/push', [
            'changes' => array_map(fn (array $row) => $row['change'], $pending),
        ]));

        if ($response->status() === 409) {
            $this->pull();

            return ['conflicts' => SyncConflict::query()->count()];
        }

        $this->recordingErrors($state, fn () => $response->throw());

        foreach ($pending as $row) {
            // ponytail: a row edited while the push was in flight is cleared too and waits for its next edit.
            // Compare updated_at before clearing if pushes ever get slow enough for that to happen.
            $row['model']->forceFill(['dirty' => false])->saveQuietly();
        }

        $this->pull();

        return ['accepted' => (int) $response->json('accepted')];
    }

    /**
     * Keep mine: the local row stays dirty and is rebased on origin's version, so the next push wins.
     * Keep theirs: origin's row overwrites the local one.
     */
    public function resolve(SyncConflict $conflict, bool $keepMine): void
    {
        DB::transaction(function () use ($conflict, $keepMine) {
            $model = $this->records->find($conflict->table, $conflict->uuid);
            $server = $conflict->server_data;

            if ($model !== null && $keepMine) {
                $model->forceFill(['version' => $server['version'], 'dirty' => true])->saveQuietly();
            }

            if (! $keepMine) {
                SyncConfig::$applyingPull = true;

                try {
                    $this->overwrite($conflict->table, $model ?? $this->records->newModel($conflict->table, $conflict->uuid), $server);
                } finally {
                    SyncConfig::$applyingPull = false;
                }
            }

            $conflict->delete();
        });
    }

    public function dirtyCount(): int
    {
        $count = 0;

        foreach ($this->records->tables() as $table) {
            $count += $this->dirtyQuery($table)->count();
        }

        return $count;
    }

    private function checkStatus(SyncState $state): void
    {
        try {
            $response = $this->request(self::CHECK_TIMEOUT_SECONDS)->get('/sync/status', ['cursor' => $state->pulled_cursor])->throw();
            $state->forceFill(['pending_pull' => (int) $response->json('pending_pull'), 'last_error' => null]);
        } catch (Throwable $exception) {
            $state->forceFill(['last_error' => $this->describe($exception)]);
        }

        $state->forceFill(['last_checked_at' => now()])->save();
    }

    /**
     * @param  array{table: string, uuid: string, version: int, deleted: bool, data: array<string, mixed>}  $change
     */
    private function applyChange(array $change): void
    {
        $table = $change['table'];

        if (! $this->records->exists($table)) {
            return;
        }

        $model = $this->records->find($table, $change['uuid']);

        if ($model === null) {
            $this->overwrite($table, $this->records->newModel($table, $change['uuid']), $change);

            return;
        }

        if (! $model->getAttribute('dirty') || ! $this->records->isEditable($table)) {
            $this->overwrite($table, $model, $change);

            return;
        }

        $local = $this->records->toChange($table, $model);
        $sameEdit = $local['deleted'] === $change['deleted']
            && $this->records->editableData($table, $local['data']) == $this->records->editableData($table, $change['data']);

        if ($sameEdit) {
            $this->overwrite($table, $model, $change);

            return;
        }

        // Origin's version differs from our base (it moved on, or was restored or swapped): keep the local edit, take
        // origin's schedule, and ask the user which edit wins.
        if ($change['version'] !== (int) $model->getAttribute('version')) {
            SyncConflict::query()->updateOrCreate(
                ['table' => $table, 'uuid' => $change['uuid']],
                ['base_version' => (int) $model->getAttribute('version'), 'server_data' => $change, 'client_data' => $local],
            );
        }

        $this->records->fill($table, $model, [...$change['data'], ...$this->records->editableData($table, $local['data'])], withOwned: true);
        $model->save();
    }

    /**
     * @param  array{version: int, deleted: bool, data: array<string, mixed>}  $change
     */
    private function overwrite(string $table, Model $model, array $change): void
    {
        $this->records->fill($table, $model, $change['data'], withOwned: true);
        $model->setAttribute('version', $change['version']);
        $model->setAttribute('dirty', false);

        if ($this->records->isEditable($table) && $table !== 'settings') {
            $model->setAttribute('deleted_at', $change['deleted'] ? ($model->getAttribute('deleted_at') ?? now()) : null);
        }

        $model->save();
    }

    /**
     * @return list<array{model: Model, change: array{table: string, uuid: string, base_version: int, deleted: bool, data: array<string, mixed>}}>
     */
    private function dirtyRows(): array
    {
        $rows = [];

        foreach ($this->records->tables() as $table) {
            foreach ($this->dirtyQuery($table)->get() as $model) {
                $change = $this->records->toChange($table, $model);
                $rows[] = ['model' => $model, 'change' => [
                    'table' => $table,
                    'uuid' => $change['uuid'],
                    'base_version' => $change['version'],
                    'deleted' => $change['deleted'],
                    'data' => $change['data'],
                ]];
            }
        }

        return $rows;
    }

    /**
     * @return Builder<Model>
     */
    private function dirtyQuery(string $table): Builder
    {
        $query = $this->records->query($table)->where('dirty', true);

        // Earn rows are origin's to write; the local one is only a preview until the next pull replaces it.
        return $table === 'credit_ledger' ? $query->where('amount', '<', 0) : $query;
    }

    /**
     * Run a request, keeping the latest failure on the sync state for the settings page. The error is rethrown.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    private function recordingErrors(SyncState $state, callable $callback): mixed
    {
        try {
            $result = $callback();
            $state->forceFill(['last_error' => null, 'last_checked_at' => now()])->save();

            return $result;
        } catch (Throwable $exception) {
            $state->forceFill(['last_error' => $this->describe($exception)])->save();

            throw $exception;
        }
    }

    /**
     * A short, secret-free reason for the settings page. Never the request itself: it carries the API key.
     */
    private function describe(Throwable $exception): string
    {
        return match (true) {
            $exception instanceof ConnectionException => 'Could not reach origin.',
            $exception instanceof RequestException && $exception->response->status() === 401 => 'Origin rejected the API key.',
            $exception instanceof RequestException => "Origin answered {$exception->response->status()}.",
            default => mb_strimwidth($exception->getMessage(), 0, 200, '…'),
        };
    }

    private function request(int $timeoutSeconds): PendingRequest
    {
        return Http::baseUrl(SyncConfig::originUrl().'/api/v1')
            ->withToken((string) SyncConfig::apiKey())
            ->acceptJson()
            ->timeout($timeoutSeconds)
            ->connectTimeout(min($timeoutSeconds, 5));
    }
}
