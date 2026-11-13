<?php

namespace App\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[IsDestructive]
#[Description('Permanently delete a card, including its review history and generated sections.')]
class DeleteCard extends Tool
{
    use InteractsWithOwnedRecords;

    public function handle(Request $request): Response
    {
        $data = $request->validate(['card_id' => ['required', 'integer']]);

        $card = $this->findCard($request, $data['card_id']);

        if (! $card) {
            return Response::error("Card {$data['card_id']} not found.");
        }

        $card->delete();

        return Response::json(['deleted' => true, 'card_id' => $card->id, 'word' => $card->word]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'card_id' => $schema->integer()->description('Card ID.')->required(),
        ];
    }
}
