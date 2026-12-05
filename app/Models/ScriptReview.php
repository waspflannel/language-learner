<?php

namespace App\Models;

use App\Enums\CardState;
use App\Models\Concerns\Syncable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Ramsey\Uuid\Uuid;

/**
 * Scheduling progress for one script item (a letter, a mark, or a short word).
 * The item itself lives in ScriptRegistry; this row is only the user's schedule.
 *
 * @property int $id
 * @property string $uuid
 * @property int $version
 * @property int $sync_seq
 * @property bool $dirty
 * @property Carbon|null $deleted_at
 * @property int $user_id
 * @property string $language_key
 * @property string $item_key
 * @property CardState $state
 * @property int|null $step
 * @property bool $needs_reschedule
 * @property Carbon|null $due_at
 * @property Carbon|null $last_reviewed_at
 * @property int $reps
 * @property int $lapses
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 */
#[Fillable(['language_key', 'item_key'])]
class ScriptReview extends Model
{
    use SoftDeletes, Syncable;

    /** Namespace for the name-based uuids below (any fixed uuid works; it must never change). */
    private const UUID_NAMESPACE = '4f6f1c55-8a52-4a8e-9a39-1f3c2b0d7e61';

    /**
     * A letter's progress row is identified by language and item, so its uuid is derived from them: the PC and
     * origin create the same row independently and still agree on its uuid.
     */
    public static function uuidFor(string $languageKey, string $itemKey): string
    {
        return Uuid::uuid5(self::UUID_NAMESPACE, "{$languageKey}:{$itemKey}")->toString();
    }

    public function newSyncUuid(): string
    {
        return self::uuidFor($this->language_key, $this->item_key);
    }

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'state' => 0,
        'reps' => 0,
        'lapses' => 0,
        'needs_reschedule' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'state' => CardState::class,
            'due_at' => 'datetime',
            'last_reviewed_at' => 'datetime',
            'needs_reschedule' => 'boolean',
            'dirty' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<ScriptReviewLog, $this>
     */
    public function reviewLogs(): HasMany
    {
        return $this->hasMany(ScriptReviewLog::class);
    }
}
