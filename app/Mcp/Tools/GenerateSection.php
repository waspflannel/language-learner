<?php

namespace App\Mcp\Tools;

use App\Exceptions\GenerationException;
use App\Services\Generation\LanguageRegistry;
use App\Services\Generation\SectionGenerator;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;

#[IsOpenWorld]
#[Description('Generate (or regenerate) an AI extra section for a card, e.g. conjugations, plurals, or example sentences. Available types depend on the deck language and part of speech; call get-card to see `available_section_types`. Overwrites an existing section of the same type.')]
class GenerateSection extends Tool
{
    use InteractsWithOwnedRecords;

    public function handle(Request $request, LanguageRegistry $registry, SectionGenerator $generator): Response
    {
        $data = $request->validate([
            'card_id' => ['required', 'integer'],
            'type' => ['required', 'string'],
        ]);

        $card = $this->findCard($request, $data['card_id']);

        if (! $card) {
            return Response::error("Card {$data['card_id']} not found.");
        }

        $types = $registry->sectionTypesFor($card);

        if (! array_key_exists($data['type'], $types)) {
            return Response::error("Unknown section type '{$data['type']}' for this card. Valid types: ".(implode(', ', array_keys($types)) ?: 'none'));
        }

        try {
            $section = $generator->generate($card, $data['type']);
        } catch (GenerationException $e) {
            return Response::error($e->getMessage());
        }

        return Response::json([
            'card_id' => $card->id,
            'type' => $section->type,
            'rendered' => $section->rendered,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'card_id' => $schema->integer()->description('Card ID.')->required(),
            'type' => $schema->string()->description('Section type key from get-card\'s available_section_types.')->required(),
        ];
    }
}
