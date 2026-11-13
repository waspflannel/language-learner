<?php

namespace App\Services\Review;

use App\Enums\CardState;
use App\Models\Card;
use App\Models\Deck;
use App\Models\ReviewLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * What to study next in a deck: due learning cards, then due reviews, then new cards within today's budget.
 */
class StudyQueue
{
    /** Anki's "learn ahead": when nothing else is left, show learning cards due within this many minutes. */
    private const LEARN_AHEAD_MINUTES = 20;

    /**
     * Next card to study, or null when done for now.
     */
    public function nextCard(Deck $deck): ?Card
    {
        return $this->learningDue($deck)->first()
            ?? $this->reviewDue($deck)->first()
            ?? ($this->remainingNewBudget($deck) > 0 ? $this->newCards($deck)->first() : null)
            ?? $this->learning($deck)->where('due_at', '<=', now()->addMinutes(self::LEARN_AHEAD_MINUTES))->first();
    }

    /**
     * Due cards for listing (same ordering, includes new cards within today's budget).
     *
     * @return Collection<int, Card>
     */
    public function dueCards(Deck $deck, int $limit = 20): Collection
    {
        $cards = $this->learningDue($deck)->limit($limit)->get();
        $cards = $cards->concat($this->reviewDue($deck)->limit($limit - $cards->count())->get());
        $newLimit = min($limit - $cards->count(), $this->remainingNewBudget($deck));

        return $newLimit > 0
            ? $cards->concat($this->newCards($deck)->limit($newLimit)->get())->values()
            : $cards->values();
    }

    /**
     * @return array{new:int, learning:int, review:int} counts available right now
     */
    public function counts(Deck $deck): array
    {
        return [
            'new' => min($this->newCards($deck)->count(), $this->remainingNewBudget($deck)),
            'learning' => $this->learningDue($deck)->count(),
            'review' => $this->reviewDue($deck)->count(),
        ];
    }

    /** Today's new-card budget minus new cards already studied since the start of today (app timezone). */
    private function remainingNewBudget(Deck $deck): int
    {
        $introducedToday = ReviewLog::query()
            ->whereHas('card', fn (Builder $query) => $query->where('deck_id', $deck->id))
            ->where('state_before', CardState::New)
            ->where('reviewed_at', '>=', now()->startOfDay())
            ->count();

        return max(0, $deck->new_cards_per_day - $introducedToday);
    }

    /** @return Builder<Card> */
    private function learning(Deck $deck): Builder
    {
        return $deck->cards()->getQuery()
            ->whereIn('state', [CardState::Learning, CardState::Relearning])
            ->orderBy('due_at');
    }

    /** @return Builder<Card> */
    private function learningDue(Deck $deck): Builder
    {
        return $this->learning($deck)->where('due_at', '<=', now());
    }

    /** @return Builder<Card> */
    private function reviewDue(Deck $deck): Builder
    {
        return $deck->cards()->getQuery()
            ->where('state', CardState::Review)
            ->where('due_at', '<=', now())
            ->orderBy('due_at');
    }

    /** @return Builder<Card> */
    private function newCards(Deck $deck): Builder
    {
        return $deck->cards()->getQuery()
            ->where('state', CardState::New)
            ->orderBy('created_at')
            ->orderBy('id');
    }
}
