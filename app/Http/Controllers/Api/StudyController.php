<?php

namespace App\Http\Controllers\Api;

use App\Enums\Rating;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ReviewRequest;
use App\Http\Resources\CardResource;
use App\Models\Card;
use App\Models\Deck;
use App\Services\Credits\CreditLedger;
use App\Services\Generation\ClaudeJsonClient;
use App\Services\Generation\LanguageRegistry;
use App\Services\Review\ReviewScheduler;
use App\Services\Review\StudyQueue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudyController extends Controller
{
    /**
     * The next due card with the interval each rating would give it, like the website's review page.
     */
    public function next(Request $request, Deck $deck, StudyQueue $queue, ReviewScheduler $scheduler, LanguageRegistry $registry, ClaudeJsonClient $claude): JsonResponse
    {
        abort_unless($deck->user_id === $request->user()->id, 404);

        // Catch up first, so items waiting on a fallback interval are rescheduled before we pick the next card.
        $scheduling = $scheduler->catchUp($request->user());
        $card = $queue->nextCard($deck);

        return response()->json(['data' => [
            'card' => $card === null ? null : new CardResource($card->load(['sections' => fn ($query) => $query->oldest()])),
            'intervals' => $card === null ? null : $scheduler->previewIntervals($card),
            'counts' => $queue->counts($deck),
            'scheduling' => $scheduling,
            'section_types' => $card === null ? [] : $registry->sectionTypeOptionsFor($card),
            'ai_enabled' => $claude->isConfigured(),
        ]]);
    }

    /**
     * Rate a card. Retries with the same idempotency_key replay the first answer (ReplayIdempotentRequest).
     */
    public function review(ReviewRequest $request, ReviewScheduler $scheduler, CreditLedger $ledger): JsonResponse
    {
        $user = $request->user();
        $card = Card::query()
            ->whereHas('deck', fn ($query) => $query->where('user_id', $user->id))
            ->whereKey($request->validated('card_id'))
            ->firstOrFail();

        // ponytail: check-then-write, not atomic; fine for one user, use a conditional UPDATE on reps if requests ever run in parallel.
        if ((int) $request->validated('reps') !== $card->reps) {
            return response()->json(['message' => 'This card was already reviewed elsewhere. Fetch the next card.'], 409);
        }

        $result = $scheduler->review($card, Rating::from((int) $request->validated('rating')), $request->validated('duration_ms'));

        return response()->json(['data' => [
            'card' => new CardResource($result['item']),
            'credits_earned' => $result['credits'],
            'balance' => $ledger->balance($user),
        ]]);
    }
}
