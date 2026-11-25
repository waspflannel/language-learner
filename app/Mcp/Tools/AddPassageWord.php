<?php

namespace App\Mcp\Tools;

use App\Models\Passage;
use App\Services\Reading\PassageLibrary;
use App\Services\Reading\PassageTokenizer;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Add a word from a passage as a card. Pick the word by token_index (from get-passage) or by its text; word, romanized and translation default to the passage\'s gloss and can be overridden. The deck must be the user\'s and in the passage language. A word already in that deck is skipped and reported.')]
class AddPassageWord extends Tool
{
    use InteractsWithOwnedRecords;

    public function handle(Request $request, PassageLibrary $library, PassageTokenizer $tokenizer): Response
    {
        $data = $request->validate([
            'passage_id' => ['required', 'integer'],
            'deck_id' => ['required', 'integer'],
            'token_index' => ['nullable', 'integer', 'min:0', 'required_without:text'],
            'text' => ['nullable', 'string', 'max:255', 'required_without:token_index'],
            'word' => ['nullable', 'string', 'max:255'],
            'romanized' => ['nullable', 'string', 'max:255'],
            'translation' => ['nullable', 'string', 'max:255'],
            'part_of_speech' => ['nullable', 'string', 'max:255'],
        ]);

        $passage = $this->findPassage($request, $data['passage_id']);
        if (! $passage) {
            return Response::error("Passage {$data['passage_id']} not found.");
        }

        $token = $this->wordToken($passage, $tokenizer, $data['token_index'] ?? null, $data['text'] ?? null);
        if ($token === null) {
            return Response::error('That word is not in the passage. Use a token index or text from get-passage.');
        }

        $translation = filled($data['translation'] ?? null) ? $data['translation'] : ($token['translation'] ?? '');
        if (blank($translation)) {
            return Response::error("No meaning is known for {$token['text']} yet. Pass a translation (or gloss the passage first).");
        }

        $result = $library->addWord($passage, [
            'deck_id' => $data['deck_id'],
            'word' => filled($data['word'] ?? null) ? $data['word'] : $token['text'],
            'romanized' => filled($data['romanized'] ?? null) ? $data['romanized'] : ($token['romanized'] ?? null),
            'translation' => $translation,
            'part_of_speech' => $data['part_of_speech'] ?? null,
        ]);

        return Response::json([
            'created' => $result['created'],
            'duplicate_skipped' => ! $result['created'],
            'card' => $this->cardData($result['card']),
        ]);
    }

    /**
     * @return array{kind: string, text: string, romanized?: string, translation?: string, is_new?: bool}|null
     */
    private function wordToken(Passage $passage, PassageTokenizer $tokenizer, ?int $index, ?string $text): ?array
    {
        if ($index !== null) {
            $token = $passage->tokens[$index] ?? null;

            return $token !== null && $token['kind'] === 'word' ? $token : null;
        }

        $wanted = $tokenizer->normalize((string) $text);

        return collect($passage->tokens)->first(
            fn (array $token) => $token['kind'] === 'word' && $tokenizer->normalize($token['text']) === $wanted
        );
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'passage_id' => $schema->integer()->description('Passage ID.')->required(),
            'deck_id' => $schema->integer()->description('Deck to add the card to (same language as the passage).')->required(),
            'token_index' => $schema->integer()->description('Index of the word token from get-passage. Give this or text.'),
            'text' => $schema->string()->description('The word as it appears in the passage. Give this or token_index.'),
            'word' => $schema->string()->description('Override the card word, e.g. the dictionary form.'),
            'romanized' => $schema->string()->description('Override the romanization.'),
            'translation' => $schema->string()->description('Override the meaning. Required if the passage has no gloss for this word.'),
            'part_of_speech' => $schema->string()->description('Optional: noun, verb, adjective, adverb, phrase or other.'),
        ];
    }
}
