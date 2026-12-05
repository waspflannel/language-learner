<?php

namespace App\Models;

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
 * @property int $user_id
 * @property string $name
 * @property string $language
 * @property string|null $description
 * @property int $new_cards_per_day
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'language', 'description', 'new_cards_per_day'])]
class Deck extends Model
{
    use SoftDeletes, Syncable;

    /** Soft deletes skip the FK cascade, so a deleted deck tombstones its cards here. */
    protected static function booted(): void
    {
        static::deleting(fn (Deck $deck) => $deck->cards()->get()->each->delete());
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Card, $this>
     */
    public function cards(): HasMany
    {
        return $this->hasMany(Card::class);
    }
}
