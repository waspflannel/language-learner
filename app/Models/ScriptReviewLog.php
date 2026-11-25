<?php

namespace App\Models;

use App\Enums\CardState;
use App\Enums\Rating;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $script_review_id
 * @property Rating $rating
 * @property CardState $state_before
 * @property Carbon $due_after
 * @property Carbon $reviewed_at
 * @property int|null $duration_ms
 */
#[Fillable(['rating', 'state_before', 'due_after', 'reviewed_at', 'duration_ms'])]
class ScriptReviewLog extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rating' => Rating::class,
            'state_before' => CardState::class,
            'due_after' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ScriptReview, $this>
     */
    public function scriptReview(): BelongsTo
    {
        return $this->belongsTo(ScriptReview::class);
    }
}
