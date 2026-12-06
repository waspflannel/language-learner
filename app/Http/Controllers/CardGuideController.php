<?php

namespace App\Http\Controllers;

use App\Exceptions\GenerationException;
use App\Models\Card;
use App\Services\Generation\GuideGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CardGuideController extends Controller
{
    /**
     * Generate the card's Learn more guide (or regenerate it, overwriting the old one).
     */
    public function store(Request $request, Card $card, GuideGenerator $generator): RedirectResponse
    {
        abort_unless($card->deck->user_id === $request->user()->id, 404);

        try {
            $generator->generate($card);
        } catch (GenerationException $e) {
            return back()->withErrors(['generation' => $e->getMessage()]);
        }

        return back();
    }
}
