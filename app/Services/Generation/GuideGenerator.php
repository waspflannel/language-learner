<?php

namespace App\Services\Generation;

use App\Exceptions\GenerationException;
use App\Models\Card;
use App\Models\GeneratedSection;
use LogicException;

/**
 * Asks Claude for a card's Learn more guide (one structured reference guide
 * for the word) and caches it as the card's `guide` section row.
 *
 * The guide is a list of render blocks (table / list / text / pairs) so one
 * React component and one markdown renderer cover it. Claude is constrained to
 * the block JSON schema via structured outputs, and the shape is re-checked
 * here before anything is saved.
 */
class GuideGenerator
{
    private const KINDS = ['table', 'list', 'text', 'pairs'];

    /** The guide's shape for every language; LanguageRegistry adds the per-language details. */
    private const STRUCTURE = <<<'TEXT'
        Write a structured linguistic reference guide for this word.

        First, identify the word's primary part of speech (verb, noun or adjective; use the card's part of speech when given). Write ONLY the grammar sections for that part of speech, then the universal sections. For any other part of speech, skip the grammar sections.

        Grammar sections:
        - Verb: one table per main tense/mood the language uses (title each, e.g. "Present", "Past"), one row per grammatical person (or, where verbs don't inflect for person, one row per form, e.g. plain/polite/negative), columns "Pronoun" (or "Form"), ":language", "Transliteration", "Meaning". Then the imperative/command forms. Add a short text block for irregularities only if there are any.
        - Noun: a table of number forms (singular, plus dual/plural or other forms the language uses) with columns "Form", ":language", "Transliteration", "Notes"; then grammatical gender and the opposite-gender equivalent (for people, professions, animals) if the language has gender.
        - Adjective: a table of agreement forms (gender/number) with columns "Form", ":language", "Transliteration", if the language inflects adjectives; then the comparative/superlative if it has them.
        Leave out the "Transliteration" column for Latin-script languages. Skip any form the language does not have.

        Universal sections, always, in this order:
        1. Root or word family: the root when the language has one, otherwise word family/etymology, then a list of 4-5 common related words.
        2. Example sentences: a list of 4 natural, everyday sentences using the word.
        3. Usage notes: 1-3 short text blocks on register, dialect or regional differences, common idioms and subtle shifts in meaning.

        Give every block a short title naming its section. List items: target = the target-language text, romanized = transliteration (empty string for Latin-script languages), translation = English, note = short note or empty string.
        TEXT;

    public function __construct(
        private LanguageRegistry $registry,
        private ClaudeJsonClient $claude,
    ) {}

    /**
     * Generate (or regenerate, overwriting) the card's guide; persists and returns it.
     *
     * @throws GenerationException with a user-friendly message
     */
    public function generate(Card $card): GeneratedSection
    {
        $prompt = $this->registry->guidePromptFor($card);

        $result = $this->claude->complete(
            $this->systemPrompt($prompt),
            $this->cardDetails($card)."\n\n".str_replace(':language', $prompt['language'], self::STRUCTURE)."\n\nFor {$prompt['language']}: {$prompt['guide']}",
            $this->schema(),
        );
        $blocks = $this->blocksFrom($result['data']);

        return $card->sections()->updateOrCreate(['type' => GeneratedSection::GUIDE], [
            'content' => ['blocks' => $blocks],
            'rendered' => $this->renderMarkdown($blocks),
            'model' => $result['model'],
        ]);
    }

    /**
     * @param  array{language: string, guidance: string, guide: string}  $prompt
     */
    private function systemPrompt(array $prompt): string
    {
        return "You write study material for a flashcard app for a learner of {$prompt['language']}. "
            .$prompt['guidance']
            .' Be accurate; if you are unsure of a form, leave it out rather than guess. Keep every string short.'
            .' Output only JSON matching the schema: {"blocks": [...]}. Every field is required; use an empty string for a title or field that does not apply.';
    }

    private function cardDetails(Card $card): string
    {
        return collect([
            'Word' => $card->word,
            'Romanized (match this style)' => $card->romanized,
            'Meaning' => $card->translation,
            'Part of speech' => $card->part_of_speech,
        ])->filter()->map(fn ($value, $label) => "{$label}: {$value}")->implode("\n");
    }

    /**
     * Make sure the returned blocks are renderable.
     *
     * @param  array<string, mixed>  $data
     * @return list<array<string, mixed>>
     */
    private function blocksFrom(array $data): array
    {
        $blocks = $data['blocks'] ?? null;

        if (! is_array($blocks) || $blocks === [] || ! array_is_list($blocks)) {
            throw new GenerationException('The AI returned something unexpected. Try regenerating.');
        }
        foreach ($blocks as $block) {
            if (! $this->isValidBlock($block)) {
                throw new GenerationException('The AI returned something unexpected. Try regenerating.');
            }
        }

        return $blocks;
    }

    private function isValidBlock(mixed $block): bool
    {
        if (! is_array($block) || ! in_array($block['kind'] ?? null, self::KINDS, true) || ! is_string($block['title'] ?? null)) {
            return false;
        }

        $rows = $block['rows'] ?? null;

        return match ($block['kind']) {
            'text' => is_string($block['body'] ?? null),
            'table' => $this->isStringList($block['columns'] ?? null)
                && is_array($rows)
                && collect($rows)->every(fn ($row) => $this->isStringList($row)),
            'list' => $this->isListOf($block['items'] ?? null, ['target', 'romanized', 'translation', 'note']),
            'pairs' => $this->isListOf($block['items'] ?? null, ['label', 'value']),
        };
    }

    private function isStringList(mixed $value): bool
    {
        return is_array($value) && array_is_list($value) && collect($value)->every(fn ($item) => is_string($item));
    }

    /**
     * @param  list<string>  $fields
     */
    private function isListOf(mixed $items, array $fields): bool
    {
        return is_array($items) && array_is_list($items) && collect($items)->every(
            fn ($item) => is_array($item) && collect($fields)->every(fn ($field) => is_string($item[$field] ?? null))
        );
    }

    /**
     * JSON schema for {"blocks": [...]}.
     *
     * @return array<string, mixed>
     */
    private function schema(): array
    {
        $string = ['type' => 'string'];
        $object = ClaudeJsonClient::object(...);

        $blockSchemas = [
            'table' => $object([
                'kind' => ['type' => 'string', 'const' => 'table'],
                'title' => $string,
                'columns' => ['type' => 'array', 'items' => $string],
                'rows' => ['type' => 'array', 'items' => ['type' => 'array', 'items' => $string]],
            ]),
            'list' => $object([
                'kind' => ['type' => 'string', 'const' => 'list'],
                'title' => $string,
                'items' => ['type' => 'array', 'items' => $object([
                    'target' => $string, 'romanized' => $string, 'translation' => $string, 'note' => $string,
                ])],
            ]),
            'text' => $object([
                'kind' => ['type' => 'string', 'const' => 'text'],
                'title' => $string,
                'body' => $string,
            ]),
            'pairs' => $object([
                'kind' => ['type' => 'string', 'const' => 'pairs'],
                'title' => $string,
                'items' => ['type' => 'array', 'items' => $object(['label' => $string, 'value' => $string])],
            ]),
        ];

        return $object([
            'blocks' => [
                'type' => 'array',
                'items' => ['anyOf' => array_values($blockSchemas)],
            ],
        ]);
    }

    /**
     * Plain markdown version of the blocks, for chatbots reading via MCP.
     *
     * @param  list<array<string, mixed>>  $blocks
     */
    private function renderMarkdown(array $blocks): string
    {
        $parts = [];

        foreach ($blocks as $block) {
            if ($block['title'] !== '') {
                $parts[] = "## {$block['title']}";
            }

            $parts[] = match ($block['kind']) {
                'text' => $block['body'],
                'table' => $this->markdownTable($block['columns'], $block['rows']),
                'pairs' => implode("\n", array_map(fn ($item) => "- **{$item['label']}**: {$item['value']}", $block['items'])),
                'list' => implode("\n", array_map(fn ($item) => $this->markdownListItem($item), $block['items'])),
                default => throw new LogicException('An unvalidated block kind reached the markdown renderer.'),
            };
        }

        return implode("\n\n", $parts);
    }

    /**
     * @param  list<string>  $columns
     * @param  list<list<string>>  $rows
     */
    private function markdownTable(array $columns, array $rows): string
    {
        $line = fn (array $cells) => '| '.implode(' | ', $cells).' |';

        return collect([$line($columns), $line(array_fill(0, count($columns), '---'))])
            ->merge(array_map($line, $rows))
            ->implode("\n");
    }

    /**
     * @param  array{target: string, romanized: string, translation: string, note: string}  $item
     */
    private function markdownListItem(array $item): string
    {
        $line = '- '.$item['target'];
        if ($item['romanized'] !== '') {
            $line .= " ({$item['romanized']})";
        }
        if ($item['translation'] !== '') {
            $line .= " — {$item['translation']}";
        }
        if ($item['note'] !== '') {
            $line .= " _{$item['note']}_";
        }

        return $line;
    }
}
