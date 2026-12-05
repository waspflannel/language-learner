<?php

namespace App\Services\Review;

use App\Enums\CardState;
use App\Enums\Rating;
use App\Models\Card;
use App\Models\ReviewLog;
use App\Models\ScriptReview;
use App\Models\ScriptReviewLog;
use App\Models\User;
use App\Services\Credits\CreditLedger;
use App\Services\Review\Rwkv\ReviewHistory;
use App\Services\Review\Rwkv\RwkvClient;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Schedules word cards and letter-quiz items with the RWKV model: previews for the rating buttons, and
 * recording an answer. Both kinds of item feed one shared history per user.
 *
 * New and lapsed items first go through short learning steps (1m, 10m / 10m) that need no model. The model
 * still sees every step answer, and sets the interval from the moment an item graduates. If the sidecar is down
 * when an item needs a model interval, it gets FALLBACK_INTERVAL_DAYS and is flagged; catchUp() replaces that
 * guess with the model's interval once the sidecar answers again.
 */
class ReviewScheduler
{
    private const LEARNING_STEPS_MINUTES = [1, 10];

    private const RELEARNING_STEPS_MINUTES = [10];

    /** Short on purpose: an early review is cheap, a missed one costs a lapse. */
    private const FALLBACK_INTERVAL_DAYS = 1;

    private const MAX_INTERVAL_DAYS = 36500;

    /** Anki caps logged answer times at 60 s; a card left open longer says nothing more about recall. */
    private const MAX_DURATION_MS = 60_000;

    public function __construct(private RwkvClient $rwkv, private ReviewHistory $history, private CreditLedger $credits) {}

    /**
     * Next-interval labels for each rating, like "1m", "10m", "4d", "3.5mo".
     *
     * @return array<int, string> keyed by Rating value 1..4
     */
    public function previewIntervals(Card|ScriptReview $item, ?\DateTimeInterface $now = null): array
    {
        $now = CarbonImmutable::instance($now ?? now());
        $preview = $this->rwkv->preview($this->history->ownerOf($item), $this->history->itemFor($item), $now);
        $labels = [];

        foreach (Rating::cases() as $rating) {
            $next = $this->nextSchedule($item, $rating, $now, $preview['intervals_days'][$rating->value] ?? null);
            $labels[$rating->value] = $this->intervalLabel($next['due_at']->getTimestamp() - $now->getTimestamp());
        }

        return $labels;
    }

    /**
     * Record an answer: tell the model, then persist the item's new schedule, a review log and the credits it earned.
     * $logUuid names the log when the answer came from another device (sync push, phone), so a retry is a no-op.
     *
     * @template TItem of Card|ScriptReview
     *
     * @param  TItem  $item
     * @return array{item: TItem, credits: float}
     */
    public function review(Card|ScriptReview $item, Rating $rating, ?int $durationMs = null, ?\DateTimeInterface $now = null, ?string $logUuid = null): array
    {
        $now = CarbonImmutable::instance($now ?? now());
        $owner = $this->history->ownerOf($item);
        $stateBefore = $item->state;
        $durationMs = $durationMs === null ? null : min(max($durationMs, 0), self::MAX_DURATION_MS);

        $committed = $this->rwkv->commit($owner, $this->history->eventFor($item, $rating, $now, $durationMs));
        $next = $this->nextSchedule($item, $rating, $now, $committed['interval_days'] ?? null);

        $earned = DB::transaction(function () use ($item, $owner, $rating, $now, $stateBefore, $durationMs, $next, $committed, $logUuid) {
            $item->forceFill([
                ...$next,
                'last_reviewed_at' => $now,
                'reps' => $item->reps + 1,
                'lapses' => $item->lapses + ($stateBefore === CardState::Review && $rating === Rating::Again ? 1 : 0),
            ])->save();

            $log = $item->reviewLogs()->create([
                'uuid' => $logUuid,
                'rating' => $rating,
                'state_before' => $stateBefore,
                'due_after' => $next['due_at'],
                'reviewed_at' => $now,
                'duration_ms' => $durationMs,
                // Null on the item's first review or when the sidecar was down; the review then earns the base.
                'recall_before' => $committed['recall_before'] ?? null,
            ]);

            return $this->credits->earn($owner, $log);
        });

        return ['item' => $item->refresh(), 'credits' => $earned->amount];
    }

    /**
     * Record an answer older than the newest one already logged, without telling the model or moving the item's
     * schedule. Committing it would make the sidecar replay the whole history now; it replays the merged history
     * once on its next cursor check instead.
     */
    public function recordPastAnswer(Card|ScriptReview $item, Rating $rating, ?int $durationMs, CarbonImmutable $answeredAt, string $logUuid): void
    {
        $owner = $this->history->ownerOf($item);
        $durationMs = $durationMs === null ? null : min(max($durationMs, 0), self::MAX_DURATION_MS);

        DB::transaction(function () use ($item, $owner, $rating, $durationMs, $answeredAt, $logUuid) {
            $log = $item->reviewLogs()->create([
                'uuid' => $logUuid,
                'rating' => $rating,
                'state_before' => $item->state,
                'due_after' => $item->due_at ?? $answeredAt,
                'reviewed_at' => $answeredAt,
                'duration_ms' => $durationMs,
                'recall_before' => null,
            ]);

            $this->credits->earn($owner, $log);
        });
    }

