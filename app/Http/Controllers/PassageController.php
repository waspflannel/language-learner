<?php

namespace App\Http\Controllers;

use App\Exceptions\GenerationException;
use App\Models\Deck;
use App\Models\Passage;
use App\Services\Generation\ClaudeJsonClient;
use App\Services\Generation\PassageGenerator;
use App\Services\Reading\KnownWords;
use App\Services\Reading\PassageLibrary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PassageController extends Controller
{
    public function index(Request $request, PassageLibrary $library): Response
    {
        return Inertia::render('reading/index', [
            'passages' => $library->summaries($request->user()),
        ]);
    }

    public function create(Request $request, ClaudeJsonClient $claude): Response
    {
        $decks = $request->user()->decks()->orderBy('name')->get(['id', 'name', 'language']);

        return Inertia::render('reading/form', [
            'mode' => $request->query('mode') === 'generate' ? 'generate' : 'write',
            'decks' => $decks,
            'defaultLanguage' => $decks->first()->language ?? 'Levantine Arabic',
            'levels' => Passage::LEVELS,
            'aiEnabled' => $claude->isConfigured(),
        ]);
    }

    /**
     * File a written passage, then gloss it with AI when asked. A failed gloss
     * still keeps the passage; the reader shows the error and a retry button.
     */
    public function store(Request $request, PassageLibrary $library, PassageGenerator $generator): RedirectResponse
    {
        $data = $request->validate([...PassageLibrary::writeRules(), 'gloss' => ['boolean']]);

        $passage = $library->write($request->user(), $data);

        if (! $request->boolean('gloss')) {
            Inertia::flash('toast', ['type' => 'success', 'message' => 'Passage saved.']);

            return to_route('reading.show', $passage);
        }

        try {
            $generator->gloss($passage);
        } catch (GenerationException $e) {
            return to_route('reading.show', $passage)->withErrors(['generation' => $e->getMessage()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Passage saved and glossed.']);

        return to_route('reading.show', $passage);
    }

    public function show(Request $request, Passage $passage, PassageLibrary $library, KnownWords $knownWords, ClaudeJsonClient $claude): Response
    {
        abort_unless($passage->user_id === $request->user()->id, 404);

        return Inertia::render('reading/show', [
            'passage' => $library->details($passage),
            'decks' => $knownWords->decksFor($request->user(), $passage->language)
                ->map(fn (Deck $deck) => $deck->only('id', 'name'))
                ->all(),
            'aiEnabled' => $claude->isConfigured(),
        ]);
    }

    public function destroy(Request $request, Passage $passage): RedirectResponse
    {
        abort_unless($passage->user_id === $request->user()->id, 404);

        $passage->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Passage deleted.']);

        return to_route('reading.index');
    }
}
