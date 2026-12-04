<?php

namespace App\Services\Script;

/**
 * Static Arabic letter inventory. Levantine and MSA share the same letters;
 * romanization follows the app's Levantine chat alphabet (2, 3, 7, kh).
 */
class ArabicScript
{
    /**
     * The alphabet and the extra reading signs, in curriculum order.
     *
     * @return list<array{
     *     key: string,
     *     type: 'letter',
     *     glyph: string,
     *     name: ?string,
     *     name_romanized: ?string,
     *     sound: ?string,
     *     choice_label: ?string,
     *     forms: ?array{isolated: string, initial: string, medial: string, final: string},
     *     connects: ?bool,
     *     note: ?string
     * }>
     */
    public static function items(): array
    {
        return [...self::letters(), ...self::extras()];
    }

    /**
     * The 28 letters of the Arabic alphabet, in traditional order.
     *
     * The quiz choice label is written by hand so names read naturally (Ayn, not 3ayn) while the sound in
     * parentheses still separates look-alike names: Taa (t) / Taa (T, emphatic t), Haa (h) / Haa (7, heavy h).
     *
     * @return list<array{
     *     key: string,
     *     type: 'letter',
     *     glyph: string,
     *     name: ?string,
     *     name_romanized: ?string,
     *     sound: ?string,
     *     choice_label: ?string,
     *     forms: ?array{isolated: string, initial: string, medial: string, final: string},
     *     connects: ?bool,
     *     note: ?string
     * }>
     */
    private static function letters(): array
    {
        $defs = [
            ['alif', 'ا', 'ألف', 'alif', 'a / aa', 'Alif (a / aa)', false],
            ['ba', 'ب', 'باء', 'baa', 'ba', 'Baa (b)', true],
            ['ta', 'ت', 'تاء', 'taa', 'ta', 'Taa (t)', true],
            ['tha', 'ث', 'ثاء', 'thaa', 'tha', 'Thaa (th)', true],
            ['jeem', 'ج', 'جيم', 'jeem', 'j', 'Jeem (j)', true],
            ['haa', 'ح', 'حاء', '7aa', '7 (heavy h)', 'Haa (7, heavy h)', true],
            ['khaa', 'خ', 'خاء', 'khaa', 'kh', 'Khaa (kh)', true],
            ['dal', 'د', 'دال', 'daal', 'd', 'Daal (d)', false],
            ['dhal', 'ذ', 'ذال', 'dhaal', 'dh', 'Dhaal (dh)', false],
            ['ra', 'ر', 'راء', 'raa', 'r', 'Raa (r)', false],
            ['zayn', 'ز', 'زاي', 'zayn', 'z', 'Zayn (z)', false],
            ['seen', 'س', 'سين', 'seen', 's', 'Seen (s)', true],
            ['sheen', 'ش', 'شين', 'sheen', 'sh', 'Sheen (sh)', true],
            ['saad', 'ص', 'صاد', 'saad', 'S (emphatic s)', 'Saad (S, emphatic s)', true],
            ['daad', 'ض', 'ضاد', 'daad', 'D (emphatic d)', 'Daad (D, emphatic d)', true],
            ['taa', 'ط', 'طاء', 'Taa', 'T (emphatic t)', 'Taa (T, emphatic t)', true],
            ['zaa', 'ظ', 'ظاء', 'Zaa', 'Z (emphatic dh)', 'Zaa (Z, emphatic dh)', true],
            ['ayn', 'ع', 'عين', '3ayn', '3', 'Ayn (3)', true],
            ['ghayn', 'غ', 'غين', 'ghayn', 'gh', 'Ghayn (gh)', true],
            ['fa', 'ف', 'فاء', 'faa', 'f', 'Faa (f)', true],
            ['qaf', 'ق', 'قاف', 'qaaf', 'q', 'Qaaf (q)', true],
            ['kaf', 'ك', 'كاف', 'kaaf', 'k', 'Kaaf (k)', true],
            ['lam', 'ل', 'لام', 'laam', 'l', 'Laam (l)', true],
            ['meem', 'م', 'ميم', 'meem', 'm', 'Meem (m)', true],
            ['noon', 'ن', 'نون', 'noon', 'n', 'Noon (n)', true],
            ['ha', 'ه', 'هاء', 'haa', 'h', 'Haa (h)', true],
            ['waw', 'و', 'واو', 'waaw', 'w / uu', 'Waaw (w / uu)', false],
            ['ya', 'ي', 'ياء', 'yaa', 'y / ii', 'Yaa (y / ii)', true],
        ];

        $items = [];
        foreach ($defs as [$id, $isolated, $name, $nameRomanized, $sound, $choiceLabel, $connects]) {
            $items[] = self::letter($id, $isolated, $name, $nameRomanized, $sound, $choiceLabel, $connects);
        }

        return $items;
    }

