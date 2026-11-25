<?php

namespace App\Services\Reading;

use App\Enums\CardState;
use App\Models\Card;
use App\Models\Deck;
use App\Models\User;
use App\Services\Generation\LanguageRegistry;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * The user's cards seen from a passage: which decks share its language, which
 * of its words are already cards, and which words to build a new passage on.
 */
class KnownWords
{
    public function __construct(
        private LanguageRegistry $languages,
        private PassageTokenizer $tokenizer,
    ) {}

    /**
     * Free-text languages match through the registry ("Shami" is Levantine Arabic),
     * otherwise only when they read the same.
     */
    public function sameLanguage(string $first, string $second): bool
    {
        $firstKey = $this->languages->keyFor($first);
        if ($firstKey !== null) {
            return $firstKey === $this->languages->keyFor($second);
        }

        return mb_strtolower(trim($first)) === mb_strtolower(trim($second));
    }

    /**
     * @return Collection<int, Deck>
     */
    public function decksFor(User $user, string $language): Collection
    {
        return $user->decks()->orderBy('name')->get()
            ->filter(fn (Deck $deck) => $this->sameLanguage($deck->language, $language))
            ->values();
    }

    /**
     * The user's deck for a passage, checked for ownership and language.
     *
     * @throws ValidationException when the deck is not theirs or is another language
     */
    public function deckFor(User $user, mixed $deckId, string $language): ?Deck
    {
        if (blank($deckId)) {
            return null;
        }

        $deck = $user->decks()->whereKey($deckId)->first();
        if ($deck === null) {
            throw ValidationException::withMessages(['deck_id' => 'That deck was not found.']);
        }
        if (! $this->sameLanguage($deck->language, $language)) {
            throw ValidationException::withMessages(['deck_id' => "That deck is {$deck->language}, not {$language}."]);
        }

        return $deck;
    }

    /**
     * Cards in the language keyed by normalized word. When two decks hold the
     * same word, the preferred deck's card wins.
     *
     * @return array<string, Card>
     */
    public function cardsByWord(User $user, string $language, ?int $preferredDeckId = null): array
    {
        $cards = $this->cardsIn($user, $language)
            ->sortBy(fn (Card $card) => $card->deck_id === $preferredDeckId ? 0 : 1);

        $byWord = [];
        foreach ($cards as $card) {
            $byWord[$this->tokenizer->normalize($card->word)] ??= $card;
        }

        return $byWord;
    }

    /**
     * Words to build a generated passage on: cards already studied first, then
     * new ones, from the chosen deck first and then the rest of the language.
     *
     * @return Collection<int, Card>
     */
    public function sampleFor(User $user, string $language, ?Deck $deck, int $limit): Collection
    {
        return $this->cardsIn($user, $language)
            ->sortBy(fn (Card $card) => [
                $card->deck_id === $deck?->id ? 0 : 1,
                $card->state === CardState::New ? 1 : 0,
                -($card->last_reviewed_at?->getTimestamp() ?? 0),
            ])
            ->take($limit)
            ->values();
    }

    /**
     * @return Collection<int, Card>
     */
    private function cardsIn(User $user, string $language): Collection
    {
        $deckIds = $this->decksFor($user, $language)->pluck('id')->all();

        return $deckIds === [] ? collect() : Card::whereIn('deck_id', $deckIds)->get();
    }
}
