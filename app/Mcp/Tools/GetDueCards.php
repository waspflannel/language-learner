<?php

namespace App\Mcp\Tools;

use App\Services\Review\ReviewScheduler;
use App\Services\Review\StudyQueue;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Get the cards due for study in a deck right now (learning, review, and today\'s new cards), in study order. Each card includes `intervals`: the next interval for each rating (1=again, 2=hard, 3=good, 4=easy). Quiz the user, then call submit-review.')]
class GetDueCards extends Tool
{
    use InteractsWithOwnedRecords;

    public function handle(Request $request, StudyQueue $queue, ReviewScheduler $scheduler): Response
    {
        $data = $request->validate([
            'deck_id' => ['required', 'integer'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $deck = $this->findDeck($request, $data['deck_id']);

        if (! $deck) {
            return Response::error("Deck {$data['deck_id']} not found.");
        }

        $cards = $queue->dueCards($deck, $data['limit'] ?? 20);

        return Response::json([
            'counts' => $queue->counts($deck),
            'cards' => $cards->map(fn ($card) => $this->cardData($card) + [
                'intervals' => $scheduler->previewIntervals($card),
            ])->values()->all(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'deck_id' => $schema->integer()->description('Deck ID.')->required(),
            'limit' => $schema->integer()->description('Max cards to return (default 20).'),
        ];
    }
}