    /**
     * Give items that got the fallback interval their real model interval, if the sidecar is reachable.
     * Called on study pages, so the waiting list empties as soon as the sidecar is back.
     *
     * @return array{online: bool, waiting: int}
     */
    public function catchUp(User $user): array
    {
        $waiting = $this->waitingItems($user);
        if ($waiting->isEmpty()) {
            return ['online' => $this->rwkv->isOnline(), 'waiting' => 0];
        }

        $keys = array_values($waiting->map(fn (Card|ScriptReview $item) => $this->history->itemFor($item)['card'])->all());
        $intervals = $this->rwkv->intervalsSinceLastAnswer($user, $keys);
        if ($intervals === null) {
            return ['online' => false, 'waiting' => $waiting->count()];
        }

        $remaining = 0;
        foreach ($waiting as $item) {
            $intervalDays = $intervals[$this->history->itemFor($item)['card']] ?? null;
            if ($intervalDays === null || $item->last_reviewed_at === null) {
                $remaining++;

                continue;
            }

            $item->forceFill([
                'due_at' => CarbonImmutable::instance($item->last_reviewed_at)->addDays($this->reviewDays($intervalDays)),
                'needs_reschedule' => false,
            ])->save();
        }

        return ['online' => true, 'waiting' => $remaining];
    }

    /**
     * Put every word card and letter item back to New, as if never studied. Review logs are kept unless
     * $wipeHistory: the model reads them, so a kept history makes its first predictions after the reset better.
     *
     * @return array{cards: int, letters: int, logs_deleted: int}
     */
    public function resetAll(bool $wipeHistory): array
    {
        $fresh = [
            'state' => CardState::New,
            'step' => null,
            'due_at' => null,
            'last_reviewed_at' => null,
            'reps' => 0,
            'lapses' => 0,
            'needs_reschedule' => false,
        ];

        return DB::transaction(function () use ($fresh, $wipeHistory) {
            $logsDeleted = $wipeHistory ? ReviewLog::query()->delete() + ScriptReviewLog::query()->delete() : 0;

            return [
                'cards' => Card::query()->update($fresh),
                'letters' => ScriptReview::query()->update($fresh),
                'logs_deleted' => $logsDeleted,
            ];
        });
    }

    /**
     * Where an item goes after a rating. $modelIntervalDays is the model's interval for that rating, or null when
     * the sidecar did not answer.
     *
     * @return array{state: CardState, step: ?int, due_at: CarbonImmutable, needs_reschedule: bool}
     */
    private function nextSchedule(Card|ScriptReview $item, Rating $rating, CarbonImmutable $now, ?float $modelIntervalDays): array
    {
        // A never-studied item starts the learning steps at step 0.
        $state = $item->state === CardState::New ? CardState::Learning : $item->state;
        $step = $item->step ?? 0;
        $graduate = fn () => $this->graduated($now, $modelIntervalDays);
        $stay = fn (CardState $state, int $step, float $minutes) => [
            'state' => $state,
            'step' => $step,
            'due_at' => $now->addSeconds((int) round($minutes * 60)),
            'needs_reschedule' => false,
        ];

        if ($state === CardState::Review) {
            return $rating === Rating::Again
                ? $stay(CardState::Relearning, 0, self::RELEARNING_STEPS_MINUTES[0])
                : $graduate();
        }

        $steps = $state === CardState::Learning ? self::LEARNING_STEPS_MINUTES : self::RELEARNING_STEPS_MINUTES;
        if ($step >= count($steps) && $rating !== Rating::Again) {
            return $graduate();
        }

        return match ($rating) {
            Rating::Again => $stay($state, 0, $steps[0]),
            Rating::Hard => $stay($state, $step, match (true) {
                $step === 0 && count($steps) === 1 => $steps[0] * 1.5,
                $step === 0 => ($steps[0] + $steps[1]) / 2,
                // A stored step past the list (steps shortened since) repeats the last step.
                default => $steps[$step] ?? $steps[array_key_last($steps)],
            }),
            Rating::Good => $step + 1 === count($steps) ? $graduate() : $stay($state, $step + 1, $steps[$step + 1]),
            Rating::Easy => $graduate(),
        };
    }

    /**
     * @return array{state: CardState, step: null, due_at: CarbonImmutable, needs_reschedule: bool}
     */
    private function graduated(CarbonImmutable $now, ?float $modelIntervalDays): array
    {
        if ($modelIntervalDays === null) {
            return [
                'state' => CardState::Review,
                'step' => null,
                'due_at' => $now->addDays(self::FALLBACK_INTERVAL_DAYS),
                'needs_reschedule' => true,
            ];
        }

        return [
            'state' => CardState::Review,
            'step' => null,
            'due_at' => $now->addDays($this->reviewDays($modelIntervalDays)),
            'needs_reschedule' => false,
        ];
    }

    /**
     * Review intervals are whole days, at least one: sub-day repeats are what the learning steps are for.
     */
    private function reviewDays(float $intervalDays): int
    {
        return (int) min(max(1, round($intervalDays)), self::MAX_INTERVAL_DAYS);
    }

    /**
     * @return Collection<int, Card|ScriptReview>
     */
    private function waitingItems(User $user): Collection
    {
        $cards = Card::query()
            ->whereHas('deck', fn ($query) => $query->where('user_id', $user->id))
            ->where('needs_reschedule', true)
            ->with('deck.user')
            ->get();
        $letters = $user->scriptReviews()->where('needs_reschedule', true)->get();

        return collect([...$cards->all(), ...$letters->all()]);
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
