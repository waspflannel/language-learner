<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\SyncConflict;
use App\Models\SyncState;
use App\Services\Sync\ClientSync;
use App\Services\Sync\SyncConfig;
use App\Services\Sync\SyncRecords;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * Settings → Sync on the PC: where origin is, and the Pull / Push buttons and conflict picker.
 */
class SyncController extends Controller
{
    public function edit(SyncRecords $records): Response
    {
        $state = SyncState::current();

        return Inertia::render('settings/sync', [
            'originUrl' => SyncConfig::originUrl(),
            'hasApiKey' => SyncConfig::apiKey() !== null,
            'enabled' => SyncConfig::isClient(),
            'lastSyncedAt' => $state->last_synced_at?->toIso8601String(),
            'lastError' => $state->last_error,
            'conflicts' => SyncConflict::query()->orderBy('id')->get()->map(fn (SyncConflict $conflict) => [
                'id' => $conflict->id,
                'table' => $conflict->table,
                'deleted' => ['mine' => (bool) $conflict->client_data['deleted'], 'theirs' => $conflict->server_data['deleted']],
                'mine' => $records->editableData($conflict->table, $conflict->client_data['data']),
                'theirs' => $records->editableData($conflict->table, $conflict->server_data['data']),
            ]),
        ]);
    }

    /**
     * Saved values override .env and are stored encrypted. A blank key keeps the saved one.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'origin_url' => ['nullable', 'url:https,http', 'max:255'],
            'api_key' => ['nullable', 'string', 'max:255'],
        ]);

        $state = SyncState::current();
        $state->origin_url = $validated['origin_url'] ?? null;

        if (filled($validated['api_key'] ?? null)) {
            $state->api_key = $validated['api_key'];
        }

        // A new origin has its own sequence numbers: start pulling it from the beginning.
        $state->forceFill(['pulled_cursor' => 0, 'pending_pull' => 0, 'last_checked_at' => null, 'last_error' => null])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sync settings saved.']);

        return to_route('sync.edit');
    }

    public function pull(ClientSync $sync): RedirectResponse
    {
        return $this->run(function () use ($sync) {
            $applied = $sync->pull();

            return $applied === 0 ? 'Already up to date.' : "Pulled {$applied} ".str('change')->plural($applied).'.';
        });
    }

    public function push(ClientSync $sync): RedirectResponse
    {
        if (SyncConflict::query()->exists()) {
            return $this->toast('error', 'Resolve the conflicts before pushing.');
        }

        return $this->run(function () use ($sync) {
            $result = $sync->push();

            return isset($result['conflicts'])
                ? 'Origin has newer edits. Pulled them: pick a side for each conflict, then push again.'
                : 'Pushed. Origin rescheduled your reviews and they are pulled back.';
        });
    }

    public function resolve(Request $request, SyncConflict $conflict, ClientSync $sync): RedirectResponse
    {
        $validated = $request->validate(['keep' => ['required', 'in:mine,theirs']]);

        $sync->resolve($conflict, $validated['keep'] === 'mine');

        return back();
    }

    /**
     * @param  callable(): string  $action
     */
    private function run(callable $action): RedirectResponse
    {
        abort_unless(SyncConfig::isClient(), 404);

        try {
            return $this->toast('success', $action());
        } catch (Throwable) {
            // ClientSync already stored a secret-free reason on the sync state; the page shows it.
            return $this->toast('error', 'Sync failed. See the error on the Sync page.');
        }
    }

    private function toast(string $type, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return back();
    }
}
