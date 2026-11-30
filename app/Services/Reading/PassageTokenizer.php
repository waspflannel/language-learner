<?php

namespace App\Services\Reading;

/**
 * Splits a passage into the tappable pieces the reader shows.
 *
 * A token is a word (letters, combining marks such as harakat, digits, and
 * inner apostrophes or hyphens), a run of punctuation, or a line break. Only
 * words carry a gloss. The split is script-agnostic, so it works the same for
 * Arabic, Spanish, or anything else separated by spaces.
 */
class PassageTokenizer
{
    private const PATTERN = '/(?<word>[\p{L}\p{M}\p{N}]+(?:[\'’\-][\p{L}\p{M}\p{N}]+)*)|(?<break>[^\S\n]*\n\s*)|(?<punct>[^\s\p{L}\p{M}\p{N}]+)/u';

    /**
     * @return list<array{kind: string, text: string, romanized?: string, translation?: string, is_new?: bool}>
     */
    public function tokenize(string $body): array
    {
        preg_match_all(self::PATTERN, trim($body), $matches, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);

        $tokens = [];
        foreach ($matches as $match) {
            if ($match['word'] !== null) {
                $tokens[] = ['kind' => 'word', 'text' => $match['word'], 'romanized' => '', 'translation' => '', 'is_new' => false];
            } elseif ($match['break'] !== null) {
                $tokens[] = ['kind' => 'break', 'text' => "\n"];
            } elseif ($match['punct'] !== null) {
                $tokens[] = ['kind' => 'punct', 'text' => $match['punct']];
            }
        }

        return $tokens;
    }

    /**
     * Lookup key for a word: lowercase, without vowel marks or tatweel, so
     * "كِتاب" in a passage finds the card "كتاب".
     *
     * ponytail: token-to-card matching is mark-stripped exact match, not a morphological analyser,
     * so clitics (ال, و, attached pronouns) miss. Upgrade if real passages miss too many known words.
     */
    public function normalize(string $word): string
    {
        return (string) preg_replace('/[\p{Mn}\x{0640}]/u', '', mb_strtolower(trim($word)));
    }

    /**
     * Distinct words of a token list, in first-seen order.
     *
     * @param  list<array{kind: string, text: string}>  $tokens
     * @return list<string>
     */
    public function distinctWords(array $tokens): array
    {
        $words = [];
        foreach ($tokens as $token) {
            if ($token['kind'] === 'word') {
                $words[$this->normalize($token['text'])] ??= $token['text'];
            }
        }

        return array_values($words);
    }

    /**
     * Copy glosses onto matching word tokens. Words the gloss misses keep what they had.
     *
     * @param  list<array{kind: string, text: string, romanized?: string, translation?: string, is_new?: bool}>  $tokens
     * @param  list<array{text: string, romanized: string, translation: string, is_new?: bool}>  $glosses
     * @return list<array{kind: string, text: string, romanized?: string, translation?: string, is_new?: bool}>
     */
    public function applyGlosses(array $tokens, array $glosses): array
    {
        $byWord = [];
        foreach ($glosses as $gloss) {
            $byWord[$this->normalize($gloss['text'])] ??= $gloss;
        }

        return array_map(function (array $token) use ($byWord) {
            $gloss = $token['kind'] === 'word' ? ($byWord[$this->normalize($token['text'])] ?? null) : null;
            if ($gloss === null) {
                return $token;
            }

            return [
                ...$token,
                'romanized' => trim($gloss['romanized']),
                'translation' => trim($gloss['translation']),
                'is_new' => (bool) ($gloss['is_new'] ?? false),
            ];
        }, $tokens);
    }
}
