<?php

namespace App\Services\Review;

use App\Enums\CardState;
use App\Enums\Rating;
use App\Models\Card;
use App\Models\Deck;
use App\Models\ReviewLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * What to study next in a deck: due learning cards, then due reviews, then new cards within today's budget.
 * Once those run out the deck is done; "study more" then re-practises already-seen cards, least recently seen first,
 * for no credits. New cards stay behind the daily budget even then.
 */
class StudyQueue
{
    public function __construct(private ReviewScheduler $scheduler) {}

    /**
     * Next card to study, or null when done for now. With $more, falls back to extra practice once nothing is due.
     */
    public function nextCard(Deck $deck, bool $more = false): ?Card
    {
        return $this->learningDue($deck)->first()
            ?? $this->reviewDue($deck)->first()
            ?? ($this->remainingNewBudget($deck) > 0 ? $this->newCards($deck)->first() : null)
            ?? ($more ? $this->leastRecentlySeen($deck)->first() : null);
    }

    /**
     * Rate a card. A due card earns credits; a seen card that isn't due is only rated as opted-in extra practice
     * ($more), and then earns nothing. Returns null (nothing changes) when the card isn't due and either $more is
     * off or it is a new card past today's budget: extra practice never introduces new cards.
     *
     * @return array{item: Card, credits: float}|null
     */
    public function review(Card $card, Rating $rating, ?int $durationMs, bool $more): ?array
    {
        $due = $this->isDue($card);
        if (! $due && (! $more || $card->state === CardState::New)) {
            return null;
        }

        // ponytail: an Again in Study more pays 0 but sends the card to relearning, which then comes due and pays
        // normally, so extra practice can farm ~1 credit per card per 10 min; cap credits per card per day in
        // CreditLedger::earn if that ever matters.

        return $this->scheduler->review($card, $rating, $durationMs, earnsCredits: $due);
    }

    public function isDue(Card $card): bool
    {
        return $card->state === CardState::New
            ? $this->remainingNewBudget($card->deck) > 0
            : (bool) $card->due_at?->lte(now());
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
    private function leastRecentlySeen(Deck $deck): Builder
    {
        return $deck->cards()->getQuery()
            ->where('state', '!=', CardState::New)
            ->orderByRaw('last_reviewed_at is not null')
            ->orderBy('last_reviewed_at')
            ->orderBy('id');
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
