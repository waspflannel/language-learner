<?php

namespace App\Services\Sync;

use App\Enums\Rating;
use App\Models\Card;
use App\Models\CreditEntry;
use App\Models\Deck;
use App\Models\ReviewLog;
use App\Models\ScriptReview;
use App\Models\ScriptReviewLog;
use App\Services\Auth\SingleUser;
use App\Services\Review\ReviewScheduler;
use App\Services\Review\StudyQueue;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Origin's side of sync: hands out every row written after a client's cursor, and accepts a client's pushed rows
 * the way git accepts a fast-forward. A pushed edit to a row origin changed since the client last pulled rejects
 * the whole push; the client pulls, resolves and pushes again.
 *
 * Pushed review logs are replayed through the scheduler in answer order, so origin's RWKV sidecar recomputes the
 * schedule and the credits on the merged history; whatever schedule or earn the client had is ignored.
 *
 * @phpstan-type Change array{table: string, uuid: string, base_version: int, deleted: bool, data: array<string, mixed>}
 * @phpstan-type Conflict array{table: string, uuid: string, base_version: int, server: array{version: int, deleted: bool, data: array<string, mixed>}}
 */
class OriginSync
{
    public function __construct(
        private SyncRecords $records,
        private ReviewScheduler $scheduler,
        private StudyQueue $queue,
        private SingleUser $singleUser,
    ) {}

    /**
     * @return array{cursor: int, pending_pull: int}
     */
    public function status(int $cursor): array
    {
        $pending = 0;

        foreach ($this->records->tables() as $table) {
            $pending += $this->changedSince($table, $cursor)->count();
        }

        return ['cursor' => SyncConfig::currentSequence(), 'pending_pull' => $pending];
    }

    /**
     * Every row written after $cursor, tombstones included, parents before children.
     *
     * ponytail: one unpaginated response. Fine for one user's decks; page by sync_seq if a first pull gets too big.
     *
     * @return array{cursor: int, changes: list<array<string, mixed>>}
     */
    public function pull(int $cursor): array
    {
        $changes = [];
        $newCursor = $cursor;

        foreach ($this->records->tables() as $table) {
            foreach ($this->changedSince($table, $cursor)->orderBy('sync_seq')->get() as $model) {
                $changes[] = $this->records->toChange($table, $model);
                $newCursor = max($newCursor, (int) $model->getAttribute('sync_seq'));
            }
        }

        return ['cursor' => $newCursor, 'changes' => $changes];
    }

    /**
     * @param  list<Change>  $changes
     * @return array{cursor: int, accepted: int}|array{conflicts: list<Conflict>}
     */
    public function push(array $changes): array
    {
        $editable = array_values(array_filter($changes, fn (array $change) => $this->records->isEditable($change['table'])));
        $conflicts = $this->conflicts($editable);

        if ($conflicts !== []) {
            return ['conflicts' => $conflicts];
        }

        // ponytail: a first push replays the PC's whole history through the sidecar. Fine for thousands of reviews;
        // split the push into batches if it ever runs into the web server's request timeout.
        set_time_limit(0);

        $accepted = DB::transaction(fn () => $this->applyEditable($editable)
            + $this->applyReviews($changes)
            + $this->applySpends($changes));

        return ['cursor' => SyncConfig::currentSequence(), 'accepted' => $accepted];
    }

    /**
     * The phone's next card in a deck, with the rating-button labels.
     *
     * @return array{card: array<string, mixed>|null, intervals: array<int, string>}
     */
    public function nextCard(string $deckUuid): array
    {
        $deck = Deck::query()->where('user_id', $this->singleUser->user()->id)->where('uuid', $deckUuid)->firstOrFail();
        $card = $this->queue->nextCard($deck);

        if ($card === null) {
            return ['card' => null, 'intervals' => []];
        }

        return [
            'card' => ['uuid' => $card->uuid, 'version' => $card->version, ...$this->records->toData('cards', $card)],
            'intervals' => $this->scheduler->previewIntervals($card),
        ];
    }

