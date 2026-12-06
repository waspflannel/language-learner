<?php

namespace App\Services\Generation;

use App\Models\Card;

/**
 * How each deck language is prompted: guidance shared by every generator, plus
 * per-feature hints (Learn more guide, reading, chat). Adding a language is
 * adding one LANGUAGES entry; unknown languages fall back to GENERIC.
 */
class LanguageRegistry
{
    /** Used for any deck language not listed below. */
    private const GENERIC = [
        'name' => null,
        'lang' => null,
        'guidance' => 'Use standard, commonly taught forms. If the language uses a non-Latin script, give a simple, consistent romanization alongside the native script.',
        'reading' => 'Write in the standard written form of the language. If it uses a non-Latin script, romanize every word simply and consistently; for Latin-script languages use an empty string for every romanized field.',
        'chat' => 'Write the language in its usual everyday form. If it uses a non-Latin script, write it romanized only, simply and consistently, never in the native script.',
        'guide' => 'Use the grammatical persons, tenses and moods the language really has. Skip any form the language does not mark (for example no gender tables for a language without grammatical gender). For the root section, give the root if the language has a root system, otherwise word family and etymology.',
    ];

    private const LANGUAGES = [
        'msa' => [
            'name' => 'Modern Standard Arabic',
            'lang' => 'ar',
            'aliases' => ['modern standard arabic', 'msa', 'fusha', 'fuṣḥā', 'fus7a', 'standard arabic', 'classical arabic'],
            'guidance' => 'Teach Modern Standard Arabic (fuṣḥā). Write Arabic script with the vowel marks that help a learner, and romanize simply and consistently, matching the card\'s own romanization style when it has one.',
            'reading' => 'Write Modern Standard Arabic in Arabic script, adding the vowel marks a learner needs on less common words. Romanize simply and consistently.',
            'chat' => 'Write simple Modern Standard Arabic. Romanized only in the chat alphabet (2 = hamza, 3 = ain, 5 or kh = kha, 7 = ha, sh, gh), never Arabic script.',
            'guide' => 'Teach Modern Standard Arabic (fuṣḥā). Verbs: conjugate the base verb; past and present tables with the MSA pronouns (include the duals), plus the imperative for second persons; name the verb form (I-X) and the masdar. Nouns: singular, dual and plural (sound or broken), then gender and the opposite-gender equivalent. Adjectives: masculine, feminine, dual and plural, plus the af3al (أفعل) comparative if one exists. Root section: the 3- or 4-letter root (الجذر) with dashes, then 4-5 common words from the same root.',
        ],
        'levantine-arabic' => [
            'name' => 'Levantine Arabic',
            'lang' => 'ar',
            'aliases' => ['levantine arabic', 'levantine', 'arabic', 'shami', 'syrian arabic', 'lebanese arabic', 'palestinian arabic', 'jordanian arabic', 'syrian', 'lebanese', 'palestinian'],
            'guidance' => 'Teach spoken Levantine (Shami) Arabic as used in Syria, Lebanon, Palestine and Jordan, NOT Modern Standard Arabic. Write Arabic script for the target and romanize in a simple chat alphabet (2 = hamza, 3 = ain, 5 or kh = kha, 7 = ha, sh, gh), matching the style of the card\'s own romanization when it has one. When the MSA word or form differs, mention the MSA equivalent (in a note or a short text block).',
            'reading' => 'Write spoken Levantine (Shami) the way people text it: Arabic script without vowel marks, colloquial words and grammar (بدي، شو، هلق، رح، the b- present), never MSA phrasing. Romanize in the chat alphabet (2 = hamza, 3 = ain, 5 or kh = kha, 7 = ha, sh, gh). Only mention MSA in a translation if a word would confuse.',
            'chat' => 'Write spoken Levantine (Shami) the way people text it, colloquial words and grammar (baddi, shu, halla2, ra7, the b- present), never MSA. Romanized only in the chat alphabet (2 = hamza, 3 = ain, 5 or kh = kha, 7 = ha, sh, gh), never Arabic script.',
            'guide' => 'Teach colloquial Levantine; mention Egyptian only where it differs in a useful way, and MSA only where it helps. Verbs: conjugate the base verb (strip attached object or prepositional suffixes like -li, -ak, -o). Present/subjunctive table: all 8 colloquial pronouns (ana, inta, inti, huwwe, hiyye, ni7na, into, hinne), WITHOUT the indicative بـ prefix in the table; briefly note in text how بـ attaches in speech (b-/bi-, m- for ni7na). Past table: the same 8 pronouns. Imperative: a short table for man, woman and group. Nouns: singular, dual (if used in speech) and plural, saying whether the plural is sound or broken; then gender and the opposite-gender equivalent where one exists. Adjectives: masculine, feminine and plural forms, plus the af3al (أفعل) comparative if one exists. Root section: the 3- or 4-letter root (الجذر) with dashes, then 4-5 common words from the same root.',
        ],
        'spanish' => [
            'name' => 'Spanish',
            'lang' => 'es',
            'aliases' => ['spanish', 'español', 'espanol', 'castellano', 'latin american spanish', 'mexican spanish'],
            'guidance' => 'Teach neutral Latin American Spanish, noting Spain-only usage (vosotros, vocabulary) where relevant. Use an empty string for romanized fields.',
            'reading' => 'Write natural neutral Latin American Spanish. Use an empty string for every romanized field.',
            'chat' => 'Write natural, neutral Latin American Spanish.',
            'guide' => 'Verbs: tables for present, preterite, imperfect, future and present subjunctive (yo, tú, él/ella/usted, nosotros, vosotros, ellos/ellas/ustedes), then the affirmative imperative (tú, usted, ustedes); note irregular stems. Nouns: singular and plural, gender and the opposite-gender form where one exists. Adjectives: masculine/feminine singular and plural, and the comparative/superlative (más…, el más…). Root section: word family and etymology, then 4-5 related words. Note Spain-only usage where relevant.',
        ],
    ];

