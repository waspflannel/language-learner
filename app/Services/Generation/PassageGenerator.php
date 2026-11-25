<?php

namespace App\Services\Generation;

use App\Exceptions\GenerationException;
use App\Models\Card;
use App\Models\Deck;
use App\Models\Passage;
use App\Models\User;
use App\Services\Reading\KnownWords;
use App\Services\Reading\PassageTokenizer;
use Illuminate\Support\Collection;

/**
 * Reading passages from Claude: write a new one built on the user's words, or
 * gloss (romanize and translate, word by word) one the user pasted.
 *
 * Claude glosses each distinct word once; the local tokenizer decides where
 * the words are, so a gloss can never shift the text the user reads.
 */
class PassageGenerator
{
    /** Enough of a deck to steer the passage without flooding the prompt. */
    private const KNOWN_WORD_LIMIT = 80;

    public function __construct(
        private ClaudeJsonClient $claude,
        private LanguageRegistry $languages,
        private KnownWords $knownWords,
        private PassageTokenizer $tokenizer,
    ) {}

    /**
     * Write and store a new, already glossed passage.
     *
     * @param  array<string, mixed>  $input  validated with PassageLibrary::generateRules()
     *
     * @throws GenerationException with a user-friendly message
     */
    public function generate(User $user, array $input, ?Deck $deck): Passage
    {
        $language = $this->languages->readingPromptFor($input['language']);
        $known = $this->knownWords->sampleFor($user, $input['language'], $deck, self::KNOWN_WORD_LIMIT);

        $result = $this->claude->complete(
            "You write short graded reading passages for a learner of {$language['language']}. {$language['guidance']} {$language['reading']}"
                .' Translations and titles are in English. Output only JSON matching the schema.',
            $this->generatePrompt($input['topic'], $input['level'], $known),
            $this->schema(withPassage: true),
        );

        $data = $result['data'];
        $body = is_string($data['body'] ?? null) ? trim($data['body']) : '';
        if ($body === '' || ! is_string($data['title'] ?? null) || ! is_string($data['romanized'] ?? null) || ! is_string($data['translation'] ?? null)) {
            throw new GenerationException('The AI returned something unexpected. Try again.');
        }

        return $user->passages()->create([
            'deck_id' => $deck?->id,
            'language' => $input['language'],
            'title' => mb_substr(filled($input['title'] ?? null) ? trim($input['title']) : trim($data['title']), 0, 255),
            'source' => Passage::SOURCE_GENERATED,
            'topic' => $input['topic'],
            'level' => $input['level'],
            'body' => $body,
            'romanized' => trim($data['romanized']) ?: null,
            'translation' => trim($data['translation']) ?: null,
            'tokens' => $this->tokenizer->applyGlosses($this->tokenizer->tokenize($body), $this->wordsFrom($data)),
            'model' => $result['model'],
        ]);
    }

    /**
     * Romanize and translate a pasted passage. The body never changes; a
     * romanization or translation the user typed is kept.
     *
     * @throws GenerationException with a user-friendly message
     */
    public function gloss(Passage $passage): Passage
    {
        $language = $this->languages->readingPromptFor($passage->language);
        $words = $this->tokenizer->distinctWords($passage->tokens);
        if ($words === []) {
            throw new GenerationException('This passage has no words to gloss.');
        }

        $result = $this->claude->complete(
            "You gloss reading passages for a learner of {$language['language']}. {$language['guidance']}"
                .' Translations are in English. Output only JSON matching the schema.',
            "Passage:\n{$passage->body}\n\n"
                ."Gloss every one of these words as it is used in the passage, keeping each \"text\" exactly as listed and in the same order:\n"
                .implode("\n", $words)
                ."\n\nAlso give the whole passage romanized (same sentence breaks; empty string for Latin-script languages) and a natural English translation.",
            $this->schema(withPassage: false),
            effort: 'low',
        );

        $data = $result['data'];
        if (! is_string($data['romanized'] ?? null) || ! is_string($data['translation'] ?? null)) {
            throw new GenerationException('The AI returned something unexpected. Try again.');
        }

        $passage->update([
            'romanized' => $passage->romanized ?? (trim($data['romanized']) ?: null),
            'translation' => $passage->translation ?? (trim($data['translation']) ?: null),
            'tokens' => $this->tokenizer->applyGlosses($passage->tokens, $this->wordsFrom($data)),
            'model' => $result['model'],
        ]);

        return $passage;
    }

    /**
     * @param  Collection<int, Card>  $known
     */
    private function generatePrompt(string $topic, string $level, Collection $known): string
    {
        $levelGuide = $level === 'beginner'
            ? 'Beginner: short simple sentences, mostly present tense, very common everyday words.'
            : 'Intermediate: varied sentences with past and future, connectors (because, but, then), some idioms.';

        $knownList = $known->isEmpty()
            ? 'The learner has no saved words yet, so use the most common everyday words.'
            : "Words the learner already knows (use mostly these, in any form):\n"
                .$known->map(fn (Card $card) => collect([$card->word, $card->romanized ? "({$card->romanized})" : null, "— {$card->translation}"])->filter()->implode(' '))->implode("\n");

        return "Topic: {$topic}\n{$levelGuide}\n\n{$knownList}\n\n"
            .'Write one passage of about 60-120 words in 4-8 sentences. Introduce 5 to 8 useful new words that are not in the known list and set is_new true for exactly those; every other word has is_new false.'
            .' The title is a short English title. "romanized" is the whole passage romanized with the same sentence breaks; "translation" is a natural English translation.'
            .' In "words", list every distinct word of the body once, in order of first appearance, with "text" spelled exactly as in the body (no punctuation), its romanization, and its English meaning in this context.';
    }

    /**
     * @return array<string, mixed>
     */
    private function schema(bool $withPassage): array
    {
        $string = ['type' => 'string'];
        $word = ['text' => $string, 'romanized' => $string, 'translation' => $string];
        if ($withPassage) {
            $word['is_new'] = ['type' => 'boolean'];
        }

        $properties = $withPassage ? ['title' => $string, 'body' => $string] : [];

        return ClaudeJsonClient::object([
            ...$properties,
            'romanized' => $string,
            'translation' => $string,
            'words' => ['type' => 'array', 'items' => ClaudeJsonClient::object($word)],
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<array{text: string, romanized: string, translation: string, is_new?: bool}>
     */
    private function wordsFrom(array $data): array
    {
        $words = $data['words'] ?? null;
        if (! is_array($words) || ! array_is_list($words)) {
            throw new GenerationException('The AI returned something unexpected. Try again.');
        }

        foreach ($words as $word) {
            if (! is_array($word) || ! is_string($word['text'] ?? null) || ! is_string($word['romanized'] ?? null) || ! is_string($word['translation'] ?? null)) {
                throw new GenerationException('The AI returned something unexpected. Try again.');
            }
        }

        return $words;
    }
}
