<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DeckRequest;
use App\Http\Resources\DeckResource;
use App\Models\Deck;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class DeckController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return DeckResource::collection($request->user()->decks()->withCount('cards')->orderBy('name')->get());
    }

    public function store(DeckRequest $request): DeckResource
    {
        return new DeckResource($request->user()->decks()->create($request->validated()));
    }

    public function show(Request $request, Deck $deck): DeckResource
    {
        abort_unless($deck->user_id === $request->user()->id, 404);

        return new DeckResource($deck);
    }

    public function update(DeckRequest $request, Deck $deck): DeckResource
    {
        abort_unless($deck->user_id === $request->user()->id, 404);
        $deck->update($request->validated());

        return new DeckResource($deck);
    }

    public function destroy(Request $request, Deck $deck): Response
    {
        abort_unless($deck->user_id === $request->user()->id, 404);
        $deck->delete();

        return response()->noContent();
    }
}
