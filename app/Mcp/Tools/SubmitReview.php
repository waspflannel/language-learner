<?php

namespace App\Mcp\Tools;

use App\Enums\Rating;
use App\Enums\StudyMode;
use App\Services\Review\StudyQueue;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Record a review of a card and reschedule it with the RWKV scheduler. rating: "again" (forgot), "hard", "good", or "easy", or 1-4. Pass duration_ms (how long the user took to answer) when you know it. Returns the card\'s new state and due date; needs_reschedule true means the scheduler was offline and the card got a 1-day placeholder interval. credits_earned is how many credits this review added to the balance (0 for a card that was not due yet: extra practice earns nothing).')]
class SubmitReview extends Tool
{
    use InteractsWithOwnedRecords;

    public function handle(Request $request, StudyQueue $queue): Response
    {
        $data = $request->validate([
            'card_id' => ['required', 'integer'],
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

        $card = $this->findCard($request, $data['card_id']);

        if (! $card) {
            return Response::error("Card {$data['card_id']} not found.");
        }

        // MCP has no done screen to opt in from, so a seen card that isn't due is always extra practice: rated, no credits.
        $review = $queue->review($card, $rating, $data['duration_ms'] ?? null, StudyMode::More);
        if ($review === null) {
            return Response::error("Card {$data['card_id']} is new and today's new-card limit is used up.");
        }
        ['item' => $card, 'credits' => $credits] = $review;

        return Response::json(['rating' => strtolower($rating->name)] + $this->cardData($card) + [
            'needs_reschedule' => $card->needs_reschedule,
            'credits_earned' => $credits,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'card_id' => $schema->integer()->description('Card ID.')->required(),
            'rating' => $schema->string()->description('again | hard | good | easy (or "1"-"4").')->required(),
            'duration_ms' => $schema->integer()->description('Optional. Milliseconds from showing the card to the answer.'),
        ];
    }
}
