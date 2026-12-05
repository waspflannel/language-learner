<?php

namespace App\Models;

use App\Models\Concerns\Syncable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Ramsey\Uuid\Uuid;

/**
 * AI-generated extra content for a card (conjugations, plurals, examples...).
 * Generated once on demand and cached; regenerating overwrites the row.
 *
 * @property int $id
 * @property string $uuid
 * @property int $version
 * @property int $sync_seq
 * @property bool $dirty
 * @property Carbon|null $deleted_at
 * @property int $card_id
 * @property string $type
 * @property array<string, mixed> $content
 * @property string $rendered
 * @property string $model
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['type', 'content', 'rendered', 'model'])]
class GeneratedSection extends Model
{
    use SoftDeletes, Syncable;

    /** Namespace for the name-based uuids below (any fixed uuid works; it must never change). */
    private const UUID_NAMESPACE = '9c2e7a43-5d1b-4f0e-8b6a-3e7d2c1f9a58';

    /**
     * A card has one section per type, so its uuid is derived from the card and type: the PC and origin generate
     * the same section independently and still agree on its uuid.
     */
    public static function uuidFor(string $cardUuid, string $type): string
    {
        return Uuid::uuid5(self::UUID_NAMESPACE, "{$cardUuid}:{$type}")->toString();
    }

    public function newSyncUuid(): string
    {
        $cardUuid = Card::query()->withoutGlobalScopes()->whereKey($this->card_id)->value('uuid');

        return self::uuidFor((string) $cardUuid, $this->type);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'content' => 'array',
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
