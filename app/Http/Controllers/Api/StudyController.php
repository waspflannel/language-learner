<?php

namespace App\Http\Controllers\Api;

use App\Enums\Rating;
use App\Http\Controllers\Controller;
use App\Services\Sync\OriginSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The always-online phone studies straight against origin: origin picks the card and schedules the answer.
 */
class StudyController extends Controller
{
    public function next(Request $request, OriginSync $sync): JsonResponse
    {
        $validated = $request->validate(['deck_uuid' => ['required', 'uuid']]);

        return response()->json($sync->nextCard($validated['deck_uuid']));
    }

    public function review(Request $request, OriginSync $sync): JsonResponse
    {
        $validated = $request->validate([
            'uuid' => ['required', 'uuid'],
            'rating' => ['required', Rule::enum(Rating::class)],
            'duration_ms' => ['nullable', 'integer', 'min:0', 'max:3600000'],
            'card_uuid' => ['nullable', 'uuid', 'required_without_all:script_review_uuid,language_key'],
            'script_review_uuid' => ['nullable', 'uuid'],
            'language_key' => ['nullable', 'string', 'required_with:item_key'],
            'item_key' => ['nullable', 'string', 'required_with:language_key'],
        ]);

        return response()->json($sync->recordReview([
            'uuid' => (string) $validated['uuid'],
            'rating' => (int) $validated['rating'],
            'duration_ms' => isset($validated['duration_ms']) ? (int) $validated['duration_ms'] : null,
            'card_uuid' => $validated['card_uuid'] ?? null,
            'script_review_uuid' => $validated['script_review_uuid'] ?? null,
            'language_key' => $validated['language_key'] ?? null,
            'item_key' => $validated['item_key'] ?? null,
        ]));
    }
}
