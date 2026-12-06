<?php

namespace App\Mcp\Tools;

use App\Exceptions\GenerationException;
use App\Services\Generation\GuideGenerator;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;

#[IsOpenWorld]
#[Description('Generate (or regenerate) a card\'s AI reference guide: grammar tables for its part of speech (conjugations, plural/gender forms, adjective agreement), root or word family, example sentences and usage notes. Overwrites the cached guide; get-card returns it as `guide`.')]
class GenerateGuide extends Tool
{
    use InteractsWithOwnedRecords;

    public function handle(Request $request, GuideGenerator $generator): Response
    {
        $data = $request->validate(['card_id' => ['required', 'integer']]);

        $card = $this->findCard($request, $data['card_id']);

        if (! $card) {
            return Response::error("Card {$data['card_id']} not found.");
        }

        try {
            $guide = $generator->generate($card);
        } catch (GenerationException $e) {
            return Response::error($e->getMessage());
        }

        return Response::json([
            'card_id' => $card->id,
            'guide' => $guide->rendered,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'card_id' => $schema->integer()->description('Card ID.')->required(),
        ];
    }
}
