<?php

namespace App\Http\Resources;

use App\Models\Deck;
use App\Services\Review\StudyQueue;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Deck
 */
class DeckResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...$this->resource->only('id', 'name', 'language', 'description', 'new_cards_per_day', 'created_at', 'updated_at'),
            'cards_count' => $this->resource->cards_count ?? $this->resource->cards()->count(),
            // Same numbers as the website's deck list: new / learning / review due today.
            'due' => app(StudyQueue::class)->counts($this->resource),
        ];
    }
}
