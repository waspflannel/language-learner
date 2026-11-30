<?php

namespace App\Mcp\Tools;

use App\Models\Card;
use App\Models\Deck;
use App\Models\Passage;
use App\Models\User;
use Laravel\Mcp\Request;

/**
 * Every lookup is scoped to the authenticated user so a token can never reach another account's data.
 */
trait InteractsWithOwnedRecords
{
    protected function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }

    protected function findDeck(Request $request, mixed $id): ?Deck
    {
        return $this->user($request)->decks()->whereKey($id)->first();
    }

    protected function findCard(Request $request, mixed $id): ?Card
    {
        $userId = $this->user($request)->id;

        return Card::whereHas('deck', fn ($q) => $q->where('user_id', $userId))->whereKey($id)->first();
    }

    protected function findPassage(Request $request, mixed $id): ?Passage
    {
        return $this->user($request)->passages()->whereKey($id)->first();
    }

    /**
     * @return array<string, mixed>
     */
    protected function cardData(Card $card): array
    {
        return [
            'id' => $card->id,
            'deck_id' => $card->deck_id,
            'word' => $card->word,
            'romanized' => $card->romanized,
            'translation' => $card->translation,
            'part_of_speech' => $card->part_of_speech,
            'state' => strtolower($card->state->name),
            'due_at' => $card->due_at?->toIso8601String(),
            'reps' => $card->reps,
            'lapses' => $card->lapses,
        ];
    }
}
