<?php

namespace App\Services\Review;

use App\Enums\CardState;
use App\Enums\Rating;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterval;

/**
 * FSRS-6 scheduler: pure math + the Learning/Review/Relearning state machine.
 * Reference: open-spaced-repetition/py-fsrs v6, fsrs/scheduler.py (ported 1:1).
 *
 * It never touches the database; ReviewScheduler owns persistence.
 */
class Fsrs
{
    /** py-fsrs v6 DEFAULT_PARAMETERS (w0..w20). */
    private const W = [
        0.212, 1.2931, 2.3065, 8.2956, 6.4133, 0.8334, 3.0194, 0.001, 1.8722, 0.1666, 0.796,
        1.4835, 0.0614, 0.2629, 1.6483, 0.6014, 1.8729, 0.5425, 0.0912, 0.0658, 0.1542,
    ];

    private const DESIRED_RETENTION = 0.9;

    private const LEARNING_STEPS_MINUTES = [1, 10];

    private const RELEARNING_STEPS_MINUTES = [10];

    private const MAXIMUM_INTERVAL_DAYS = 36500;

    private const STABILITY_MIN = 0.001;

    /** [start, end, factor] in days, from py-fsrs FUZZ_RANGES. */
    private const FUZZ_RANGES = [
        [2.5, 7.0, 0.15],
        [7.0, 20.0, 0.1],
        [20.0, INF, 0.05],
    ];

    /**
     * Schedule the card's next review for a rating.
     *
     * @param  array{state: CardState, step: ?int, stability: ?float, difficulty: ?float, last_reviewed_at: ?\DateTimeInterface}  $card
     * @return array{state: CardState, step: ?int, stability: float, difficulty: float, due_at: CarbonImmutable}
     */
    public function schedule(array $card, Rating $rating, CarbonImmutable $now, bool $fuzz = true): array
    {
        // A never-studied card is a Learning card at step 0 (py-fsrs has no New state).
        $state = $card['state'] === CardState::New ? CardState::Learning : $card['state'];
        $step = $card['step'] ?? 0;
        [$stability, $difficulty] = $this->nextMemoryState($card, $rating, $now);

        // Interval is either a CarbonInterval of minutes (steps) or whole days (review).
        if ($state === CardState::Review) {
            if ($rating === Rating::Again) {
                [$state, $step, $interval] = [CardState::Relearning, 0, $this->minutes(self::RELEARNING_STEPS_MINUTES[0])];
            } else {
                $interval = $this->days($this->nextIntervalDays($stability));
            }
        } else {
            $steps = $state === CardState::Learning ? self::LEARNING_STEPS_MINUTES : self::RELEARNING_STEPS_MINUTES;
            [$state, $step, $interval] = $this->stepThrough($steps, $step, $state, $rating, $stability);
        }

        if ($fuzz && $state === CardState::Review) {
            $interval = $this->fuzzed($interval);
        }

        return [
            'state' => $state,
            'step' => $state === CardState::Review ? null : $step,
            'stability' => $stability,
            'difficulty' => $difficulty,
            'due_at' => $now->add($interval),
        ];
    }

    /**
     * New stability/difficulty after this rating.
     *
     * @param  array{stability: ?float, difficulty: ?float, last_reviewed_at: ?\DateTimeInterface}  $card
     * @return array{float, float}
     */
    private function nextMemoryState(array $card, Rating $rating, CarbonImmutable $now): array
    {
        $stability = $card['stability'];
        $difficulty = $card['difficulty'];

        if ($stability === null || $difficulty === null) {
            return [$this->initialStability($rating), $this->initialDifficulty($rating)];
        }

        $daysSinceLastReview = $card['last_reviewed_at'] === null
            ? 0
            : intdiv(max(0, $now->getTimestamp() - $card['last_reviewed_at']->getTimestamp()), 86400);

        $nextStability = $daysSinceLastReview < 1
            ? $this->shortTermStability($stability, $rating)
            : $this->nextStability($difficulty, $stability, $this->retrievability($stability, $daysSinceLastReview), $rating);

        return [$nextStability, $this->nextDifficulty($difficulty, $rating)];
    }

    /**
     * Learning/Relearning step logic, identical for both apart from which steps list.
     *
     * @param  list<int>  $steps
     * @return array{CardState, ?int, CarbonInterval}
     */
    private function stepThrough(array $steps, int $step, CardState $state, Rating $rating, float $stability): array
    {
        $graduate = fn () => [CardState::Review, null, $this->days($this->nextIntervalDays($stability))];

        if ($steps === [] || ($step >= count($steps) && $rating !== Rating::Again)) {
            return $graduate();
        }

        return match ($rating) {
            Rating::Again => [$state, 0, $this->minutes($steps[0])],
            Rating::Hard => [$state, $step, $this->minutes(match (true) {
                $step === 0 && count($steps) === 1 => $steps[0] * 1.5,
                $step === 0 => ($steps[0] + $steps[1]) / 2,
                // A stored step past the list (steps shortened since) repeats the last step.
                default => $steps[$step] ?? $steps[array_key_last($steps)],
            })],
            Rating::Good => $step + 1 === count($steps)
                ? $graduate()
                : [$state, $step + 1, $this->minutes($steps[$step + 1])],
            Rating::Easy => $graduate(),
        };
    }

