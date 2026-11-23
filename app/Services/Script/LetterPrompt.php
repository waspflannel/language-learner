<?php

namespace App\Services\Script;

/**
 * Builds a multiple-choice prompt for one script item, with stable-enough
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
     *     reveal: array{name: ?string, name_romanized: ?string, sound: ?string, translation: ?string, romanized: ?string}
     * }
     */
    public function forItem(string $languageKey, array $item): array
    {
        $choices = $this->choices($languageKey, $item);

        return [
            'question' => $this->question($item),
            'stem' => $this->stem($item),
            'forms' => $item['forms'],
            'connects' => $item['connects'],
            'note' => $item['note'],
            'choices' => $choices,
            'correct_key' => $item['key'],
            'reveal' => [
                'name' => $item['name'],
                'name_romanized' => $item['name_romanized'],
                'sound' => $item['sound'],
                'translation' => $item['translation'],
                'romanized' => $item['romanized'],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function question(array $item): string
    {
        return match ($item['type']) {
            'letter' => 'What sound is this letter?',
            'letter-forms' => 'Which letter is this form of?',
            'haraka' => 'What does this mark do?',
            'word' => 'How do you read this?',
            default => 'What is this?',
        };
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function stem(array $item): string
    {
        if ($item['type'] !== 'letter-forms' || ! is_array($item['forms'])) {
            return $item['glyph'];
        }

        $slots = $item['connects'] ? ['initial', 'medial', 'final'] : ['medial', 'final'];
        $index = hexdec(substr(hash('sha256', $item['key']), 0, 8)) % count($slots);

        return $item['forms'][$slots[$index]];
    }

    /**
     * @param  array<string, mixed>  $item
     * @return list<array{key: string, label: string}>
     */
    private function choices(string $languageKey, array $item): array
    {
        $correct = ['key' => $item['key'], 'label' => $this->choiceLabel($item)];
        $pool = [];

        foreach ($this->registry->items($languageKey, [$item['type']]) as $candidate) {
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
        return match ($item['type']) {
            'letter' => $item['sound'] ?? $item['name_romanized'] ?? $item['glyph'],
            'letter-forms' => ($item['forms']['isolated'] ?? $item['glyph']).'  '.($item['name_romanized'] ?? ''),
            'haraka' => $item['sound'] ?? $item['name_romanized'] ?? $item['glyph'],
            'word' => $item['romanized'] ?? $item['sound'] ?? $item['glyph'],
            default => $item['glyph'],
        };
    }
}
