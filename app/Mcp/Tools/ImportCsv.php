<?php

namespace App\Mcp\Tools;

use App\Services\CsvImporter;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Bulk-import cards from CSV text with columns: word, romanized, translation, part_of_speech (header row optional; romanized and part_of_speech may be empty). Duplicate words are skipped; invalid rows are reported with line numbers.')]
class ImportCsv extends Tool
{
    use InteractsWithOwnedRecords;

    public function handle(Request $request, CsvImporter $importer): Response
    {
        $data = $request->validate([
            'deck_id' => ['required', 'integer'],
            'csv' => ['required', 'string', 'max:1000000'],
        ]);

        $deck = $this->findDeck($request, $data['deck_id']);

        if (! $deck) {
            return Response::error("Deck {$data['deck_id']} not found.");
        }

        $errorRows = collect($importer->preview($deck, $data['csv']))
            ->where('status', 'error')
            ->map(fn (array $row) => ['line' => $row['line'], 'word' => $row['word'], 'error' => $row['error']])
            ->values()
            ->all();

        return Response::json($importer->import($deck, $data['csv']) + ['error_rows' => $errorRows]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'deck_id' => $schema->integer()->description('Deck ID.')->required(),
            'csv' => $schema->string()->description('CSV text: word,romanized,translation,part_of_speech per line.')->required(),
        ];
    }
}
