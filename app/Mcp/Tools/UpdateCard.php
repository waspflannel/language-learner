<?php

namespace App\Mcp\Tools;

use App\Enums\PartOfSpeech;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[Description('Edit a card\'s word, romanized form, translation, or part of speech. Only the fields you pass are changed; scheduling state is kept.')]
class UpdateCard extends Tool
{
    use InteractsWithOwnedRecords;

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'card_id' => ['required', 'integer'],
            'word' => ['sometimes', 'required', 'string', 'max:255'],
            'romanized' => ['sometimes', 'nullable', 'string', 'max:255'],
            'translation' => ['sometimes', 'required', 'string', 'max:255'],
            'part_of_speech' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        $card = $this->findCard($request, $data['card_id']);

        if (! $card) {
            return Response::error("Card {$data['card_id']} not found.");
        }

        if (array_key_exists('part_of_speech', $data)) {
            $data['part_of_speech'] = PartOfSpeech::normalize($data['part_of_speech']);
        }

        $card->update(collect($data)->except('card_id')->all());

        return Response::json($this->cardData($card));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'card_id' => $schema->integer()->description('Card ID.')->required(),
            'word' => $schema->string(),
            'romanized' => $schema->string()->nullable(),
            'translation' => $schema->string(),
            'part_of_speech' => $schema->string()->nullable()->description('noun, verb, adjective, adverb, phrase or other; anything else clears it.'),
        ];
    }
}
