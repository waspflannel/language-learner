<?php

namespace App\Mcp\Tools;

use App\Enums\Rating;
use App\Models\ScriptReview;
use App\Services\Review\ReviewScheduler;
use App\Services\Review\ScriptStudyQueue;
use App\Services\Script\ScriptRegistry;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Record a letter-quiz review and reschedule the item with the RWKV scheduler (one shared history with word cards). Identify the item with `id` (from a previously saved review) or with `language` plus `item_key` (for a new item whose id was null). rating: "again", "hard", "good", or "easy", or 1-4. Pass duration_ms (time to answer) when you know it. credits_earned is how many credits this review added to the balance.')]
class SubmitLetterReview extends Tool
{
    use InteractsWithOwnedRecords;

    public function handle(
        Request $request,
        ScriptRegistry $scripts,
        ReviewScheduler $scheduler,
        ScriptStudyQueue $queue,
    ): Response {
        $data = $request->validate([
            'id' => ['nullable', 'integer'],
            'language' => ['nullable', 'string', 'max:255'],
            'item_key' => ['nullable', 'string', 'max:255'],
            'rating' => ['required'],
            'duration_ms' => ['nullable', 'integer', 'min:0', 'max:3600000'],
        ]);

        $value = strtolower(trim((string) $data['rating']));
        $rating = is_numeric($value)
            ? Rating::tryFrom((int) $value)
            : collect(Rating::cases())->first(fn (Rating $case) => strtolower($case->name) === $value);

        if (! $rating) {
            return Response::error('Invalid rating. Use again, hard, good, easy (or 1-4).');
        }

        $review = $this->findOrCreateReview($request, $scripts, $data);
        if (is_string($review)) {
            return Response::error($review);
        }

        $item = $scripts->item($review->language_key, $review->item_key);
        if ($item === null) {
            return Response::error("Unknown script item '{$review->item_key}'.");
        }

        $progress = $queue->reviewsByKey($this->user($request), $review->language_key);
        if (! $queue->isUnlocked($item, $progress)) {
            return Response::error('That item is still locked. Learn its letters and marks first.');
        }

        ['item' => $review, 'credits' => $credits] = $scheduler->review($review, $rating, $data['duration_ms'] ?? null);

        return Response::json([
            'rating' => strtolower($rating->name),
            'id' => $review->id,
            'language_key' => $review->language_key,
            'item_key' => $review->item_key,
            'state' => strtolower($review->state->name),
            'due_at' => $review->due_at?->toIso8601String(),
            'reps' => $review->reps,
            'lapses' => $review->lapses,
            'needs_reschedule' => $review->needs_reschedule,
            'credits_earned' => $credits,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('Script review ID, when the item already has one.'),
            'language' => $schema->string()->description('Required with item_key when id is omitted. Deck language or registry key.'),
            'item_key' => $schema->string()->description('Required with language when id is omitted, e.g. "letter:ba".'),
            'rating' => $schema->string()->description('again | hard | good | easy (or "1"-"4").')->required(),
            'duration_ms' => $schema->integer()->description('Optional. Milliseconds from showing the item to the answer.'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return ScriptReview|string
     */
    private function findOrCreateReview(Request $request, ScriptRegistry $scripts, array $data): mixed
    {
        if (! empty($data['id'])) {
            $review = $this->user($request)->scriptReviews()->whereKey($data['id'])->first();

            return $review ?? "Script review {$data['id']} not found.";
        }

        if (empty($data['language']) || empty($data['item_key'])) {
            return 'Pass id, or language plus item_key.';
        }

        $script = $scripts->forLanguage($data['language']) ?? $scripts->forKey($data['language']);
        if ($script === null) {
            return "No letter quiz is available for '{$data['language']}' yet.";
        }

        if ($scripts->item($script['key'], $data['item_key']) === null) {
            return "Unknown script item '{$data['item_key']}'.";
        }

        return $this->user($request)->scriptReviews()->firstOrCreate(
            [
                'language_key' => $script['key'],
                'item_key' => $data['item_key'],
            ],
            [
                'language_key' => $script['key'],
                'item_key' => $data['item_key'],
            ],
        );
    }
}
