<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\GuideResource;
use App\Models\Card;
use App\Services\Generation\ClaudeJsonClient;
use App\Services\Generation\GuideGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * A card's "Learn more" reference guide.
 */
class CardGuideController extends Controller
{
    /**
     * The cached guide (`data` is null until one is generated).
     */
    public function show(Request $request, Card $card, ClaudeJsonClient $claude): JsonResponse
    {
        abort_unless($card->deck->user_id === $request->user()->id, 404);

        $guide = $card->guide;

        return response()->json([
            'data' => $guide === null ? null : new GuideResource($guide),
            'ai_enabled' => $claude->isConfigured(),
        ]);
    }

    /**
     * Generate the guide with Claude, or regenerate it, overwriting the cached one.
     */
    public function store(Request $request, Card $card, GuideGenerator $generator): GuideResource
    {
        abort_unless($card->deck->user_id === $request->user()->id, 404);

        return new GuideResource($generator->generate($card));
    }
}
