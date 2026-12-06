<?php

namespace App\Http\Controllers;

use App\Enums\Rating;
use App\Services\Script\LetterChart;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class LetterController extends Controller
{
    public function index(Request $request, LetterChart $letters): Response
    {
        $user = $request->user();
        $language = $letters->resolveLanguage($user, $request->input('language'));

        return Inertia::render('letters/index', [
            'language' => $language,
            'languageKey' => $language === null ? null : $letters->scriptKey($language),
            'languages' => $letters->languages($user),
            'items' => $language === null ? [] : $letters->items($user, $language),
        ]);
    }

    public function quiz(Request $request, LetterChart $letters): Response|RedirectResponse
    {
        $language = $letters->resolveLanguage($request->user(), $request->input('language'));

        if ($language === null) {
            return to_route('letters.index');
        }

        return Inertia::render('letters/quiz', [
            'language' => $language,
            'prompts' => $letters->quizPrompts($language),
        ]);
    }

    public function answer(Request $request, LetterChart $letters): RedirectResponse
    {
        $language = $letters->resolveLanguage($request->user(), $request->input('language'));
        abort_if($language === null, 404);

        $validated = $request->validate([
            'item_key' => ['required', 'string', Rule::in($letters->letterKeys($language))],
            'correct' => ['required', 'boolean'],
            'duration_ms' => ['nullable', 'integer', 'min:0', 'max:3600000'],
        ]);

        // There is no rating step on the website: a right pick counts as Good and a miss as Again.
        // ponytail: every posted answer earns credits, with no replay guard on the website; the API
        // uses an idempotency key. Add a cooldown on last_reviewed_at if replays ever matter here.
        $rating = $validated['correct'] ? Rating::Good : Rating::Again;
        $result = $letters->answer($request->user(), $language, $validated['item_key'], $rating, $validated['duration_ms'] ?? null);
        Inertia::flash('creditsEarned', $result['credits']);

        return back();
    }
}
