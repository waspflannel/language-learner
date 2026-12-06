<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\AddPassageWordRequest;
use App\Http\Requests\Api\GeneratePassageRequest;
use App\Http\Requests\Api\WritePassageRequest;
use App\Http\Resources\CardResource;
use App\Models\Deck;
use App\Models\Passage;
use App\Services\Generation\PassageGenerator;
use App\Services\Reading\KnownWords;
use App\Services\Reading\PassageLibrary;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PassageController extends Controller
{
    public function __construct(private PassageLibrary $library, private KnownWords $knownWords) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->library->summaries($request->user())]);
    }

    /**
     * File a passage the user wrote. Gloss it with POST /passages/{passage}/gloss.
     */
    public function store(WritePassageRequest $request): JsonResponse
    {
        $passage = $this->library->write($request->user(), $request->validated());

        return $this->details($passage, 201);
    }

    public function generate(GeneratePassageRequest $request, PassageGenerator $generator): JsonResponse
    {
        $data = $request->validated();
        $deck = $this->knownWords->deckFor($request->user(), $data['deck_id'] ?? null, $data['language']);

        return $this->details($generator->generate($request->user(), $data, $deck), 201);
    }

    public function show(Request $request, Passage $passage): JsonResponse
    {
        abort_unless($passage->user_id === $request->user()->id, 404);

        return $this->details($passage);
    }

    public function destroy(Request $request, Passage $passage): Response
    {
        abort_unless($passage->user_id === $request->user()->id, 404);
        $passage->delete();

        return response()->noContent();
    }

    public function read(Request $request, Passage $passage): JsonResponse
    {
        abort_unless($passage->user_id === $request->user()->id, 404);
        $this->library->markRead($passage);

        return $this->details($passage);
    }

    /**
     * Give every word a meaning with Claude.
     */
    public function gloss(Request $request, Passage $passage, PassageGenerator $generator): JsonResponse
    {
        abort_unless($passage->user_id === $request->user()->id, 404);

        return $this->details($generator->gloss($passage));
    }

    /**
     * Add a tapped word to a deck; an existing card with that word is returned instead.
     */
    public function addWord(AddPassageWordRequest $request, Passage $passage): JsonResponse
    {
        abort_unless($passage->user_id === $request->user()->id, 404);
        $result = $this->library->addWord($passage, $request->validated());

        return response()->json(['data' => [
            'card' => new CardResource($result['card']),
            'created' => $result['created'],
        ]], $result['created'] ? 201 : 200);
    }

    /**
     * The reader payload plus the decks a word can be added to.
     */
    private function details(Passage $passage, int $status = 200): JsonResponse
    {
        return response()->json(['data' => [
            ...$this->library->details($passage),
            'decks' => $this->knownWords->decksFor($passage->user, $passage->language)
                ->map(fn (Deck $deck) => $deck->only('id', 'name'))
                ->values()
                ->all(),
        ]], $status);
    }
}
