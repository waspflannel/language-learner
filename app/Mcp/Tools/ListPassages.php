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
#[Description('List the user\'s reading passages, newest first: id, title, language, source (manual or generated), level, read_at (null = unread), word count, and how many distinct words are not yet cards in a deck of that language.')]
class ListPassages extends Tool
{
    use InteractsWithOwnedRecords;

    public function handle(Request $request, PassageLibrary $library): Response
    {
        return Response::json($library->summaries($this->user($request)));
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
