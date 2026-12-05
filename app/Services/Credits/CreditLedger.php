<?php

namespace App\Services\Credits;

use App\Models\CreditEntry;
use App\Models\ReviewLog;
use App\Models\ScriptReviewLog;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Credits Jaden earns by reviewing and spends on real purchases. Every earn and spend is one signed ledger row,
 * so the balance is their sum.
 *
 * A review pays BASE_CREDITS plus a bonus for how unlikely recall was. recall_before comes from the model before
 * the answer, so the chosen rating can't inflate it.
 */
class CreditLedger
{
    public const BASE_CREDITS = 1.0;

    /** 95% recall earns about 1.2, 40% recall about 3.4. */
    public const DIFFICULTY_BONUS_WEIGHT = 4.0;

    private const RECENT_EARNINGS = 10;

    /**
     * Pay for one review. Called inside the review's transaction, so a log never exists without its credits.
     *
     * ponytail: pays for any rating, due or not (MCP can rate a card again right away). Fine for one honest user;
     * only pay due reviews if the session engine in DESIGN.md is built.
     */
    public function earn(User $user, ReviewLog|ScriptReviewLog $log): CreditEntry
    {
        $bonus = $this->difficultyBonus($log->recall_before);
        $isWord = $log instanceof ReviewLog;

        return $user->creditEntries()->create([
            // Same uuid as the log: the earn origin recomputes for a pushed review overwrites this one on pull.
            'uuid' => $log->uuid,
            'review_log_id' => $isWord ? $log->id : null,
            'script_review_log_id' => $isWord ? null : $log->id,
            'amount' => round(self::BASE_CREDITS + $bonus, 2),
            'description' => $isWord ? 'Word review' : 'Letter review',
            'breakdown' => [
                'base' => self::BASE_CREDITS,
                'bonus' => round($bonus, 2),
                'recall_before' => $log->recall_before,
            ],
        ]);
    }

    /**
     * Record a purchase. The caller has already checked that $amount fits the balance.
     */
    public function spend(User $user, string $description, float $amount): CreditEntry
    {
        return $user->creditEntries()->create([
            'amount' => -round($amount, 2),
            'description' => $description,
        ]);
    }

    public function balance(User $user): float
    {
        return round((float) $user->creditEntries()->sum('amount'), 2);
    }

    /**
     * Every spend row, newest first, with amounts shown positive.
     *
     * ponytail: unpaginated; purchases are rare. Paginate if the list ever gets long.
     *
     * @return Collection<int, array{id: int, description: string, amount: float, created_at: string|null}>
     */
    public function purchases(User $user): Collection
    {
        return $user->creditEntries()
            ->where('amount', '<', 0)
            ->latest('id')
            ->get()
            ->map(fn (CreditEntry $entry) => [
                'id' => $entry->id,
                'description' => $entry->description,
                'amount' => abs($entry->amount),
                'created_at' => $entry->created_at?->toIso8601String(),
            ]);
    }

    /**
     * @return Collection<int, array{id: int, description: string, amount: float, recall_before: float|null, created_at: string|null}>
     */
    public function recentEarnings(User $user): Collection
    {
        return $user->creditEntries()
            ->where('amount', '>', 0)
            ->latest('id')
            ->limit(self::RECENT_EARNINGS)
            ->get()
            ->map(fn (CreditEntry $entry) => [
                'id' => $entry->id,
                'description' => $entry->description,
                'amount' => $entry->amount,
                'recall_before' => $entry->breakdown['recall_before'] ?? null,
                'created_at' => $entry->created_at?->toIso8601String(),
            ]);
    }

    /**
     * A first-ever review (or one made while the sidecar was down) has no recall score and earns no bonus.
     */
    private function difficultyBonus(?float $recallBefore): float
    {
        if ($recallBefore === null) {
            return 0.0;
        }

        // The model's output is a probability; clamp so a bad value can never pay less than the base.
        return self::DIFFICULTY_BONUS_WEIGHT * (1 - min(max($recallBefore, 0.0), 1.0));
    }
}
