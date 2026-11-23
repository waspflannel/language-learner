<?php

namespace App\Services\Review;

use App\Enums\CardState;
use App\Models\ScriptReview;
use App\Models\ScriptReviewLog;
use App\Models\User;
use App\Services\Script\ScriptRegistry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * What to drill next in a script: due learning items, then due reviews, then
 * new curriculum items within today's budget.
 */
class ScriptStudyQueue
{
    /** Same "learn ahead" window as vocabulary reviews. */
    private const LEARN_AHEAD_MINUTES = 20;

    /** New script items introduced per language per day. */
    private const NEW_PER_DAY = 8;

    public const MODES = ['mixed', 'letters', 'forms', 'marks', 'words'];

    /** @var array<string, list<string>> */
    private const TYPES = [
        'mixed' => ['letter', 'letter-forms', 'haraka', 'word'],
        'letters' => ['letter'],
        'forms' => ['letter-forms'],
        'marks' => ['haraka'],
        'words' => ['word'],
    ];

    public function __construct(private ScriptRegistry $registry) {}

    /**
     * @return list<string>|null
     */
    public function typesForMode(string $mode): ?array
    {
        return self::TYPES[$mode] ?? null;
    }

    /**
     * Next item to drill, or null when done for now. Creates a ScriptReview row
     * when introducing a brand-new curriculum item so the quiz has an id to rate.
     */
    public function nextReview(User $user, string $languageKey, string $mode = 'mixed'): ?ScriptReview
    {
        $types = $this->typesForMode($mode);
        if ($types === null) {
            return null;
        }

        return $this->learningDue($user, $languageKey, $types)->first()
            ?? $this->reviewDue($user, $languageKey, $types)->first()
            ?? ($this->remainingNewBudget($user, $languageKey) > 0
                ? $this->nextNew($user, $languageKey, $types)
                : null)
            ?? $this->learning($user, $languageKey, $types)
                ->where('due_at', '<=', now()->addMinutes(self::LEARN_AHEAD_MINUTES))
                ->first();
    }

    /**
     * Due items for listing, in study order. New curriculum items that do not
     * yet have a row are returned as unsaved models (no id) so a read-only
     * listing does not create progress rows.
     *
     * @return Collection<int, ScriptReview>
     */
    public function dueReviews(User $user, string $languageKey, string $mode = 'mixed', int $limit = 20): Collection
    {
        $types = $this->typesForMode($mode);
        if ($types === null) {
            return collect();
        }

        $reviews = $this->learningDue($user, $languageKey, $types)->limit($limit)->get();
        $reviews = $reviews->concat($this->reviewDue($user, $languageKey, $types)->limit($limit - $reviews->count())->get());

        $newLimit = min($limit - $reviews->count(), $this->remainingNewBudget($user, $languageKey));
        if ($newLimit > 0) {
            $reviews = $reviews->concat($this->upcomingNew($user, $languageKey, $types, $newLimit));
        }

        return $reviews->values();
    }

    /**
     * @return array{new: int, learning: int, review: int}
     */
    public function counts(User $user, string $languageKey, string $mode = 'mixed'): array
    {
        $types = $this->typesForMode($mode);
        if ($types === null) {
            return ['new' => 0, 'learning' => 0, 'review' => 0];
        }

        return [
            'new' => min(
                $this->upcomingNew($user, $languageKey, $types, self::NEW_PER_DAY)->count(),
                $this->remainingNewBudget($user, $languageKey),
            ),
            'learning' => $this->learningDue($user, $languageKey, $types)->count(),
            'review' => $this->reviewDue($user, $languageKey, $types)->count(),
        ];
    }

    /**
     * Today's new-item budget minus new items already studied since the start of today (app timezone).
     */
    public function remainingNewBudget(User $user, string $languageKey): int
    {
        $introducedToday = ScriptReviewLog::query()
            ->whereHas('scriptReview', fn (Builder $query) => $query
                ->where('user_id', $user->id)
                ->where('language_key', $languageKey))
            ->where('state_before', CardState::New)
            ->where('reviewed_at', '>=', now()->startOfDay())
            ->count();

        return max(0, self::NEW_PER_DAY - $introducedToday);
    }

