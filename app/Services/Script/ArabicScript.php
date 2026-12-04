<?php

namespace App\Services\Script;

/**
 * Static Arabic script inventory. Levantine and MSA share the same letters;
 * romanization follows the app's Levantine chat alphabet (2, 3, 7, kh).
 *
 * ponytail: practice words are fully vowelled MSA-style so the sounds are
 * visible. A Levantine-only reading list can be added once letters are solid.
 */
class ArabicScript
{
    /**
     * @return list<array{
     *     key: string,
     *     type: 'letter'|'letter-forms'|'haraka'|'word',
     *     glyph: string,
     *     name: ?string,
     *     name_romanized: ?string,
     *     sound: ?string,
     *     choice_label: ?string,
     *     translation: ?string,
     *     romanized: ?string,
     *     forms: ?array{isolated: string, initial: string, medial: string, final: string},
     *     connects: ?bool,
     *     note: ?string,
     *     depends_on: list<string>
     * }>
     */
    public static function items(): array
    {
        $letters = self::letters();
        $extras = self::extras();
        $harakat = self::harakat();
        $forms = [];

        foreach ($letters as $letter) {
            $id = substr($letter['key'], strlen('letter:'));
            $forms[] = [
                'key' => 'letter-forms:'.$id,
                'type' => 'letter-forms',
                'glyph' => $letter['forms']['medial'],
                'name' => $letter['name'],
                'name_romanized' => $letter['name_romanized'],
                'sound' => $letter['sound'],
                'choice_label' => null,
                'translation' => null,
                'romanized' => null,
                'forms' => $letter['forms'],
                'connects' => $letter['connects'],
                'note' => $letter['connects']
                    ? null
                    : $letter['name_romanized'].' does not connect to the next letter, so its initial form matches isolated and its medial form matches final.',
                'depends_on' => [$letter['key']],
            ];
        }

        return [...$letters, ...$extras, ...$harakat, ...$forms, ...self::words()];
    }

