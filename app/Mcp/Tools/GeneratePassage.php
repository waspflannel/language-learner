<?php

namespace App\Mcp\Tools;

use App\Exceptions\GenerationException;
use App\Models\Passage;
use App\Services\Generation\PassageGenerator;
use App\Services\Reading\KnownWords;
use App\Services\Reading\PassageLibrary;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;

#[IsOpenWorld]
#[Description('Generate a short graded reading passage (60-120 words) with the AI, built mostly on words the user already has as cards in that language, with 5-8 new words flagged. It comes back glossed word by word. Takes several seconds. Returns the same shape as get-passage.')]
class GeneratePassage extends Tool
{
    use InteractsWithOwnedRecords;

    public function handle(Request $request, PassageGenerator $generator, KnownWords $knownWords, PassageLibrary $library): Response
    {
        $data = $request->validate(PassageLibrary::generateRules());
        $user = $this->user($request);
        $deck = $knownWords->deckFor($user, $data['deck_id'] ?? null, $data['language']);

        try {
            $passage = $generator->generate($user, $data, $deck);
        } catch (GenerationException $e) {
            return Response::error($e->getMessage());
        }

        return Response::json($library->details($passage));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'language' => $schema->string()->description('Language, e.g. "Levantine Arabic".')->required(),
            'topic' => $schema->string()->description('What the passage is about, e.g. "ordering coffee".')->required(),
            'level' => $schema->string()->enum(Passage::LEVELS)->description('beginner or intermediate.')->required(),
            'deck_id' => $schema->integer()->description('Optional deck in the same language whose words to build on first.'),
            'title' => $schema->string()->description('Optional title; the AI writes one otherwise.'),
        ];
    }
}
