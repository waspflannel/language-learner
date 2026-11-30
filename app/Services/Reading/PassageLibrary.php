<?php

namespace App\Services\Reading;

use App\Enums\PartOfSpeech;
use App\Models\Card;
use App\Models\Passage;
use App\Models\User;
use App\Services\Generation\LanguageRegistry;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The reading rules shared by the web reader and the MCP tools: filing a
 * written passage, turning a tapped word into a card, marking a passage read,
 * and the passage payload both of them show.
 */
class PassageLibrary
{
    /** Bounds the reader page and the gloss prompt. */
    public const MAX_BODY_LENGTH = 8000;

    public function __construct(
        private KnownWords $knownWords,
        private PassageTokenizer $tokenizer,
        private LanguageRegistry $languages,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function writeRules(): array
    {
        return [
            'language' => ['required', 'string', 'max:255'],
            'deck_id' => ['nullable', 'integer'],
            'title' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:'.self::MAX_BODY_LENGTH],
            'romanized' => ['nullable', 'string', 'max:'.self::MAX_BODY_LENGTH],
            'translation' => ['nullable', 'string', 'max:'.self::MAX_BODY_LENGTH],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function generateRules(): array
    {
        return [
            'language' => ['required', 'string', 'max:255'],
            'deck_id' => ['nullable', 'integer'],
            'title' => ['nullable', 'string', 'max:255'],
            'topic' => ['required', 'string', 'max:255'],
            'level' => ['required', Rule::in(Passage::LEVELS)],
        ];
    }

    /**
     * Same fields as a card, plus the deck it goes into.
     *
     * @return array<string, mixed>
     */
    public static function wordRules(): array
    {
        return [
            'deck_id' => ['required', 'integer'],
            'word' => ['required', 'string', 'max:255'],
            'romanized' => ['nullable', 'string', 'max:255'],
            'translation' => ['required', 'string', 'max:255'],
            'part_of_speech' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * File a passage the user wrote or pasted. Untitled passages are named after their first words.
     *
     * @param  array<string, mixed>  $data  validated with writeRules()
     */
    public function write(User $user, array $data): Passage
    {
        $deck = $this->knownWords->deckFor($user, $data['deck_id'] ?? null, $data['language']);
        $body = trim($data['body']);

        return $user->passages()->create([
            'deck_id' => $deck?->id,
            'language' => trim($data['language']),
            'title' => filled($data['title'] ?? null) ? trim($data['title']) : Str::limit(Str::words(Str::squish($body), 5, ''), 60),
            'source' => Passage::SOURCE_MANUAL,
            'body' => $body,
            'romanized' => filled($data['romanized'] ?? null) ? trim($data['romanized']) : null,
            'translation' => filled($data['translation'] ?? null) ? trim($data['translation']) : null,
            'tokens' => $this->tokenizer->tokenize($body),
        ]);
    }

    /**
     * Add a word from the passage to one of the user's decks in the same language.
     * An exact duplicate in that deck is not added again.
     *
     * @param  array<string, mixed>  $data  validated with wordRules()
     * @return array{card: Card, created: bool}
     */
    public function addWord(Passage $passage, array $data): array
    {
        $deck = $this->knownWords->deckFor($passage->user, $data['deck_id'], $passage->language)
            ?? throw ValidationException::withMessages(['deck_id' => 'Pick a deck for this word.']);
        $word = trim($data['word']);

        $existing = $deck->cards()->where('word', $word)->first();
        if ($existing !== null) {
            return ['card' => $existing, 'created' => false];
        }

        $card = $deck->cards()->create([
            'word' => $word,
            'romanized' => filled($data['romanized'] ?? null) ? trim($data['romanized']) : null,
            'translation' => trim($data['translation']),
            'part_of_speech' => PartOfSpeech::normalize($data['part_of_speech'] ?? null),
        ]);

        return ['card' => $card, 'created' => true];
    }

    public function markRead(Passage $passage): void
    {
        if ($passage->read_at === null) {
            $passage->forceFill(['read_at' => now()])->save();
        }
    }

    /**
     * One row per passage for the reading list, newest first.
     *
     * @return list<array<string, mixed>>
     */
    public function summaries(User $user): array
    {
        $cardsByLanguage = [];

        $passages = $user->passages()->latest()->get()
            ->map(function (Passage $passage) use ($user, &$cardsByLanguage) {
                $cardsByLanguage[$passage->language] ??= $this->knownWords->cardsByWord($user, $passage->language);

                return $this->summaryOf($passage, $this->tokensWithCards($passage, $cardsByLanguage[$passage->language]));
            })
            ->all();

        return array_values($passages);
    }

    /**
     * Everything the reader needs, with each word linked to the card it matches.
     *
     * @return array<string, mixed>
     */
    public function details(Passage $passage): array
    {
        $tokens = $this->tokensWithCards($passage, $this->knownWords->cardsByWord($passage->user, $passage->language, $passage->deck_id));

        return [
            ...$this->summaryOf($passage, $tokens),
            'topic' => $passage->topic,
            'body' => $passage->body,
            'romanized' => $passage->romanized,
            'translation' => $passage->translation,
            'model' => $passage->model,
            'lang' => $this->languages->langTagFor($passage->language),
            'needs_gloss' => collect($tokens)->contains(fn (array $token) => $token['kind'] === 'word' && $token['translation'] === '' && $token['card'] === null),
            'tokens' => $tokens,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $tokens
     * @return array<string, mixed>
     */
    private function summaryOf(Passage $passage, array $tokens): array
    {
        $unknownWords = collect($tokens)
            ->filter(fn (array $token) => $token['kind'] === 'word' && $token['card'] === null)
            ->map(fn (array $token) => $this->tokenizer->normalize($token['text']))
            ->unique();

        return [
            'id' => $passage->id,
            'title' => $passage->title,
            'language' => $passage->language,
            'deck_id' => $passage->deck_id,
            'source' => $passage->source,
            'level' => $passage->level,
            'excerpt' => Str::limit(str_replace("\n", ' ', $passage->body), 120),
            'word_count' => collect($tokens)->where('kind', 'word')->count(),
            'unknown_word_count' => $unknownWords->count(),
            'read_at' => $passage->read_at?->toIso8601String(),
            'created_at' => $passage->created_at?->toIso8601String(),
        ];
    }

    /**
     * @param  array<string, Card>  $cardsByWord
     * @return list<array<string, mixed>>
     */
    private function tokensWithCards(Passage $passage, array $cardsByWord): array
    {
        return array_map(function (array $token) use ($cardsByWord) {
            if ($token['kind'] !== 'word') {
                return $token;
            }

            $card = $cardsByWord[$this->tokenizer->normalize($token['text'])] ?? null;

            return [
                ...$token,
                'card' => $card === null ? null : $card->only('id', 'deck_id', 'word', 'romanized', 'translation'),
            ];
        }, $passage->tokens);
    }
}
