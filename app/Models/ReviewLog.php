<?php

namespace App\Models;

use App\Enums\CardState;
use App\Enums\Rating;
use App\Models\Concerns\Syncable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $uuid
 * @property int $version
 * @property int $sync_seq
 * @property bool $dirty
 * @property int $card_id
 * @property Rating $rating
 * @property CardState $state_before
 * @property Carbon $due_after
 * @property Carbon $reviewed_at
 * @property int|null $duration_ms
 * @property float|null $recall_before
 */
#[Fillable(['uuid', 'rating', 'state_before', 'due_after', 'reviewed_at', 'duration_ms', 'recall_before'])]
class ReviewLog extends Model
{
    use Syncable;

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
            'recall_before' => 'float',
        ];
    }

    /**
     * @return BelongsTo<Card, $this>
     */
    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }
}
