<?php

namespace App\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Create a new deck. `language` is the language being learned (e.g. "Japanese", "Spanish"); it drives how AI guides, passages and chat are written for it.')]
class CreateDeck extends Tool
{
    use InteractsWithOwnedRecords;

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'language' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'new_cards_per_day' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);

        $deck = $this->user($request)->decks()->create(array_filter($data, fn ($v) => $v !== null));

        return Response::json($deck->fresh()->only(['id', 'name', 'language', 'description', 'new_cards_per_day']));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description('Deck name.')->required(),
            'language' => $schema->string()->description('Language being learned, e.g. "Japanese".')->required(),
            'description' => $schema->string()->description('Optional description.'),
            'new_cards_per_day' => $schema->integer()->description('Max new cards introduced per day, 1-500 (default 20).'),
        ];
    }
}
