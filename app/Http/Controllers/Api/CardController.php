<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CardRequest;
use App\Http\Resources\CardResource;
use App\Models\Card;
use App\Models\Deck;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class CardController extends Controller
{
    /**
     * Every card in the deck, newest first.
     */
    public function index(Request $request, Deck $deck): AnonymousResourceCollection
    {
        abort_unless($deck->user_id === $request->user()->id, 404);

        // ponytail: no pagination; one learner's deck is a few thousand rows at most. Paginate if decks get huge.
        return CardResource::collection($deck->cards()->latest()->get());
    }

    public function store(CardRequest $request, Deck $deck): CardResource
    {
        abort_unless($deck->user_id === $request->user()->id, 404);

        return new CardResource($deck->cards()->create($request->validated()));
    }

    public function show(Request $request, Card $card): CardResource
    {
        abort_unless($card->deck->user_id === $request->user()->id, 404);

        return new CardResource($card->load(['sections' => fn ($query) => $query->oldest()]));
    }

    public function update(CardRequest $request, Card $card): CardResource
    {
        abort_unless($card->deck->user_id === $request->user()->id, 404);
        $card->update($request->validated());

        return new CardResource($card);
    }

    public function destroy(Request $request, Card $card): Response
    {
        abort_unless($card->deck->user_id === $request->user()->id, 404);
        $card->delete();

        return response()->noContent();
    }
}