    /**
     * What the Learn more guide generator needs to know about a card's language.
     *
     * @return array{language: string, guidance: string, guide: string}
     */
    public function guidePromptFor(Card $card): array
    {
        $language = $this->languageFor($card->deck->language);

        return [
            'language' => $language['name'] ?? $card->deck->language,
            'guidance' => $language['guidance'],
            'guide' => $language['guide'],
        ];
    }

    /**
     * What the passage generator and glosser need to know about a language.
     *
     * @return array{language: string, guidance: string, reading: string}
     */
    public function readingPromptFor(string $deckLanguage): array
    {
        $language = $this->languageFor($deckLanguage);

        return [
            'language' => $language['name'] ?? $deckLanguage,
            'guidance' => $language['guidance'],
            'reading' => $language['reading'],
        ];
    }

    /**
     * How the chat partner and tutor write a language. Always romanized: the
     * chat shows no non-Latin script.
     *
     * @return array{language: string, chat: string}
     */
    public function chatPromptFor(string $language): array
    {
        $entry = $this->languageFor($language);

        return [
            'language' => $entry['name'] ?? $language,
            'chat' => $entry['chat'],
        ];
    }

    /**
     * BCP 47 tag for inputs in this deck language (keyboard / font hints), or null when unknown.
     */
    public function langTagFor(string $deckLanguage): ?string
    {
        return $this->languageFor($deckLanguage)['lang'];
    }

    /**
     * Registry key for a deck's free-text language (e.g. "levantine-arabic"),
     * or null when it does not match a listed language.
     */
    public function keyFor(string $deckLanguage): ?string
    {
        return $this->matchKey($deckLanguage);
    }

    /**
     * Match the deck's free-text language against each entry's aliases as whole
     * words, so "Arabic - Levantine" or "Levantine Arabic (Shami)" still match.
     * LANGUAGES order decides ties: MSA is listed first so "Standard Arabic" wins over Levantine's bare "arabic", which makes a plain "Arabic" deck Levantine.
     *
     * @return array{name: ?string, lang: ?string, guidance: string, reading: string, chat: string, guide: string}
     */
    private function languageFor(string $deckLanguage): array
    {
        $key = $this->matchKey($deckLanguage);

        return $key === null ? self::GENERIC : self::LANGUAGES[$key];
    }

    private function matchKey(string $deckLanguage): ?string
    {
        $haystack = mb_strtolower($deckLanguage);

        foreach (self::LANGUAGES as $key => $language) {
            foreach ($language['aliases'] as $alias) {
                if (preg_match('/(?<![\p{L}\p{N}])'.preg_quote($alias, '/').'(?![\p{L}\p{N}])/u', $haystack) === 1) {
                    return $key;
                }
            }
        }

        return null;
    }
}
