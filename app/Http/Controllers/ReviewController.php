<?php

namespace App\Http\Controllers;

use App\Enums\Rating;
use App\Enums\StudyMode;
use App\Models\Card;
use App\Models\Deck;
use App\Services\Generation\ClaudeJsonClient;
use App\Services\Generation\LanguageRegistry;
use App\Services\Review\ReviewScheduler;
use App\Services\Review\StudyQueue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ReviewController extends Controller
{
    public function show(Request $request, Deck $deck, StudyQueue $queue, ReviewScheduler $scheduler, LanguageRegistry $registry, ClaudeJsonClient $claude): Response
    {
        abort_unless($deck->user_id === $request->user()->id, 404);

        // Catch up first, so items waiting on a fallback interval are rescheduled before we pick the next card.
        $scheduling = $scheduler->catchUp($request->user());
        // Pin the shown card until it is rated: a Learn more generate redirects back here, and a
        // learning card coming due meanwhile must not replace the revealed one. The pin is per mode so a
        // Study-more or Learn-new card never carries over into normal study.
        $mode = StudyMode::fromFlags($request->boolean('more'), $request->boolean('new'));
        $key = "review.card.{$deck->id}.{$mode->value}";
        $card = $deck->cards()->whereKey(session($key))->first() ?? $queue->nextCard($deck, $mode);
        session([$key => $card?->id]);

        return Inertia::render('review/show', [
            'scheduling' => $scheduling,
            'deck' => $deck,
            'card' => $card,
            'counts' => $queue->counts($deck, $mode),
            'intervals' => $card ? $scheduler->previewIntervals($card) : null,
            'sections' => $card ? $card->sections()->oldest()->get() : [],
            'sectionTypes' => $card ? $registry->sectionTypeOptionsFor($card) : [],
            'aiEnabled' => $claude->isConfigured(),
            'mode' => $mode->value,
            'practice' => $mode === StudyMode::More && $card !== null && ! $queue->isDue($card),
            'hasSeenCards' => $queue->hasSeenCards($deck),
            'hasNewCards' => $queue->hasNewCards($deck),
        ]);
    }

    public function store(Request $request, Card $card, StudyQueue $queue): RedirectResponse
    {
        abort_unless($card->deck->user_id === $request->user()->id, 404);

        $validated = $request->validate([
            'rating' => ['required', Rule::enum(Rating::class)],
            'reps' => ['required', 'integer'],
            'duration_ms' => ['nullable', 'integer', 'min:0', 'max:3600000'],
            'more' => ['boolean'],
            'new' => ['boolean'],
        ]);

        $mode = StudyMode::fromFlags($request->boolean('more'), $request->boolean('new'));
        session()->forget(array_map(fn (StudyMode $each) => "review.card.{$card->deck_id}.{$each->value}", StudyMode::cases()));
        $back = to_route('review.show', [$card->deck_id, $mode->value => $mode === StudyMode::Due ? null : 1]);

        // The card moved on since the page was rendered (double submit, stale tab): don't rate it twice.
        // ponytail: check-then-write, not atomic; fine for one user, use a conditional UPDATE on reps if requests ever run in parallel.
        if ((int) $validated['reps'] !== $card->reps) {
            return $back;
        }

        $review = $queue->review($card, Rating::from((int) $validated['rating']), $validated['duration_ms'] ?? null, $mode);
        if ($review !== null && $review['credits'] > 0) {
            Inertia::flash('creditsEarned', $review['credits']);
        }

        return $back;
    }
}
