<?php

namespace App\Http\Controllers;

use App\Http\Requests\CardRequest;
use App\Models\Card;
use App\Models\Deck;
use App\Services\Generation\LanguageRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CardController extends Controller
{
    public function create(Request $request, Deck $deck, LanguageRegistry $languages): Response
    {
        $this->ensureDeckOwnedBy($request, $deck);

        return Inertia::render('cards/form', [
            'deck' => $deck,
            'card' => null,
            'langTag' => $languages->langTagFor($deck->language),
        ]);
    }

    public function store(CardRequest $request, Deck $deck): RedirectResponse
    {
        $this->ensureDeckOwnedBy($request, $deck);

        $deck->cards()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Card added.']);

        return $request->boolean('add_another')
            ? to_route('cards.create', $deck)
            : to_route('decks.show', $deck);
    }

    public function edit(Request $request, Card $card, LanguageRegistry $languages): Response
    {
        $this->ensureDeckOwnedBy($request, $card->deck);

        return Inertia::render('cards/form', [
            'deck' => $card->deck,
            'card' => $card,
            'langTag' => $languages->langTagFor($card->deck->language),
        ]);
    }

    public function update(CardRequest $request, Card $card): RedirectResponse
    {
        $this->ensureDeckOwnedBy($request, $card->deck);

        $card->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Card saved.']);

        return to_route('decks.show', $card->deck);
    }

    public function destroy(Request $request, Card $card): RedirectResponse
    {
        $this->ensureDeckOwnedBy($request, $card->deck);

        $card->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Card deleted.']);

        return back();
    }

    private function ensureDeckOwnedBy(Request $request, Deck $deck): void
    {
        abort_unless($deck->user_id === $request->user()->id, 404);
    }
}
