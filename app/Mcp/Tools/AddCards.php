<?php

namespace App\Mcp\Tools;

use App\Enums\PartOfSpeech;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Add one or more vocabulary cards to a deck. Words that already exist in the deck (exact match) are skipped and reported as duplicates.')]
class AddCards extends Tool
{
    use InteractsWithOwnedRecords;

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'deck_id' => ['required', 'integer'],
            'cards' => ['required', 'array', 'min:1', 'max:500'],
            'cards.*.word' => ['required', 'string', 'max:255'],
            'cards.*.romanized' => ['nullable', 'string', 'max:255'],
            'cards.*.translation' => ['required', 'string', 'max:255'],
            'cards.*.part_of_speech' => ['nullable', 'string', 'max:255'],
        ]);

        $deck = $this->findDeck($request, $data['deck_id']);

        if (! $deck) {
            return Response::error("Deck {$data['deck_id']} not found.");
        }

        $seen = array_flip($deck->cards()->pluck('word')->all());
        $created = [];
        $duplicates = [];

        DB::transaction(function () use ($data, $deck, &$seen, &$created, &$duplicates) {
            foreach ($data['cards'] as $input) {
                $word = trim($input['word']);

                if (isset($seen[$word])) {
                    $duplicates[] = $word;

                    continue;
                }

                $seen[$word] = true;
                $created[] = $deck->cards()->create([
                    'word' => $word,
                    'romanized' => filled($input['romanized'] ?? null) ? trim($input['romanized']) : null,
                    'translation' => trim($input['translation']),
                    'part_of_speech' => PartOfSpeech::normalize($input['part_of_speech'] ?? null),
                ]);
            }
        });

        return Response::json([
            'created' => count($created),
            'duplicates_skipped' => $duplicates,
            'cards' => array_map(fn ($card) => ['id' => $card->id, 'word' => $card->word], $created),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'deck_id' => $schema->integer()->description('Deck ID.')->required(),
            'cards' => $schema->array()->items($schema->object([
                'word' => $schema->string()->description('The word in the target language.')->required(),
                'romanized' => $schema->string()->description('Optional romanization / reading.'),
                'translation' => $schema->string()->description('Meaning in the user\'s language.')->required(),
                'part_of_speech' => $schema->string()->description('Optional: noun, verb, adjective, adverb, phrase or other (abbreviations like n/v/adj are accepted; anything else is dropped).'),
            ]))->description('Cards to add (max 500).')->required(),
        ];
    }
}
