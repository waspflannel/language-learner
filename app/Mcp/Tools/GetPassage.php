<?php

namespace App\Mcp\Tools;

use App\Services\Reading\PassageLibrary;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Get one reading passage in full: body, romanized, translation, and its tokens in reading order. Word tokens carry romanized, translation, is_new (a word the generator introduced) and `card` (the matching card in the user\'s decks, or null). Each token has an `index` for add-passage-word. needs_gloss is true when some words have no meaning yet (see gloss-passage).')]
class GetPassage extends Tool
{
    use InteractsWithOwnedRecords;

    public function handle(Request $request, PassageLibrary $library): Response
    {
        $data = $request->validate(['passage_id' => ['required', 'integer']]);

        $passage = $this->findPassage($request, $data['passage_id']);
        if (! $passage) {
            return Response::error("Passage {$data['passage_id']} not found.");
        }

        $details = $library->details($passage);
        foreach ($details['tokens'] as $index => $token) {
            $details['tokens'][$index] = ['index' => $index, ...$token];
        }

        return Response::json($details);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'passage_id' => $schema->integer()->description('Passage ID.')->required(),
        ];
    }
}
