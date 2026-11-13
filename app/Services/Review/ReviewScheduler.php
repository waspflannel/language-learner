<?php

namespace App\Services\Review;

use App\Enums\CardState;
use App\Enums\Rating;
use App\Models\Card;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Applies FSRS to Card models: previews for the rating buttons, and persisting a review.
 */
class ReviewScheduler
{
    public function __construct(private Fsrs $fsrs) {}

    /**
     * Next-interval previews for each rating, human labels like "1m", "10m", "1d", "3.5mo".
     *
     * @return array<int, string> keyed by Rating value 1..4
     */
    public function previewIntervals(Card $card, ?\DateTimeInterface $now = null): array
    {
        $now = CarbonImmutable::instance($now ?? now());
        $previews = [];

        foreach (Rating::cases() as $rating) {
            // Unfuzzed so the label is stable between page loads.
            $next = $this->fsrs->schedule($this->fsrsState($card), $rating, $now, fuzz: false);
            $previews[$rating->value] = $this->intervalLabel($next['due_at']->getTimestamp() - $now->getTimestamp());
        }

        return $previews;
    }

    /**
     * Apply a rating, persist the card's new FSRS state + reps/lapses, write a ReviewLog. Returns the refreshed card.
     */
    public function review(Card $card, Rating $rating, ?\DateTimeInterface $now = null): Card
    {
        $now = CarbonImmutable::instance($now ?? now());
        $stateBefore = $card->state;
        $next = $this->fsrs->schedule($this->fsrsState($card), $rating, $now);

        DB::transaction(function () use ($card, $rating, $now, $stateBefore, $next) {
            $card->forceFill([
                ...$next,
                'last_reviewed_at' => $now,
                'reps' => $card->reps + 1,
                'lapses' => $card->lapses + ($stateBefore === CardState::Review && $rating === Rating::Again ? 1 : 0),
            ])->save();

            $card->reviewLogs()->create([
                'rating' => $rating,
                'state_before' => $stateBefore,
                'due_after' => $next['due_at'],
                'reviewed_at' => $now,
            ]);
        });

        return $card->refresh();
    }

    /**
     * @return array{state: CardState, step: ?int, stability: ?float, difficulty: ?float, last_reviewed_at: ?\DateTimeInterface}
     */
    private function fsrsState(Card $card): array
    {
        return [
            'state' => $card->state,
            'step' => $card->step,
            'stability' => $card->stability,
            'difficulty' => $card->difficulty,
            'last_reviewed_at' => $card->last_reviewed_at,
        ];
    }

    /** Anki-style short label: 1m, 10m, 3h, 4d, 3.5mo, 1.2y. */
    private function intervalLabel(int $seconds): string
    {
        $minutes = $seconds / 60;
        $days = $seconds / 86400;

        return match (true) {
            $minutes < 60 => max(1, (int) round($minutes)).'m',
            $days < 1 => $this->trimmed($minutes / 60).'h',
            $days < 30 => (int) round($days).'d',
            $days < 365 => $this->trimmed($days / 30).'mo',
            default => $this->trimmed($days / 365).'y',
        };
    }

    private function trimmed(float $value): string
    {
        return rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.');
    }
}