    /**
     * The 28 letters of the Arabic alphabet, in traditional order.
     *
     * The quiz choice label is written by hand so names read naturally (Ayn, not 3ayn) while the sound in
     * parentheses still separates look-alike names: Taa (t) / Taa (T, emphatic t), Haa (h) / Haa (7, heavy h).
     *
     * @return list<array{
     *     key: string,
     *     type: 'letter'|'letter-forms'|'haraka'|'word',
     *     glyph: string,
     *     name: ?string,
     *     name_romanized: ?string,
     *     sound: ?string,
     *     choice_label: ?string,
     *     translation: ?string,
     *     romanized: ?string,
     *     forms: ?array{isolated: string, initial: string, medial: string, final: string},
     *     connects: ?bool,
     *     note: ?string,
     *     depends_on: list<string>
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
     *     translation: null,
     *     romanized: null,
     *     forms: array{isolated: string, initial: string, medial: string, final: string},
     *     connects: bool,
     *     note: ?string,
     *     depends_on: list<string>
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
            'translation' => null,
            'romanized' => null,
            'forms' => self::forms($isolated, $connects),
            'connects' => $connects,
            'note' => $note,
            'depends_on' => [],
        ];
    }

    /**
     * Signs used in reading that are not one of the 28 alphabet letters.
     *
     * @return list<array{
     *     key: string,
     *     type: 'letter'|'letter-forms'|'haraka'|'word',
     *     glyph: string,
     *     name: ?string,
     *     name_romanized: ?string,
     *     sound: ?string,
     *     choice_label: ?string,
     *     translation: ?string,
     *     romanized: ?string,
     *     forms: ?array{isolated: string, initial: string, medial: string, final: string},
     *     connects: ?bool,
     *     note: ?string,
     *     depends_on: list<string>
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
                'translation' => null,
                'romanized' => null,
                'forms' => [
                    'isolated' => 'ء',
                    'initial' => 'ء',
                    'medial' => 'ء',
                    'final' => 'ء',
                ],
                'connects' => false,
                'note' => 'Hamza is a glottal stop. It does not connect, and often sits on a chair: أ إ آ ؤ ئ.',
                'depends_on' => [],
            ],
            [
                'key' => 'letter:hamza-seats',
                'type' => 'letter',
                'glyph' => 'أ',
                'name' => 'كراسي الهمزة',
                'name_romanized' => 'hamza seats',
                'sound' => '2 (on a chair)',
                'choice_label' => 'Hamza seats (2, on a chair)',
                'translation' => null,
                'romanized' => null,
                'forms' => [
                    'isolated' => 'أ إ آ ؤ ئ',
                    'initial' => 'أ إ آ',
                    'medial' => 'ـأ ـإ ـؤ ـئـ',
                    'final' => 'ـأ ـإ ـؤ ـئ',
                ],
                'connects' => false,
                'note' => 'أ and إ are hamza on alif, آ is alif madda (2aa), ؤ is hamza on waaw, ئ is hamza on yaa (the only seat that connects to a following letter).',
                'depends_on' => ['letter:hamza'],
            ],
        ];
    }

    /**
     * @return list<array{
     *     key: string,
     *     type: 'letter'|'letter-forms'|'haraka'|'word',
     *     glyph: string,
     *     name: ?string,
     *     name_romanized: ?string,
     *     sound: ?string,
     *     choice_label: ?string,
     *     translation: ?string,
     *     romanized: ?string,
     *     forms: ?array{isolated: string, initial: string, medial: string, final: string},
     *     connects: ?bool,
     *     note: ?string,
     *     depends_on: list<string>
     * }>
     */
    private static function harakat(): array
    {
        $marks = [
            ['fatha', 'َ', 'بَ', 'فتحة', 'fat7a', 'a', 'A short a, as in "cat".'],
            ['damma', 'ُ', 'بُ', 'ضمة', 'damma', 'u', 'A short u, as in "put".'],
            ['kasra', 'ِ', 'بِ', 'كسرة', 'kasra', 'i', 'A short i, as in "sit". It is written under the letter.'],
            ['sukun', 'ْ', 'بْ', 'سكون', 'sukuun', 'no vowel', 'Sukun means this letter has no vowel after it.'],
            ['shadda', 'ّ', 'بَّ', 'شدة', 'shadda', 'doubles the consonant', 'Shadda doubles the consonant. It is often written together with a short vowel (بَّ = bba).'],
            ['tanween', 'ً', 'بًا  بٌ  بٍ', 'تنوين', 'tanween', '-an / -un / -in', 'Tanween adds an n to a short vowel: ً -an, ٌ -un, ٍ -in. Fat7atain (ً) is often written with an extra alif: بًا.'],
        ];

        $items = [];
        foreach ($marks as [$id, $mark, $glyph, $name, $nameRomanized, $sound, $note]) {
            $items[] = [
                'key' => 'haraka:'.$id,
                'type' => 'haraka',
                'glyph' => $glyph,
                'name' => $name,
                'name_romanized' => $nameRomanized,
                'sound' => $sound,
                'choice_label' => null,
                'translation' => null,
                'romanized' => null,
                'forms' => null,
                'connects' => null,
                'note' => $note,
                'mark' => $mark,
                'depends_on' => [],
            ];
        }

        return $items;
    }

