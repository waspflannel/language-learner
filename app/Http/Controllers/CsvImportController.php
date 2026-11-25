<?php

namespace App\Http\Controllers;

use App\Models\Deck;
use App\Services\CsvImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CsvImportController extends Controller
{
    public function create(Request $request, Deck $deck, CsvImporter $importer): Response
    {
        $this->ensureOwnsDeck($request, $deck);

        $csvText = $request->session()->get($this->previewKey($deck));

        if (! is_string($csvText)) {
            return Inertia::render('decks/import', ['deck' => $deck]);
        }

        // Keep the previewed CSV through a refresh or back navigation.
        $request->session()->keep($this->previewKey($deck));

        $rows = $importer->preview($deck, $csvText);
        $counts = ['ok' => 0, 'duplicate' => 0, 'error' => 0];

        foreach ($rows as $row) {
            $counts[$row['status']]++;
        }

        return Inertia::render('decks/import', [
            'deck' => $deck,
            'csv' => $csvText,
            'rows' => $rows,
            'counts' => $counts,
        ]);
    }

    /**
     * Post/Redirect/Get: stash the CSV and let create() render the preview, so refresh never re-POSTs.
     */
    public function preview(Request $request, Deck $deck, CsvImporter $importer): RedirectResponse
    {
        $this->ensureOwnsDeck($request, $deck);

        $validated = $request->validate([
            'file' => ['nullable', 'file', 'mimes:csv,txt', 'max:2048'],
            'csv' => ['nullable', 'string', 'required_without:file'],
        ]);

        $csvText = isset($validated['file'])
            ? (string) file_get_contents($validated['file']->getRealPath())
            : $validated['csv'];

        $request->session()->flash($this->previewKey($deck), $importer->toUtf8($csvText));

        return to_route('import.create', $deck);
    }

    public function store(Request $request, Deck $deck, CsvImporter $importer): RedirectResponse
    {
        $this->ensureOwnsDeck($request, $deck);

        $validated = $request->validate(['csv' => ['required', 'string']]);

        $result = $importer->import($deck, $validated['csv']);
        $request->session()->forget($this->previewKey($deck));

        Inertia::flash('toast', ['type' => 'success', 'message' => "Imported {$result['created']} cards into {$deck->name}."]);

        return to_route('decks.show', $deck);
    }

    private function previewKey(Deck $deck): string
    {
        return "csv_import_preview.{$deck->id}";
    }

    private function ensureOwnsDeck(Request $request, Deck $deck): void
    {
        abort_if($deck->user_id !== $request->user()->id, 404);
    }
}
