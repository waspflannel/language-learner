<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\GenerateSectionRequest;
use App\Http\Resources\SectionResource;
use App\Models\Card;
use App\Services\Generation\ClaudeJsonClient;
use App\Services\Generation\LanguageRegistry;
use App\Services\Generation\SectionGenerator;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * "Learn more" sections on a card.
 */
class CardSectionController extends Controller
{
    /**
     * The card's generated sections, plus the types it can generate (keys for POST).
     */
    public function index(Request $request, Card $card, LanguageRegistry $registry, ClaudeJsonClient $claude): AnonymousResourceCollection
    {
        abort_unless($card->deck->user_id === $request->user()->id, 404);

        return SectionResource::collection($card->sections()->oldest()->get())
            ->additional([
                'section_types' => $registry->sectionTypeOptionsFor($card),
                'ai_enabled' => $claude->isConfigured(),
            ]);
    }

    /**
     * Generate one section with Claude, or regenerate it, overwriting the old one.
     */
    public function store(GenerateSectionRequest $request, Card $card, SectionGenerator $generator): SectionResource
    {
        abort_unless($card->deck->user_id === $request->user()->id, 404);

        return new SectionResource($generator->generate($card, $request->validated('type')));
    }
}
