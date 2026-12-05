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

/**
 * @property int $id
 * @property string $uuid
 * @property int $version
 * @property int $sync_seq
 * @property bool $dirty
 * @property Carbon|null $deleted_at
 * @property int $deck_id
 * @property string $word
 * @property string|null $romanized
 * @property string $translation
 * @property string|null $part_of_speech
 * @property CardState $state
 * @property int|null $step
 * @property bool $needs_reschedule
 * @property Carbon|null $due_at
 * @property Carbon|null $last_reviewed_at
 * @property int $reps
 * @property int $lapses
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Deck $deck
 */
#[Fillable(['word', 'romanized', 'translation', 'part_of_speech'])]
class Card extends Model
{
    use SoftDeletes, Syncable;

    /** Origin only sees tombstones, so a deleted card takes its sections with it instead of an FK cascade. */
    protected static function booted(): void
    {
        static::deleting(fn (Card $card) => $card->sections()->get()->each->delete());
    }

    /**
     * New cards start in the New state with no due date.
     *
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
     * @return BelongsTo<Deck, $this>
     */
    public function deck(): BelongsTo
    {
        return $this->belongsTo(Deck::class);
    }

    /**
     * @return HasMany<GeneratedSection, $this>
     */
    public function sections(): HasMany
    {
        return $this->hasMany(GeneratedSection::class);
    }

    /**
     * @return HasMany<ReviewLog, $this>
     */
    public function reviewLogs(): HasMany
    {
        return $this->hasMany(ReviewLog::class);
    }
}