    private function decay(): float
    {
        return -self::W[20];
    }

    private function factor(): float
    {
        return 0.9 ** (1 / $this->decay()) - 1;
    }

    private function retrievability(float $stability, int $elapsedDays): float
    {
        return (1 + $this->factor() * $elapsedDays / $stability) ** $this->decay();
    }

    private function initialStability(Rating $rating): float
    {
        return max(self::W[$rating->value - 1], self::STABILITY_MIN);
    }

    private function initialDifficulty(Rating $rating, bool $clamp = true): float
    {
        $difficulty = self::W[4] - exp(self::W[5] * ($rating->value - 1)) + 1;

        return $clamp ? $this->clampDifficulty($difficulty) : $difficulty;
    }

    private function nextIntervalDays(float $stability): int
    {
        $days = ($stability / $this->factor()) * (self::DESIRED_RETENTION ** (1 / $this->decay()) - 1);

        return (int) min(max(round($days), 1), self::MAXIMUM_INTERVAL_DAYS);
    }

    private function shortTermStability(float $stability, Rating $rating): float
    {
        $increase = exp(self::W[17] * ($rating->value - 3 + self::W[18])) * $stability ** -self::W[19];

        if ($rating === Rating::Good || $rating === Rating::Easy) {
            $increase = max($increase, 1.0);
        }

        return $this->clampStability($stability * $increase);
    }

    /** Linear damping toward 10, then mean reversion toward the Easy initial difficulty. */
    private function nextDifficulty(float $difficulty, Rating $rating): float
    {
        $delta = -(self::W[6] * ($rating->value - 3));
        $damped = $difficulty + (10 - $difficulty) * $delta / 9;
        $reverted = self::W[7] * $this->initialDifficulty(Rating::Easy, clamp: false) + (1 - self::W[7]) * $damped;

        return $this->clampDifficulty($reverted);
    }

    private function nextStability(float $difficulty, float $stability, float $retrievability, Rating $rating): float
    {
        $next = $rating === Rating::Again
            ? $this->forgetStability($difficulty, $stability, $retrievability)
            : $this->recallStability($difficulty, $stability, $retrievability, $rating);

        return $this->clampStability($next);
    }

    private function forgetStability(float $difficulty, float $stability, float $retrievability): float
    {
        $longTerm = self::W[11] * $difficulty ** -self::W[12]
            * (($stability + 1) ** self::W[13] - 1)
            * exp((1 - $retrievability) * self::W[14]);
        $shortTerm = $stability / exp(self::W[17] * self::W[18]);

        return min($longTerm, $shortTerm);
    }

    private function recallStability(float $difficulty, float $stability, float $retrievability, Rating $rating): float
    {
        $hardPenalty = $rating === Rating::Hard ? self::W[15] : 1;
        $easyBonus = $rating === Rating::Easy ? self::W[16] : 1;

        return $stability * (1 + exp(self::W[8]) * (11 - $difficulty) * $stability ** -self::W[9]
            * (exp((1 - $retrievability) * self::W[10]) - 1) * $hardPenalty * $easyBonus);
    }

    private function fuzzed(CarbonInterval $interval): CarbonInterval
    {
        $days = (int) $interval->totalDays;
        if ($days < 2.5) {
            return $interval;
        }

        $delta = 1.0;
        foreach (self::FUZZ_RANGES as [$start, $end, $factor]) {
            $delta += $factor * max(min($days, $end) - $start, 0.0);
        }

        $max = (int) min(round($days + $delta), self::MAXIMUM_INTERVAL_DAYS);
        $min = (int) min(max(2, round($days - $delta)), $max);

        // ponytail: PHP round() is half-up where Python's is half-even; off by a day at .5 edges only.
        $fuzzedDays = (int) min(round(mt_rand() / mt_getrandmax() * ($max - $min + 1) + $min), self::MAXIMUM_INTERVAL_DAYS);

        return $this->days($fuzzedDays);
    }

    private function clampStability(float $stability): float
    {
        return max($stability, self::STABILITY_MIN);
    }

    private function clampDifficulty(float $difficulty): float
    {
        return min(max($difficulty, 1.0), 10.0);
    }

    private function minutes(float $minutes): CarbonInterval
    {
        return CarbonInterval::seconds((int) round($minutes * 60));
    }

    private function days(int $days): CarbonInterval
    {
        return CarbonInterval::days($days);
    }
}
