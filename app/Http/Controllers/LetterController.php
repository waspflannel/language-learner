<?php

namespace App\Http\Controllers;

use App\Enums\Rating;
use App\Models\ScriptReview;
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
                'counts' => ['new' => 0, 'learning' => 0, 'review' => 0],
                'modes' => ScriptStudyQueue::MODES,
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
            'counts' => $queue->counts($user, $script['key']),
            'modes' => ScriptStudyQueue::MODES,
        ]);
    }

    public function quiz(
        Request $request,
        ScriptRegistry $scripts,
        ScriptStudyQueue $queue,
        ReviewScheduler $scheduler,
        LetterPrompt $prompts,
    ): Response|RedirectResponse {
        $validated = $request->validate([
            'language' => ['nullable', 'string', 'max:255'],
            'mode' => ['nullable', 'string', Rule::in(ScriptStudyQueue::MODES)],
        ]);

        $mode = $validated['mode'] ?? 'mixed';
        $languages = $this->availableLanguages($request, $scripts);
        $language = $this->resolveLanguage($request, $scripts, $languages);

        if ($language === null) {
            return to_route('letters.index');
        }

        $script = $scripts->forLanguage($language);
        // Catch up first, so items waiting on a fallback interval are rescheduled before we pick the next one.
        $scheduling = $scheduler->catchUp($request->user());
        $review = $queue->nextReview($request->user(), $script['key'], $mode);

        if ($review === null) {
            return Inertia::render('letters/quiz', [
                'scheduling' => $scheduling,
                'language' => $language,
                'languageKey' => $script['key'],
                'mode' => $mode,
                'counts' => $queue->counts($request->user(), $script['key'], $mode),
                'prompt' => null,
                'intervals' => null,
            ]);
        }

        $item = $scripts->item($script['key'], $review->item_key);
        if ($item === null) {
            // The registry no longer has this key; drop the stale row rather than loop.
            $review->delete();

            return to_route('letters.quiz', ['language' => $language, 'mode' => $mode]);
        }

        return Inertia::render('letters/quiz', [
            'scheduling' => $scheduling,
            'language' => $language,
            'languageKey' => $script['key'],
            'mode' => $mode,
            'counts' => $queue->counts($request->user(), $script['key'], $mode),
            'prompt' => [
                'review' => [
                    'id' => $review->id,
                    'item_key' => $review->item_key,
                    'type' => $item['type'],
                    'reps' => $review->reps,
                ],
                ...$prompts->forItem($script['key'], $item),
            ],
            'intervals' => $scheduler->previewIntervals($review),
        ]);
    }

    public function store(Request $request, ScriptReview $scriptReview, ReviewScheduler $scheduler): RedirectResponse
    {
        abort_unless($scriptReview->user_id === $request->user()->id, 404);

        $validated = $request->validate([
            'rating' => ['required', Rule::enum(Rating::class)],
            'reps' => ['required', 'integer'],
            'duration_ms' => ['nullable', 'integer', 'min:0', 'max:3600000'],
            'language' => ['nullable', 'string', 'max:255'],
            'mode' => ['nullable', 'string', Rule::in(ScriptStudyQueue::MODES)],
        ]);

        // The item moved on since the page was rendered (double submit, stale tab): don't rate it twice.
        // ponytail: check-then-write, not atomic; fine for one user, use a conditional UPDATE on reps if requests ever run in parallel.
        if ((int) $validated['reps'] !== $scriptReview->reps) {
            return to_route('letters.quiz', [
                'language' => $validated['language'] ?? null,
                'mode' => $validated['mode'] ?? 'mixed',
            ]);
        }

        $review = $scheduler->review($scriptReview, Rating::from((int) $validated['rating']), $validated['duration_ms'] ?? null);
        Inertia::flash('creditsEarned', $review['credits']);

        return to_route('letters.quiz', [
            'language' => $validated['language'] ?? null,
            'mode' => $validated['mode'] ?? 'mixed',
        ]);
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
        $requested = trim((string) $request->query('language', ''));
        if ($requested !== '' && $scripts->forLanguage($requested) !== null) {
            return $requested;
        }

        return $languages[0] ?? null;
    }
}
