<?php

namespace App\Http\Controllers;

use App\Exceptions\GenerationException;
use App\Models\Card;
use App\Services\Generation\SectionGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CardSectionController extends Controller
{
    /**
     * Generate one section (or regenerate it, overwriting the old one).
     */
    public function store(Request $request, Card $card, SectionGenerator $generator): RedirectResponse
    {
        abort_unless($card->deck->user_id === $request->user()->id, 404);

        $validated = $request->validate(['type' => ['required', 'string', 'max:64']]);

        try {
            $generator->generate($card, $validated['type']);
        } catch (GenerationException $e) {
            return back()->withErrors(['generation' => $e->getMessage()]);
        }

        return back();
    }
}
