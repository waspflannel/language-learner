<?php

namespace App\Models\Concerns;

use App\Services\Sync\SyncConfig;
use App\Services\Sync\SyncRecords;
use Illuminate\Support\Str;

/**
 * Sync bookkeeping for a synced model. On origin every write takes the next sync_seq (so clients can pull it) and
 * an edit to an editable column bumps the version. Everywhere else an edit marks the row dirty for the next push;
 * a client's own version stays the last one it saw from origin (0 = never pushed).
 */
trait Syncable
{
    public static function bootSyncable(): void
    {
        static::creating(function (self $model) {
            $model->setAttribute('uuid', $model->getAttribute('uuid') ?? $model->newSyncUuid());

            if (! SyncConfig::isOrigin() && ! SyncConfig::$applyingPull) {
                $model->setAttribute('version', 0);
            }
        });

        static::saving(fn (self $model) => $model->stampSync(edited: ! $model->exists || $model->isDirty(SyncRecords::editableColumns($model))));

        // A soft delete is a query update that skips `saving`, so stamp the tombstone separately.
        static::deleted(function (self $model) {
            if (method_exists($model, 'isForceDeleting') && ! $model->isForceDeleting()) {
                $model->stampSync(edited: true);
                $model->saveQuietly();
            }
        });
    }

    public function newSyncUuid(): string
    {
        return (string) Str::uuid();
    }

    private function stampSync(bool $edited): void
    {
        if (SyncConfig::isOrigin()) {
            $this->setAttribute('sync_seq', SyncConfig::nextSequence());

            if ($this->exists && $edited) {
                $this->setAttribute('version', (int) $this->getAttribute('version') + 1);
            }

            return;
        }

        if ($edited && ! SyncConfig::$applyingPull) {
            $this->setAttribute('dirty', true);
        }
    }
}
