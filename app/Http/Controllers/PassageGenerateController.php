<?php

namespace App\Http\Controllers;

use App\Exceptions\GenerationException;
use App\Services\Generation\PassageGenerator;
use App\Services\Reading\KnownWords;
use App\Services\Reading\PassageLibrary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PassageGenerateController extends Controller
{
    public function __invoke(Request $request, PassageGenerator $generator, KnownWords $knownWords): RedirectResponse
    {
        $data = $request->validate(PassageLibrary::generateRules());
        $deck = $knownWords->deckFor($request->user(), $data['deck_id'] ?? null, $data['language']);

        try {
            $passage = $generator->generate($request->user(), $data, $deck);
        } catch (GenerationException $e) {
            return back()->withErrors(['generation' => $e->getMessage()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Passage ready. Happy reading!']);

        return to_route('reading.show', $passage);
    }
}
