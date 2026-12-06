<?php

namespace App\Http\Controllers;

use App\Models\Card;
use App\Services\Generation\ClaudeJsonClient;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CardShowController extends Controller
{
    public function __invoke(Request $request, Card $card, ClaudeJsonClient $claude): Response
    {
        abort_unless($card->deck->user_id === $request->user()->id, 404);

        return Inertia::render('cards/show', [
            'card' => $card,
            'deck' => $card->deck,
            'guide' => $card->guide,
            'aiEnabled' => $claude->isConfigured(),
        ]);
    }
}
