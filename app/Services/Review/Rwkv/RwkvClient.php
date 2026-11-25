<?php

namespace App\Services\Review\Rwkv;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * HTTP client for the local RWKV sidecar (rwkv-sidecar/server.py).
 *
 * Every method returns null when the sidecar is unreachable or fails, and the caller falls back. The sidecar
 * only keeps a cache of each user's replayed history: when it answers 409 (its last event is not ours, e.g.
 * after a restart) we post the whole history to /replay and retry once. A 409 means it applied nothing, so
 * the retry is safe even for /commit.
 *
 * @phpstan-import-type RwkvItem from ReviewHistory
 * @phpstan-import-type RwkvEvent from ReviewHistory
 */
class RwkvClient
{
    private const TIMEOUT_SECONDS = 2;

    // ponytail: replay runs the NumPy reference model at ~2-5 ms per review, so a 20k-review history needs about
    // a minute. Snapshot state to disk in the sidecar if the history ever gets that big.
    private const REPLAY_TIMEOUT_SECONDS = 120;

    public function __construct(private ReviewHistory $history) {}

    public function isOnline(): bool
    {
        try {
            return $this->http(self::TIMEOUT_SECONDS)->get('/health')->successful();
        } catch (ConnectionException) {
            return false;
        }
    }

    /**
     * Recall chance now and the interval (days) each rating would give, without recording anything.
     *
     * @param  RwkvItem  $item
     * @return array{recall_now: float|null, intervals_days: array<int, float>}|null
     */
    public function preview(User $user, array $item, CarbonImmutable $now): ?array
    {
        $result = $this->post($user, '/preview', [
            'item' => $item,
            'at' => $now->getTimestamp(),
            'day' => $this->history->dayNumber($now),
        ]);
        if ($result === null) {
            return null;
        }

        return [
            'recall_now' => $result['recall_now'],
            'intervals_days' => array_map(floatval(...), $result['intervals_days']),
        ];
    }

    /**
     * Add an answer to the user's model state. Returns the interval (days) until recall drops to the user's
     * desired retention. A timeout is not retried: the sidecar may have applied the answer, and if it did not,
     * the next request sees a cursor mismatch and replays.
     *
     * @param  RwkvEvent  $event
     * @return array{interval_days: float, recall_before: float|null}|null
     */
    public function commit(User $user, array $event): ?array
    {
        $result = $this->post($user, '/commit', ['event' => $event]);
        if ($result === null) {
            return null;
        }

        return ['interval_days' => (float) $result['interval_days'], 'recall_before' => $result['recall_before']];
    }

    /**
     * Interval (days) from each card's latest answer until recall drops to the desired retention.
     *
     * @param  list<string>  $cards  RWKV card keys
     * @return array<string, float|null>|null
     */
    public function intervalsSinceLastAnswer(User $user, array $cards): ?array
    {
        return $this->post($user, '/intervals', ['cards' => $cards])['intervals_days'] ?? null;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>|null
     */
    private function post(User $user, string $path, array $payload): ?array
    {
        $payload += ['user_id' => $user->id, 'retention' => $user->desired_retention];

        try {
            $response = $this->send($path, $payload + ['cursor' => $this->history->cursor($user)]);
            if ($response->status() === 409) {
                if (! $this->replay($user)) {
                    return null;
                }
                $response = $this->send($path, $payload + ['cursor' => $this->history->cursor($user)]);
            }
        } catch (ConnectionException) {
            return null;
        }

        if (! $response->successful()) {
            Log::warning('RWKV sidecar request failed', ['path' => $path, 'status' => $response->status()]);

            return null;
        }

        return $response->json();
    }

    private function replay(User $user): bool
    {
        $response = $this->http(self::REPLAY_TIMEOUT_SECONDS)->post('/replay', [
            'user_id' => $user->id,
            'events' => $this->history->events($user),
        ]);

        if (! $response->successful()) {
            Log::warning('RWKV sidecar replay failed', ['status' => $response->status()]);
        }

        return $response->successful();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function send(string $path, array $payload): Response
    {
        return $this->http(self::TIMEOUT_SECONDS)->post($path, $payload);
    }

    private function http(int $timeoutSeconds): PendingRequest
    {
        return Http::baseUrl(config('services.rwkv.url'))->acceptJson()->timeout($timeoutSeconds)->connectTimeout(1);
    }
}
