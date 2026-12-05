<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The client's one row of sync bookkeeping. origin_url and api_key override the env values when saved from
 * Settings → Sync, and are stored encrypted.
 *
 * @property int $id
 * @property int $pulled_cursor
 * @property int $pending_pull
 * @property Carbon|null $last_checked_at
 * @property Carbon|null $last_synced_at
 * @property string|null $last_error
 * @property string|null $origin_url
 * @property string|null $api_key
 */
class SyncState extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_checked_at' => 'datetime',
            'last_synced_at' => 'datetime',
            'origin_url' => 'encrypted',
            'api_key' => 'encrypted',
        ];
    }

    public static function current(): self
    {
        return self::query()->firstOrCreate([]);
    }
}
