<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeckRequest;
use App\Models\Deck;
use App\Services\Review\StudyQueue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DeckController extends Controller
{
    public function index(Request $request, StudyQueue $queue): Response
    {
        $decks = $request->user()->decks()
            ->withCount('cards')
            ->orderBy('name')
            ->get()
            ->map(fn (Deck $deck) => [
                ...$deck->only('id', 'name', 'language', 'description', 'new_cards_per_day'),
                'cards_count' => $deck->cards_count,
                'due_today' => array_sum($queue->counts($deck)),
            ]);

        return Inertia::render('decks/index', ['decks' => $decks]);
    }

    public function create(): Response
    {
        return Inertia::render('decks/form', ['deck' => null]);
    }

    public function store(DeckRequest $request): RedirectResponse
    {
        $deck = $request->user()->decks()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Deck created.']);

        return to_route('decks.show', $deck);
    }

    public function show(Request $request, Deck $deck): Response
    {
        $this->ensureOwnedBy($request, $deck);

        $search = trim((string) $request->query('q', ''));

        $cards = $deck->cards()
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('word', 'like', "%{$search}%")
                ->orWhere('romanized', 'like', "%{$search}%")
                ->orWhere('translation', 'like', "%{$search}%")))
            ->latest()
            ->paginate(50)
            ->withQueryString();

        return Inertia::render('decks/show', [
            'deck' => $deck,
            'cards' => $cards,
            'search' => $search,
        ]);
    }

    public function edit(Request $request, Deck $deck): Response
    {
        $this->ensureOwnedBy($request, $deck);

        return Inertia::render('decks/form', ['deck' => $deck]);
    }

    public function update(DeckRequest $request, Deck $deck): RedirectResponse
    {
        $this->ensureOwnedBy($request, $deck);

        $deck->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Deck saved.']);

        return to_route('decks.show', $deck);
    }

    public function destroy(Request $request, Deck $deck): RedirectResponse
    {
        $this->ensureOwnedBy($request, $deck);

        $deck->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Deck deleted.']);

        return to_route('decks.index');
    }

    private function ensureOwnedBy(Request $request, Deck $deck): void
    {
        abort_unless($deck->user_id === $request->user()->id, 404);
    }
}
