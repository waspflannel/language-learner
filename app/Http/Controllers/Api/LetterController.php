<?php

namespace App\Http\Controllers\Api;

use App\Enums\Rating;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LetterAnswerRequest;
use App\Services\Credits\CreditLedger;
use App\Services\Script\LetterChart;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LetterController extends Controller
{
    /**
     * The letter chart with progress, for `?language=` or the user's first quizzable language.
     */
    public function index(Request $request, LetterChart $letters): JsonResponse
    {
        $user = $request->user();
        $language = $letters->resolveLanguage($user, $request->query('language'));

        return response()->json(['data' => [
            'language' => $language,
            'language_key' => $language === null ? null : $letters->scriptKey($language),
            'languages' => $letters->languages($user),
            'items' => $language === null ? [] : $letters->items($user, $language),
        ]]);
    }

    /**
     * Every letter as a multiple-choice prompt; the app shuffles and repeats misses.
     */
    public function quiz(Request $request, LetterChart $letters): JsonResponse
    {
        $language = $letters->resolveLanguage($request->user(), $request->query('language'));
        abort_if($language === null, 404);

        return response()->json(['data' => [
            'language' => $language,
            'prompts' => $letters->quizPrompts($language),
        ]]);
    }

    public function answer(LetterAnswerRequest $request, LetterChart $letters, CreditLedger $ledger): JsonResponse
    {
        $data = $request->validated();
        $result = $letters->answer($request->user(), $data['language'], $data['item_key'], Rating::from((int) $data['rating']), $data['duration_ms'] ?? null);
        $review = $result['item'];

        return response()->json(['data' => [
            'item' => [
                ...$review->only('language_key', 'item_key', 'due_at', 'last_reviewed_at', 'reps', 'lapses'),
                'state' => $review->state->value,
            ],
            'credits_earned' => $result['credits'],
            'balance' => $ledger->balance($request->user()),
        ]]);
    }
}
