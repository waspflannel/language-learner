<?php

namespace App\Http\Controllers;

use App\Enums\Rating;
use App\Models\Card;
use App\Models\Deck;
use App\Services\Review\ReviewScheduler;
use App\Services\Review\StudyQueue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ReviewController extends Controller
{
    public function show(Request $request, Deck $deck, StudyQueue $queue, ReviewScheduler $scheduler): Response
    {
        abort_unless($deck->user_id === $request->user()->id, 404);

        $card = $queue->nextCard($deck);

        return Inertia::render('review/show', [
            'deck' => $deck,
            'card' => $card,
            'counts' => $queue->counts($deck),
            'intervals' => $card ? $scheduler->previewIntervals($card) : null,
            'sections' => $card ? $card->sections : [],
        ]);
    }

    public function store(Request $request, Card $card, ReviewScheduler $scheduler): RedirectResponse
    {
        abort_unless($card->deck->user_id === $request->user()->id, 404);

        $validated = $request->validate([
            'rating' => ['required', Rule::enum(Rating::class)],
            'reps' => ['required', 'integer'],
        ]);

        // The card moved on since the page was rendered (double submit, stale tab): don't rate it twice.
        // ponytail: check-then-write, not atomic; fine for one user, use a conditional UPDATE on reps if requests ever run in parallel.
        if ((int) $validated['reps'] !== $card->reps) {
            return to_route('review.show', $card->deck_id);
        }

        $scheduler->review($card, Rating::from((int) $validated['rating']));

        return to_route('review.show', $card->deck_id);
    }
}
