<?php

namespace App\Models;

use App\Enums\CardState;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * FSRS progress for one script item (a letter, a mark, or a short word).
 * The item itself lives in ScriptRegistry; this row is only the user's schedule.
 *
 * @property int $id
 * @property int $user_id
 * @property string $language_key
 * @property string $item_key
 * @property CardState $state
 * @property int|null $step
 * @property float|null $stability
 * @property float|null $difficulty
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
    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'state' => 0,
        'reps' => 0,
        'lapses' => 0,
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
            'stability' => 'float',
            'difficulty' => 'float',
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
