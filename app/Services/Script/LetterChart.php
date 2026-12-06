<?php

namespace App\Services\Script;

use App\Enums\Rating;
use App\Models\ScriptReview;
use App\Models\User;
use App\Services\Review\ReviewScheduler;
use App\Services\Review\ScriptStudyQueue;

/**
 * The Letters area (reference chart + quiz) for the website and the API.
 *
 * @phpstan-import-type Script from ScriptRegistry
 */
class LetterChart
{
    public function __construct(
        private ScriptRegistry $scripts,
        private ScriptStudyQueue $queue,
        private LetterPrompt $prompts,
        private ReviewScheduler $scheduler,
    ) {}

    /**
     * Language labels the user can quiz: their decks that have a script, plus
     * Levantine Arabic so the page works before any deck exists.
     *
     * @return list<string>
     */
    public function languages(User $user): array
    {
        $labels = [];

        foreach ($user->decks()->orderBy('name')->get(['language']) as $deck) {
            if ($this->scripts->forLanguage($deck->language) !== null && ! in_array($deck->language, $labels, true)) {
                $labels[] = $deck->language;
            }
        }

        if ($labels === []) {
            $labels[] = 'Levantine Arabic';
        }

        return $labels;
    }

    /**
     * The requested language when it has a script, else the user's first one.
     */
    public function resolveLanguage(User $user, mixed $requested): ?string
    {
        $requested = is_string($requested) ? trim($requested) : '';

        if ($requested !== '' && $this->scripts->forLanguage($requested) !== null) {
            return $requested;
        }

        return $this->languages($user)[0] ?? null;
    }

    /**
     * Every chart item with the user's progress state on it.
     *
     * @return list<array<string, mixed>>
     */
    public function items(User $user, string $language): array
    {
        $script = $this->script($language);
        $reviews = $this->queue->reviewsByKey($user, $script['key']);

        return array_map(fn (array $item) => [
            'key' => $item['key'],
            'type' => $item['type'],
            'glyph' => $item['glyph'],
            'name' => $item['name'],
            'name_romanized' => $item['name_romanized'],
            'sound' => $item['sound'],
            'forms' => $item['forms'],
            'connects' => $item['connects'],
            'note' => $item['note'],
            'state' => $reviews->get($item['key'])?->state->value,
        ], $script['items']);
    }

    /**
     * The whole alphabet as multiple-choice prompts. The client shuffles them, runs the repeat rounds and keeps
     * the score; the server only records each answer.
     *
     * @return list<array<string, mixed>>
     */
    public function quizPrompts(string $language): array
    {
        $key = $this->scriptKey($language);

        return array_map(
            fn (array $item) => $this->prompts->forItem($key, $item),
            $this->scripts->items($key, ['letter']),
        );
    }

    /**
     * @return list<string>
     */
    public function letterKeys(string $language): array
    {
        return $this->scripts->curriculumKeys($this->scriptKey($language), ['letter']);
    }

    public function scriptKey(string $language): string
    {
        return $this->script($language)['key'];
    }

    /**
     * Record one quiz answer. The quiz shows every letter, not just due ones, so a letter's first
     * answer creates its progress row.
     *
     * @return array{item: ScriptReview, credits: float}
     */
    public function answer(User $user, string $language, string $itemKey, Rating $rating, ?int $durationMs): array
    {
        $review = $user->scriptReviews()->firstOrCreate([
            'language_key' => $this->scriptKey($language),
            'item_key' => $itemKey,
        ]);

        return $this->scheduler->review($review, $rating, $durationMs);
    }

    /**
     * @return Script
     */
    private function script(string $language): array
    {
        $script = $this->scripts->forLanguage($language);
        abort_if($script === null, 404);

        return $script;
    }
}