    /**
     * @return array{
     *     key: string,
     *     type: 'letter',
     *     glyph: string,
     *     name: string,
     *     name_romanized: string,
     *     sound: string,
     *     choice_label: string,
     *     forms: array{isolated: string, initial: string, medial: string, final: string},
     *     connects: bool,
     *     note: ?string
     * }
     */
    private static function letter(string $id, string $isolated, string $name, string $nameRomanized, string $sound, string $choiceLabel, bool $connects, ?string $note = null): array
    {
        return [
            'key' => 'letter:'.$id,
            'type' => 'letter',
            'glyph' => $isolated,
            'name' => $name,
            'name_romanized' => $nameRomanized,
            'sound' => $sound,
            'choice_label' => $choiceLabel,
            'forms' => self::forms($isolated, $connects),
            'connects' => $connects,
            'note' => $note,
        ];
    }

    /**
     * Signs used in reading that are not one of the 28 alphabet letters.
     *
     * @return list<array{
     *     key: string,
     *     type: 'letter',
     *     glyph: string,
     *     name: ?string,
     *     name_romanized: ?string,
     *     sound: ?string,
     *     choice_label: ?string,
     *     forms: ?array{isolated: string, initial: string, medial: string, final: string},
     *     connects: ?bool,
     *     note: ?string
     * }>
     */
    private static function extras(): array
    {
        return [
            self::letter(
                'taa-marbuta',
                'ة',
                'تاء مربوطة',
                'taa marbuuTa',
                'a (or t when a suffix follows)',
                'Taa marbuta (a or t)',
                false,
                'Only used at the end of a word. Sounds like a in pause, and like t when you add a suffix (e.g. madrasa / madrasat-).',
            ),
            self::letter(
                'alif-maqsura',
                'ى',
                'ألف مقصورة',
                'alif maqsuura',
                'aa',
                'Alif maqsura (aa)',
                false,
                'Only used at the end of a word. Looks like yaa without dots, and sounds like a long aa.',
            ),
            [
                'key' => 'letter:hamza',
                'type' => 'letter',
                'glyph' => 'ء',
                'name' => 'همزة',
                'name_romanized' => 'hamza',
                'sound' => '2 (glottal stop)',
                'choice_label' => 'Hamza (2, glottal stop)',
                'forms' => [
                    'isolated' => 'ء',
                    'initial' => 'ء',
                    'medial' => 'ء',
                    'final' => 'ء',
                ],
                'connects' => false,
                'note' => 'Hamza is a glottal stop. It does not connect, and often sits on a chair: أ إ آ ؤ ئ.',
            ],
            [
                'key' => 'letter:hamza-seats',
                'type' => 'letter',
                'glyph' => 'أ',
                'name' => 'كراسي الهمزة',
                'name_romanized' => 'hamza seats',
                'sound' => '2 (on a chair)',
                'choice_label' => 'Hamza seats (2, on a chair)',
                'forms' => [
                    'isolated' => 'أ إ آ ؤ ئ',
                    'initial' => 'أ إ آ',
                    'medial' => 'ـأ ـإ ـؤ ـئـ',
                    'final' => 'ـأ ـإ ـؤ ـئ',
                ],
                'connects' => false,
                'note' => 'أ and إ are hamza on alif, آ is alif madda (2aa), ؤ is hamza on waaw, ئ is hamza on yaa (the only seat that connects to a following letter).',
            ],
        ];
    }

    /**
     * Positional forms use a kashida (U+0640) so a naskh face can shape
     * initial, medial and final glyphs from the basic Arabic letters.
     * Presentation-form code points are often omitted from webfont subsets.
     *
     * @return array{isolated: string, initial: string, medial: string, final: string}
     */
    private static function forms(string $isolated, bool $connects): array
    {
        $kashida = "\u{0640}";

        if (! $connects) {
            return [
                'isolated' => $isolated,
                'initial' => $isolated,
                'medial' => $kashida.$isolated,
                'final' => $kashida.$isolated,
            ];
        }

        return [
            'isolated' => $isolated,
            'initial' => $isolated.$kashida,
            'medial' => $kashida.$isolated.$kashida,
            'final' => $kashida.$isolated,
        ];
    }
}
