<?php

namespace App\Mcp\Tools;

use App\Services\Reading\PassageLibrary;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[Description('Mark a passage as read. Calling it again keeps the first read date.')]
class MarkPassageRead extends Tool
{
    use InteractsWithOwnedRecords;

    public function handle(Request $request, PassageLibrary $library): Response
    {
        $data = $request->validate(['passage_id' => ['required', 'integer']]);

        $passage = $this->findPassage($request, $data['passage_id']);
        if (! $passage) {
            return Response::error("Passage {$data['passage_id']} not found.");
        }

        $library->markRead($passage);

        return Response::json(['passage_id' => $passage->id, 'read_at' => $passage->read_at?->toIso8601String()]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'passage_id' => $schema->integer()->description('Passage ID.')->required(),
        ];
    }
}