    /**
     * Record one answer from the phone right away. Posting the same review uuid again returns the stored result.
     *
     * @param  array{uuid: string, rating: int, duration_ms?: int|null, card_uuid?: string|null, script_review_uuid?: string|null, language_key?: string|null, item_key?: string|null}  $input
     * @return array{card: array<string, mixed>, credits: float}
     */
    public function recordReview(array $input): array
    {
        $existing = ReviewLog::query()->where('uuid', $input['uuid'])->first()
            ?? ScriptReviewLog::query()->where('uuid', $input['uuid'])->first();

        if ($existing !== null) {
            $item = $existing instanceof ReviewLog ? $existing->card : $existing->scriptReview;
            $credits = (float) CreditEntry::query()->where('uuid', $input['uuid'])->value('amount');
        } else {
            $result = $this->scheduler->review($this->reviewItem($input), Rating::from($input['rating']), $input['duration_ms'] ?? null, logUuid: $input['uuid']);
            $item = $result['item'];
            $credits = $result['credits'];
        }

        $table = $item instanceof Card ? 'cards' : 'script_reviews';

        return [
            'card' => ['uuid' => $item->uuid, 'version' => $item->version, ...$this->records->toData($table, $item)],
            'credits' => $credits,
        ];
    }

    /**
     * @return Builder<Model>
     */
    private function changedSince(string $table, int $cursor): Builder
    {
        $query = $this->records->query($table)->where('sync_seq', '>', $cursor);

        return $table === 'settings' ? $query->whereKey($this->singleUser->user()->id) : $query;
    }

    /**
     * Pushed edits whose base is not origin's current version. A row that already matches the pushed data (a
     * retried push, or the same edit made on both sides) is not a conflict.
     *
     * @param  list<Change>  $changes
     * @return list<Conflict>
     */
    private function conflicts(array $changes): array
    {
        $conflicts = [];

        foreach ($changes as $change) {
            $model = $this->records->find($change['table'], $change['uuid']);

            if ($model === null || $this->matches($change, $model) || (int) $model->getAttribute('version') === $change['base_version']) {
                continue;
            }

            $server = $this->records->toChange($change['table'], $model);
            $conflicts[] = [
                'table' => $change['table'],
                'uuid' => $change['uuid'],
                'base_version' => $change['base_version'],
                'server' => ['version' => $server['version'], 'deleted' => $server['deleted'], 'data' => $server['data']],
            ];
        }

        return $conflicts;
    }

    /**
     * @param  Change  $change
     */
    private function matches(array $change, Model $model): bool
    {
        $table = $change['table'];

        return $change['deleted'] === ($model->getAttribute('deleted_at') !== null)
            && $this->records->editableData($table, $this->records->toData($table, $model)) == $this->records->editableData($table, $change['data']);
    }

    /**
     * Inserts new rows and fast-forwards known ones. Parents first, so references resolve.
     *
     * @param  list<Change>  $changes
     */
    private function applyEditable(array $changes): int
    {
        $order = array_flip($this->records->tables());
        usort($changes, fn (array $a, array $b) => $order[$a['table']] <=> $order[$b['table']]);

        foreach ($changes as $change) {
            $model = $this->records->find($change['table'], $change['uuid']);

            if ($model !== null && $this->matches($change, $model)) {
                continue;
            }

            $model ??= $this->records->newModel($change['table'], $change['uuid']);
            $this->records->fill($change['table'], $model, $change['data'], withOwned: false);
            $this->applyTombstone($model, $change['deleted']);
        }

        return count($changes);
    }

    private function applyTombstone(Model $model, bool $deleted): void
    {
        // Settings live on the User row, which has no soft deletes and so no tombstone to apply.
        if (! method_exists($model, 'trashed')) {
            $model->save();

            return;
        }

        $isTrashed = $model->getAttribute('deleted_at') !== null;

        if (! $deleted || $isTrashed) {
            $model->setAttribute('deleted_at', $deleted ? $model->getAttribute('deleted_at') : null);
            $model->save();

            return;
        }

        // Save the edit first, then delete() so a deck's cards (and a card's sections) are tombstoned too.
        $model->save();
        $model->delete();
    }

