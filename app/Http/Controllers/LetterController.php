<?php

namespace App\Http\Controllers;

use App\Enums\Rating;
use App\Services\Review\ReviewScheduler;
use App\Services\Review\ScriptStudyQueue;
use App\Services\Script\LetterPrompt;
use App\Services\Script\ScriptRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class LetterController extends Controller
{
    public function index(Request $request, ScriptRegistry $scripts, ScriptStudyQueue $queue): Response
    {
        $user = $request->user();
        $languages = $this->availableLanguages($request, $scripts);
        $language = $this->resolveLanguage($request, $scripts, $languages);

        if ($language === null) {
            return Inertia::render('letters/index', [
                'language' => null,
                'languageKey' => null,
                'languages' => $languages,
                'items' => [],
            ]);
        }

        $script = $scripts->forLanguage($language);
        $reviews = $queue->reviewsByKey($user, $script['key']);

        $items = array_map(function (array $item) use ($reviews, $queue) {
            $review = $reviews->get($item['key']);

            return [
                'key' => $item['key'],
                'type' => $item['type'],
                'glyph' => $item['glyph'],
                'name' => $item['name'],
                'name_romanized' => $item['name_romanized'],
                'sound' => $item['sound'],
                'translation' => $item['translation'],
                'romanized' => $item['romanized'],
                'forms' => $item['forms'],
                'connects' => $item['connects'],
                'note' => $item['note'],
                'unlocked' => $queue->isUnlocked($item, $reviews),
                'state' => $review?->state->value,
            ];
        }, $script['items']);

        return Inertia::render('letters/index', [
            'language' => $language,
            'languageKey' => $script['key'],
            'languages' => $languages,
            'items' => $items,
        ]);
    }

    /**
     * The whole alphabet as multiple-choice prompts. The page shuffles them, runs the repeat rounds and keeps
     * the score; the server only records each answer.
     */
    public function quiz(Request $request, ScriptRegistry $scripts, LetterPrompt $prompts): Response|RedirectResponse
    {
        $language = $this->resolveLanguage($request, $scripts, $this->availableLanguages($request, $scripts));

        if ($language === null) {
            return to_route('letters.index');
        }

        $script = $scripts->forLanguage($language);

        return Inertia::render('letters/quiz', [
            'language' => $language,
            'prompts' => array_map(
                fn (array $item) => $prompts->forItem($script['key'], $item),
                $scripts->items($script['key'], ['letter']),
            ),
        ]);
    }

    public function answer(Request $request, ScriptRegistry $scripts, ReviewScheduler $scheduler): RedirectResponse
    {
        $language = $this->resolveLanguage($request, $scripts, $this->availableLanguages($request, $scripts));
        abort_if($language === null, 404);
        $script = $scripts->forLanguage($language);

        $validated = $request->validate([
            'item_key' => ['required', 'string', Rule::in($scripts->curriculumKeys($script['key'], ['letter']))],
            'correct' => ['required', 'boolean'],
            'duration_ms' => ['nullable', 'integer', 'min:0', 'max:3600000'],
        ]);

        // The quiz shows every letter, not just due ones, so a letter's first answer creates its progress row.
        $review = $request->user()->scriptReviews()->firstOrCreate([
            'language_key' => $script['key'],
            'item_key' => $validated['item_key'],
        ]);

        // There is no rating step: a right pick counts as Good and a miss as Again.
        // ponytail: every posted answer earns credits, with no replay guard; fine for one local user scoring
        // their own quiz. Add a cooldown on last_reviewed_at before the app is ever exposed to other users.
        $rating = $validated['correct'] ? Rating::Good : Rating::Again;
        $result = $scheduler->review($review, $rating, $validated['duration_ms'] ?? null);
        Inertia::flash('creditsEarned', $result['credits']);

        return back();
    }

    /**
     * Language labels the user can quiz: their decks that have a script, plus
     * Levantine Arabic so the page works before any deck exists.
     *
     * @return list<string>
     */
    private function availableLanguages(Request $request, ScriptRegistry $scripts): array
    {
        $labels = [];

        foreach ($request->user()->decks()->orderBy('name')->get(['language']) as $deck) {
            if ($scripts->forLanguage($deck->language) !== null && ! in_array($deck->language, $labels, true)) {
                $labels[] = $deck->language;
            }
        }

        if ($labels === []) {
            $labels[] = 'Levantine Arabic';
        }

        return $labels;
    }

    /**
     * @param  list<string>  $languages
     */
    private function resolveLanguage(Request $request, ScriptRegistry $scripts, array $languages): ?string
    {
        $requested = trim((string) $request->input('language', ''));
        if ($requested !== '' && $scripts->forLanguage($requested) !== null) {
            return $requested;
        }

        return $languages[0] ?? null;
    }
}
