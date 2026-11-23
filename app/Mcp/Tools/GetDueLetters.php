<?php

namespace App\Mcp\Tools;

use App\Models\ScriptReview;
use App\Services\Review\ScriptReviewScheduler;
use App\Services\Review\ScriptStudyQueue;
use App\Services\Script\LetterPrompt;
use App\Services\Script\ScriptRegistry;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Get letter-quiz items due now for a language, in study order. Modes: mixed (default), letters, forms, marks, words. Each item includes a multiple-choice prompt and `intervals` for again/hard/good/easy. `correct_key` and reveal fields are included so you can judge the answer: hide them until the user answers. New items may have `id` null; submit-letter-review accepts `item_key` in that case. This does not create progress rows.')]
class GetDueLetters extends Tool
{
    use InteractsWithOwnedRecords;

    public function handle(
        Request $request,
        ScriptRegistry $scripts,
        ScriptStudyQueue $queue,
        ScriptReviewScheduler $scheduler,
        LetterPrompt $prompts,
    ): Response {
        $data = $request->validate([
            'language' => ['required', 'string', 'max:255'],
            'mode' => ['nullable', 'string', 'in:'.implode(',', ScriptStudyQueue::MODES)],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $script = $scripts->forLanguage($data['language']) ?? $scripts->forKey($data['language']);
        if ($script === null) {
            return Response::error("No letter quiz is available for '{$data['language']}' yet. Arabic (Levantine or MSA) is supported.");
        }

        $mode = $data['mode'] ?? 'mixed';
        $reviews = $queue->dueReviews($this->user($request), $script['key'], $mode, $data['limit'] ?? 20);

        $items = $reviews->map(function (ScriptReview $review) use ($scripts, $script, $prompts, $scheduler) {
            $item = $scripts->item($script['key'], $review->item_key);
            if ($item === null) {
                return null;
            }

            $preview = $review->exists ? $review : new ScriptReview([
                'state' => 0,
                'step' => null,
                'stability' => null,
                'difficulty' => null,
                'last_reviewed_at' => null,
                'reps' => 0,
            ]);

            return [
                'id' => $review->exists ? $review->id : null,
                'item_key' => $review->item_key,
                'type' => $item['type'],
                'reps' => $review->reps,
                'intervals' => $scheduler->previewIntervals($preview),
                ...$prompts->forItem($script['key'], $item),
            ];
        })->filter()->values()->all();

        return Response::json([
            'language_key' => $script['key'],
            'mode' => $mode,
            'counts' => $queue->counts($this->user($request), $script['key'], $mode),
            'items' => $items,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'language' => $schema->string()->description('Deck language label or registry key, e.g. "Levantine Arabic".')->required(),
            'mode' => $schema->string()->description('mixed | letters | forms | marks | words (default mixed).'),
            'limit' => $schema->integer()->description('Max items to return (default 20).'),
        ];
    }
}
