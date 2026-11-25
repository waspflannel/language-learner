<?php

namespace App\Mcp\Tools;

use App\Exceptions\GenerationException;
use App\Services\Generation\PassageGenerator;
use App\Services\Reading\PassageLibrary;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Save a passage the user (or you) wrote so they can read it in the app. Words are split for tapping and matched against the user\'s cards. Pass romanized/translation if you have them; set gloss to true to have the AI add a per-word romanization and meaning (takes a few seconds). Returns the passage id.')]
class CreatePassage extends Tool
{
    use InteractsWithOwnedRecords;

    public function handle(Request $request, PassageLibrary $library, PassageGenerator $generator): Response
    {
        $data = $request->validate([...PassageLibrary::writeRules(), 'gloss' => ['nullable', 'boolean']]);

        $passage = $library->write($this->user($request), $data);

        $glossError = null;
        if ($data['gloss'] ?? false) {
            try {
                $generator->gloss($passage);
            } catch (GenerationException $e) {
                $glossError = $e->getMessage();
            }
        }

        return Response::json([
            'passage_id' => $passage->id,
            'title' => $passage->title,
            'gloss_error' => $glossError,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'language' => $schema->string()->description('Language of the passage, e.g. "Levantine Arabic" (same free text as deck languages).')->required(),
            'body' => $schema->string()->description('The passage in the target script (max 8000 characters).')->required(),
            'title' => $schema->string()->description('Optional title; defaults to the first few words.'),
            'romanized' => $schema->string()->description('Optional romanization of the whole passage.'),
            'translation' => $schema->string()->description('Optional translation of the whole passage.'),
            'deck_id' => $schema->integer()->description('Optional deck in the same language; its words are matched first and it is the default home for new words.'),
            'gloss' => $schema->boolean()->description('Ask the AI to romanize and translate every word.'),
        ];
    }
}
