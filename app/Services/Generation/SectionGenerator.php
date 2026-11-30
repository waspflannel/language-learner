<?php

namespace App\Services\Generation;

use App\Exceptions\GenerationException;
use App\Models\Card;
use App\Models\GeneratedSection;
use LogicException;

/**
 * Asks Claude for one section of a card and stores it.
 *
 * Every section is a list of render blocks (table / list / text / pairs) so a
 * single React component and a single markdown renderer cover all of them.
 * Claude is constrained to the block JSON schema via structured outputs, and
 * the shape is re-checked here before anything is saved.
 */
class SectionGenerator
{
    public function __construct(
        private LanguageRegistry $registry,
        private ClaudeJsonClient $claude,
    ) {}

    /**
     * Generate (or regenerate, overwriting) one section; persists and returns it.
     *
     * @throws GenerationException with a user-friendly message
     */
    public function generate(Card $card, string $type): GeneratedSection
    {
        if (! $this->claude->isConfigured()) {
            throw new GenerationException('Add ANTHROPIC_API_KEY to .env to generate sections.');
        }

        $prompt = $this->registry->promptFor($card, $type);
        if ($prompt === null) {
            throw new GenerationException('That section isn\'t available for this card.');
        }

        $result = $this->claude->complete(
            $this->systemPrompt($prompt),
            $this->cardDetails($card)."\n\nSection: {$prompt['label']}\n{$prompt['instructions']}",
            $this->schemaFor($prompt['kinds']),
        );
        $blocks = $this->blocksFrom($result['data'], $prompt['kinds']);

        return $card->sections()->updateOrCreate(['type' => $type], [
            'content' => ['blocks' => $blocks],
            'rendered' => $this->renderMarkdown($prompt['label'], $blocks),
            'model' => $result['model'],
        ]);
    }

    /**
     * @param  array{label: string, kinds: list<string>, instructions: string, language: string, guidance: string}  $prompt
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
     * @param  list<string>  $kinds
     * @return list<array<string, mixed>>
     */
    private function blocksFrom(array $data, array $kinds): array
    {
        $blocks = $data['blocks'] ?? null;

        if (! is_array($blocks) || $blocks === [] || ! array_is_list($blocks)) {
            throw new GenerationException('The AI returned something unexpected. Try regenerating.');
        }
        foreach ($blocks as $block) {
            if (! $this->isValidBlock($block, $kinds)) {
                throw new GenerationException('The AI returned something unexpected. Try regenerating.');
            }
        }

        return $blocks;
    }

    /**
     * @param  list<string>  $kinds
     */
    private function isValidBlock(mixed $block, array $kinds): bool
    {
        if (! is_array($block) || ! in_array($block['kind'] ?? null, $kinds, true) || ! is_string($block['title'] ?? null)) {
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
            default => false,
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
     * JSON schema for {"blocks": [...]} limited to the section's block kinds.
     *
     * @param  list<string>  $kinds
     * @return array<string, mixed>
     */
    private function schemaFor(array $kinds): array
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
                'items' => ['anyOf' => array_values(array_intersect_key($blockSchemas, array_flip($kinds)))],
            ],
        ]);
    }

    /**
     * Plain markdown version of the blocks, for chatbots reading via MCP.
     *
     * @param  list<array<string, mixed>>  $blocks
     */
    private function renderMarkdown(string $label, array $blocks): string
    {
        $parts = ["## {$label}"];

        foreach ($blocks as $block) {
            if ($block['title'] !== '') {
                $parts[] = "### {$block['title']}";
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
