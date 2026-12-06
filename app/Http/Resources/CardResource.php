<?php

namespace App\Http\Resources;

use App\Models\Card;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Card
 */
class CardResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...$this->resource->only('id', 'deck_id', 'word', 'romanized', 'translation', 'part_of_speech'),
            'state' => $this->resource->state->value,
            ...$this->resource->only('due_at', 'last_reviewed_at', 'reps', 'lapses', 'created_at', 'updated_at'),
            'sections' => SectionResource::collection($this->whenLoaded('sections')),
        ];
    }
}
