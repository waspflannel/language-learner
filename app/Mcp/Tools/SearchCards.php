<?php

namespace App\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List cards in a deck, optionally filtered by a substring match on word, romanized form, or translation. Returns card fields and scheduling state.')]
class SearchCards extends Tool
{
    use InteractsWithOwnedRecords;

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'deck_id' => ['required', 'integer'],
            'query' => ['nullable', 'string', 'max:255'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);

        $deck = $this->findDeck($request, $data['deck_id']);

        if (! $deck) {
            return Response::error("Deck {$data['deck_id']} not found.");
        }

        $query = $deck->cards()->orderBy('word');

        if (filled($data['query'] ?? null)) {
            $like = '%'.$data['query'].'%';
            $query->where(fn ($q) => $q->where('word', 'like', $like)
                ->orWhere('romanized', 'like', $like)
                ->orWhere('translation', 'like', $like));
        }

        $total = (clone $query)->count();
        $cards = $query->limit($data['limit'] ?? 50)->get();

        return Response::json([
            'total_matches' => $total,
            'cards' => $cards->map(fn ($card) => $this->cardData($card))->all(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'deck_id' => $schema->integer()->description('Deck ID.')->required(),
            'query' => $schema->string()->description('Optional search text (matches word, romanized, translation).'),
            'limit' => $schema->integer()->description('Max cards to return (default 50, max 500).'),
        ];
    }
}
