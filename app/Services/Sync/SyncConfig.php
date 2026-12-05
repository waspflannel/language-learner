<?php

namespace App\Services\Sync;

use App\Models\SyncState;
use Illuminate\Support\Facades\DB;

/**
 * Which sync role this install plays, from env (or the client's saved Sync settings):
 * origin only when SYNC_ROLE=origin and SYNC_API_KEY is set (explicit, so a PC with just the key is never origin),
 * client when it is not origin and has an origin URL and key, otherwise neither.
 * Clients and stand-alone installs track dirty rows; only origin stamps versions and sync_seq.
 */
class SyncConfig
{
    /** Set while a client applies pulled rows, so they are not marked dirty again. */
    public static bool $applyingPull = false;

    public static function originUrl(): ?string
    {
        $url = self::state()?->origin_url ?: config('services.sync.origin_url');

        return $url ? rtrim($url, '/') : null;
    }

    public static function apiKey(): ?string
    {
        return self::state()?->api_key ?: config('services.sync.api_key') ?: null;
    }

    public static function isClient(): bool
    {
        return ! self::isOrigin() && self::originUrl() !== null && self::apiKey() !== null;
    }

    public static function isOrigin(): bool
    {
        return config('services.sync.role') === 'origin' && filled(config('services.sync.api_key'));
    }

    /**
     * Next value of origin's global write counter. One UPDATE ... RETURNING, so concurrent writers never share a value.
     *
     * ponytail: a write outside a transaction can commit after a later seq was already pulled, so a client could
     * skip it. Every origin write path (push, phone review) runs in a transaction, which SQLite serializes. Stamp
     * seq at commit time if origin ever gets concurrent non-transactional writers.
     */
    public static function nextSequence(): int
    {
        return (int) DB::selectOne('update sync_sequence set value = value + 1 where id = 1 returning value')->value;
    }

    public static function currentSequence(): int
    {
        return (int) DB::table('sync_sequence')->where('id', 1)->value('value');
    }

    private static function state(): ?SyncState
    {
        return once(fn () => SyncState::query()->first());
    }
}
