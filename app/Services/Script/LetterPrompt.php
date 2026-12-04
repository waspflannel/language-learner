<?php

namespace App\Services\Script;

/**
 * Builds a multiple-choice prompt for one letter, with stable-enough
 * distractors shuffled per request.
 */
class LetterPrompt
{
    public function __construct(private ScriptRegistry $registry) {}

    /**
     * @param  array<string, mixed>  $item
     * @return array{
     *     question: string,
     *     stem: string,
     *     forms: ?array{isolated: string, initial: string, medial: string, final: string},
     *     connects: ?bool,
     *     note: ?string,
     *     choices: list<array{key: string, label: string}>,
     *     correct_key: string,
     *     reveal: array{name: ?string, name_romanized: ?string, sound: ?string}
     * }
     */
    public function forItem(string $languageKey, array $item): array
    {
        $choices = $this->choices($languageKey, $item);

        return [
            'question' => 'What sound is this letter?',
            'stem' => $item['glyph'],
            'forms' => $item['forms'],
            'connects' => $item['connects'],
            'note' => $item['note'],
            'choices' => $choices,
            'correct_key' => $item['key'],
            'reveal' => [
                'name' => $item['name'],
                'name_romanized' => $item['name_romanized'],
                'sound' => $item['sound'],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     * @return list<array{key: string, label: string}>
     */
    private function choices(string $languageKey, array $item): array
    {
        $correct = ['key' => $item['key'], 'label' => $this->choiceLabel($item)];
        $pool = [];

        foreach ($this->registry->items($languageKey, ['letter']) as $candidate) {
            if ($candidate['key'] === $item['key']) {
                continue;
            }
            $label = $this->choiceLabel($candidate);
            if ($label === $correct['label']) {
                continue;
            }
            $pool[] = ['key' => $candidate['key'], 'label' => $label];
        }

        shuffle($pool);
        $choices = [$correct, ...array_slice($pool, 0, 3)];
        shuffle($choices);

        return $choices;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function choiceLabel(array $item): string
    {
        return $item['choice_label'] ?? $item['sound'] ?? $item['glyph'];
    }
}