    /**
     * Short vowelled words for sounding out. depends_on lists the letters and
     * extra signs in the word; ScriptStudyQueue also requires the basic harakat.
     *
     * @return list<array{
     *     key: string,
     *     type: 'letter'|'letter-forms'|'haraka'|'word',
     *     glyph: string,
     *     name: ?string,
     *     name_romanized: ?string,
     *     sound: ?string,
     *     choice_label: ?string,
     *     translation: ?string,
     *     romanized: ?string,
     *     forms: ?array{isolated: string, initial: string, medial: string, final: string},
     *     connects: ?bool,
     *     note: ?string,
     *     depends_on: list<string>
     * }>
     */
    private static function words(): array
    {
        $words = [
            ['baab', 'بَاب', 'baab', 'door', ['letter:ba', 'letter:alif']],
            ['walad', 'وَلَد', 'walad', 'boy', ['letter:waw', 'letter:lam', 'letter:dal']],
            ['bint', 'بِنْت', 'bint', 'girl', ['letter:ba', 'letter:noon', 'letter:ta']],
            ['shams', 'شَمْس', 'shams', 'sun', ['letter:sheen', 'letter:meem', 'letter:seen']],
            ['kataba', 'كَتَبَ', 'kataba', 'he wrote', ['letter:kaf', 'letter:ta', 'letter:ba']],
            ['kitaab', 'كِتَاب', 'kitaab', 'book', ['letter:kaf', 'letter:ta', 'letter:alif', 'letter:ba']],
            ['qalam', 'قَلَم', 'qalam', 'pen', ['letter:qaf', 'letter:lam', 'letter:meem']],
            ['maktab', 'مَكْتَب', 'maktab', 'office', ['letter:meem', 'letter:kaf', 'letter:ta', 'letter:ba']],
            ['suuq', 'سُوق', 'suuq', 'market', ['letter:seen', 'letter:waw', 'letter:qaf']],
            ['bayt', 'بَيْت', 'bayt', 'house', ['letter:ba', 'letter:ya', 'letter:ta']],
            ['qalb', 'قَلْب', 'qalb', 'heart', ['letter:qaf', 'letter:lam', 'letter:ba']],
            ['jamal', 'جَمَل', 'jamal', 'camel', ['letter:jeem', 'letter:meem', 'letter:lam']],
            ['nahr', 'نَهْر', 'nahr', 'river', ['letter:noon', 'letter:ha', 'letter:ra']],
            ['rajul', 'رَجُل', 'rajul', 'man', ['letter:ra', 'letter:jeem', 'letter:lam']],
            ['samak', 'سَمَك', 'samak', 'fish', ['letter:seen', 'letter:meem', 'letter:kaf']],
            ['kutub', 'كُتُب', 'kutub', 'books', ['letter:kaf', 'letter:ta', 'letter:ba']],
            ['khubz', 'خُبْز', 'khubz', 'bread', ['letter:khaa', 'letter:ba', 'letter:zayn']],
            ['7aliib', 'حَلِيب', '7aliib', 'milk', ['letter:haa', 'letter:lam', 'letter:ya', 'letter:ba']],
            ['min', 'مِنْ', 'min', 'from', ['letter:meem', 'letter:noon']],
            ['3alaa', 'عَلَى', '3alaa', 'on', ['letter:ayn', 'letter:lam', 'letter:alif-maqsura']],
            ['dhahaba', 'ذَهَبَ', 'dhahaba', 'he went', ['letter:dhal', 'letter:ha', 'letter:ba']],
            ['umm', 'أُمّ', 'umm', 'mother', ['letter:hamza-seats', 'letter:meem', 'haraka:shadda']],
            ['madrasa', 'مَدْرَسَة', 'madrasa', 'school', ['letter:meem', 'letter:dal', 'letter:ra', 'letter:seen', 'letter:taa-marbuta']],
            ['kitaaban', 'كِتَابًا', 'kitaaban', 'a book (object form)', ['letter:kaf', 'letter:ta', 'letter:alif', 'letter:ba', 'haraka:tanween']],
        ];

        $items = [];
        foreach ($words as [$id, $glyph, $romanized, $translation, $dependsOn]) {
            $items[] = [
                'key' => 'word:'.$id,
                'type' => 'word',
                'glyph' => $glyph,
                'name' => null,
                'name_romanized' => null,
                'sound' => $romanized,
                'choice_label' => null,
                'translation' => $translation,
                'romanized' => $romanized,
                'forms' => null,
                'connects' => null,
                'note' => null,
                'depends_on' => $dependsOn,
            ];
        }

        return $items;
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