    /**
     * @param  list<string>  $types
     */
    private function nextNew(User $user, string $languageKey, array $types): ?ScriptReview
    {
        $upcoming = $this->upcomingNew($user, $languageKey, $types, 1)->first();
        if ($upcoming === null) {
            return null;
        }

        if ($upcoming->exists) {
            return $upcoming;
        }

        return $user->scriptReviews()->firstOrCreate(
            [
                'language_key' => $languageKey,
                'item_key' => $upcoming->item_key,
            ],
            ['language_key' => $languageKey, 'item_key' => $upcoming->item_key],
        );
    }

    /**
     * Existing New rows and not-yet-created curriculum items, in order, that are unlocked.
     *
     * @param  list<string>  $types
     * @return Collection<int, ScriptReview>
     */
    private function upcomingNew(User $user, string $languageKey, array $types, int $limit): Collection
    {
        $reviews = $this->reviewsByKey($user, $languageKey);
        $upcoming = collect();

        foreach ($this->registry->items($languageKey, $types) as $item) {
            if ($upcoming->count() >= $limit) {
                break;
            }
            if (! $this->isUnlocked($item, $reviews)) {
                continue;
            }

            $existing = $reviews->get($item['key']);
            if ($existing === null) {
                // make() sets user_id (not mass-assignable) so the unsaved item still knows its owner.
                $upcoming->push($user->scriptReviews()->make([
                    'language_key' => $languageKey,
                    'item_key' => $item['key'],
                ]));

                continue;
            }
            if ($existing->state === CardState::New) {
                $upcoming->push($existing);
            }
        }

        return $upcoming->values();
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  Collection<string, ScriptReview>  $reviews
     */
    public function isUnlocked(array $item, Collection $reviews): bool
    {
        $required = $item['depends_on'];

        // Words also need the basic short-vowel marks, even if a word happens not to use all of them.
        if ($item['type'] === 'word') {
            $required = array_values(array_unique([
                ...$required,
                'haraka:fatha',
                'haraka:damma',
                'haraka:kasra',
                'haraka:sukun',
            ]));
        }

        foreach ($required as $key) {
            $review = $reviews->get($key);
            if ($review === null || $review->state === CardState::New) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return Collection<string, ScriptReview>
     */
    public function reviewsByKey(User $user, string $languageKey): Collection
    {
        return $user->scriptReviews()
            ->where('language_key', $languageKey)
            ->get()
            ->keyBy('item_key');
    }

    /**
     * @param  list<string>  $types
     * @return Builder<ScriptReview>
     */
    private function scoped(User $user, string $languageKey, array $types): Builder
    {
        $keys = $this->registry->curriculumKeys($languageKey, $types);

        return $user->scriptReviews()->getQuery()
            ->where('language_key', $languageKey)
            ->whereIn('item_key', $keys);
    }

    /**
     * @param  list<string>  $types
     * @return Builder<ScriptReview>
     */
    private function learning(User $user, string $languageKey, array $types): Builder
    {
        return $this->scoped($user, $languageKey, $types)
            ->whereIn('state', [CardState::Learning, CardState::Relearning])
            ->orderBy('due_at');
    }

    /**
     * @param  list<string>  $types
     * @return Builder<ScriptReview>
     */
    private function learningDue(User $user, string $languageKey, array $types): Builder
    {
        return $this->learning($user, $languageKey, $types)->where('due_at', '<=', now());
    }

    /**
     * @param  list<string>  $types
     * @return Builder<ScriptReview>
     */
    private function reviewDue(User $user, string $languageKey, array $types): Builder
    {
        return $this->scoped($user, $languageKey, $types)
            ->where('state', CardState::Review)
            ->where('due_at', '<=', now())
            ->orderBy('due_at');
    }
}
