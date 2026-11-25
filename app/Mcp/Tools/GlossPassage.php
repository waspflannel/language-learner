<?php

namespace App\Mcp\Tools;

use App\Exceptions\GenerationException;
use App\Services\Generation\PassageGenerator;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;

#[IsOpenWorld]
#[Description('Have the AI romanize and translate every word of an existing passage (one call, a few seconds). The passage text never changes; a romanization or translation already saved is kept.')]
class GlossPassage extends Tool
{
    use InteractsWithOwnedRecords;

    public function handle(Request $request, PassageGenerator $generator): Response
    {
        $data = $request->validate(['passage_id' => ['required', 'integer']]);

        $passage = $this->findPassage($request, $data['passage_id']);
        if (! $passage) {
            return Response::error("Passage {$data['passage_id']} not found.");
        }

        try {
            $generator->gloss($passage);
        } catch (GenerationException $e) {
            return Response::error($e->getMessage());
        }

        return Response::json(['passage_id' => $passage->id, 'glossed' => true]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'passage_id' => $schema->integer()->description('Passage ID.')->required(),
        ];
    }
}