    /**
     * New word and letter review logs, replayed through the scheduler in answer order. A log origin already has is
     * skipped, so a retried push never reviews twice.
     *
     * A log older than origin's newest answer is only recorded: committing it would make the sidecar replay the
     * whole history once per log, so it replays the merged history once on its next cursor check instead.
     *
     * ponytail: an out-of-order log leaves the item's schedule as origin has it. Fine while one device studies at a
     * time; rebuild the item's schedule from its full log if devices study the same card offline in parallel.
     *
     * @param  list<Change>  $changes
     */
    private function applyReviews(array $changes): int
    {
        $logs = array_values(array_filter($changes, fn (array $change) => in_array($change['table'], ['review_logs', 'script_review_logs'], true)));
        usort($logs, fn (array $a, array $b) => strcmp((string) $a['data']['reviewed_at'], (string) $b['data']['reviewed_at']));

        $accepted = 0;
        $newest = max(ReviewLog::query()->max('reviewed_at'), ScriptReviewLog::query()->max('reviewed_at'));
        $newest = $newest === null ? null : CarbonImmutable::parse($newest);

        foreach ($logs as $log) {
            if ($this->records->find($log['table'], $log['uuid']) !== null) {
                continue;
            }

            $item = $log['table'] === 'review_logs'
                ? Card::query()->where('uuid', $log['data']['card_uuid'] ?? null)->first()
                : ScriptReview::query()->where('uuid', $log['data']['script_review_uuid'] ?? null)->first();

            // The item was deleted on origin: its history no longer feeds the model, so there is nothing to schedule.
            if ($item === null) {
                continue;
            }

            $rating = Rating::from((int) $log['data']['rating']);
            $durationMs = isset($log['data']['duration_ms']) ? (int) $log['data']['duration_ms'] : null;
            $answeredAt = CarbonImmutable::parse((string) $log['data']['reviewed_at']);

            if ($newest !== null && $answeredAt->lessThan($newest)) {
                $this->scheduler->recordPastAnswer($item, $rating, $durationMs, $answeredAt, $log['uuid']);
            } else {
                $this->scheduler->review($item, $rating, $durationMs, $answeredAt, $log['uuid']);
                $newest = $answeredAt;
            }
            $accepted++;
        }

        return $accepted;
    }

    /**
     * Spend rows from the client. Earn rows are origin's and never accepted from a push.
     *
     * @param  list<Change>  $changes
     */
    private function applySpends(array $changes): int
    {
        $accepted = 0;

        foreach ($changes as $change) {
            $isSpend = $change['table'] === 'credit_ledger' && (float) ($change['data']['amount'] ?? 0) < 0;

            if (! $isSpend || $this->records->find('credit_ledger', $change['uuid']) !== null) {
                continue;
            }

            $entry = $this->records->fill('credit_ledger', $this->records->newModel('credit_ledger', $change['uuid']), $change['data'], withOwned: false);
            $entry->setAttribute('review_log_id', null);
            $entry->setAttribute('script_review_log_id', null);
            $entry->setAttribute('breakdown', null);
            $entry->save();
            $accepted++;
        }

        return $accepted;
    }

    /**
     * @param  array{card_uuid?: string|null, script_review_uuid?: string|null, language_key?: string|null, item_key?: string|null}  $input
     */
    private function reviewItem(array $input): Card|ScriptReview
    {
        $user = $this->singleUser->user();

        if (! empty($input['card_uuid'])) {
            return Card::query()
                ->where('uuid', $input['card_uuid'])
                ->whereHas('deck', fn ($query) => $query->where('user_id', $user->id))
                ->firstOrFail();
        }

        if (! empty($input['script_review_uuid'])) {
            return $user->scriptReviews()->where('uuid', $input['script_review_uuid'])->firstOrFail();
        }

        return $user->scriptReviews()->firstOrCreate([
            'language_key' => (string) ($input['language_key'] ?? ''),
            'item_key' => (string) ($input['item_key'] ?? ''),
        ]);
    }
}
