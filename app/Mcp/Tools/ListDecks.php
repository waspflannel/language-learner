<?php

namespace App\Mcp\Tools;

use App\Services\Review\StudyQueue;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List all of the user\'s decks with their language, total card count, and how many cards are due to study right now (new / learning / review).')]
class ListDecks extends Tool
{
    use InteractsWithOwnedRecords;

    public function handle(Request $request, StudyQueue $queue): Response
    {
        $decks = $this->user($request)->decks()->withCount('cards')->orderBy('name')->get();

        return Response::json($decks->map(fn ($deck) => [
            'id' => $deck->id,
            'name' => $deck->name,
            'language' => $deck->language,
            'description' => $deck->description,
            'new_cards_per_day' => $deck->new_cards_per_day,
            'card_count' => $deck->cards_count,
            'due' => $queue->counts($deck),
        ])->all());
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
