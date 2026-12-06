<?php

namespace App\Http\Resources;

use App\Models\GeneratedSection;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The cached Learn more guide for a card.
 *
 * @mixin GeneratedSection
 */
class GuideResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return $this->resource->only('id', 'card_id', 'type', 'content', 'rendered', 'model', 'created_at', 'updated_at');
    }
}
