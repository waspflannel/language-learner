<?php

namespace App\Services\Review;

use App\Enums\CardState;
use App\Enums\Rating;
use App\Models\ScriptReview;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Applies FSRS to ScriptReview models: previews for the rating buttons, and persisting a review.
 */
class ScriptReviewScheduler
{
    public function __construct(private Fsrs $fsrs) {}

    /**
     * Next-interval previews for each rating, human labels like "1m", "10m", "1d", "3.5mo".
     *
     * @return array<int, string> keyed by Rating value 1..4
     */
    public function previewIntervals(ScriptReview $review, ?\DateTimeInterface $now = null): array
    {
        $now = CarbonImmutable::instance($now ?? now());
        $previews = [];

        foreach (Rating::cases() as $rating) {
            // Unfuzzed so the label is stable between page loads.
            $next = $this->fsrs->schedule($this->fsrsState($review), $rating, $now, fuzz: false);
            $previews[$rating->value] = $this->intervalLabel($next['due_at']->getTimestamp() - $now->getTimestamp());
        }

        return $previews;
    }

    /**
     * Apply a rating, persist the new FSRS state + reps/lapses, write a ScriptReviewLog.
     */
    public function review(ScriptReview $review, Rating $rating, ?\DateTimeInterface $now = null): ScriptReview
    {
        $now = CarbonImmutable::instance($now ?? now());
        $stateBefore = $review->state;
        $next = $this->fsrs->schedule($this->fsrsState($review), $rating, $now);

        DB::transaction(function () use ($review, $rating, $now, $stateBefore, $next) {
            $review->forceFill([
                ...$next,
                'last_reviewed_at' => $now,
                'reps' => $review->reps + 1,
                'lapses' => $review->lapses + ($stateBefore === CardState::Review && $rating === Rating::Again ? 1 : 0),
            ])->save();

            $review->reviewLogs()->create([
                'rating' => $rating,
                'state_before' => $stateBefore,
                'due_after' => $next['due_at'],
                'reviewed_at' => $now,
            ]);
        });

        return $review->refresh();
    }

    /**
     * @return array{state: CardState, step: ?int, stability: ?float, difficulty: ?float, last_reviewed_at: ?\DateTimeInterface}
     */
    private function fsrsState(ScriptReview $review): array
    {
        return [
            'state' => $review->state,
            'step' => $review->step,
            'stability' => $review->stability,
            'difficulty' => $review->difficulty,
            'last_reviewed_at' => $review->last_reviewed_at,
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
