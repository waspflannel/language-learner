<?php

namespace App\Services\Generation;

use App\Enums\PartOfSpeech;
use App\Models\Card;

/**
 * Which AI sections a card can have, and how to prompt for each one.
 *
 * Sections are defined once (label, parts of speech, allowed block kinds,
 * default instructions). Languages pick the sections they offer and add
 * their own guidance, so adding a language is adding one LANGUAGES entry.
 */
class LanguageRegistry
{
    /**
     * Every section type. `pos` null = offered for any part of speech.
     * `kinds` limits which render blocks the section's JSON may contain.
     */
    private const SECTIONS = [
        'verb_conjugation' => [
            'label' => 'Verb conjugation',
            'pos' => ['verb'],
            'kinds' => ['table', 'text'],
            'instructions' => 'If this language conjugates verbs, give one table: columns are "Person" followed by the main tenses/aspects/moods, rows are the grammatical persons. Put the target-script form first in each cell, then the romanization in parentheses when the language uses a non-Latin script. Add a short text block for irregularities only if there are any. If the language does not conjugate verbs, return a single text block saying so.',
        ],
        'plural_forms' => [
            'label' => 'Plural forms',
            'pos' => ['noun', 'adjective'],
            'kinds' => ['pairs', 'list', 'text'],
            'instructions' => 'If this language marks plurals, give the singular and plural forms (and any other number forms) as pairs, labelled by form, each value including romanization when the script is non-Latin. Add a short text block if the plural is irregular. If the language has no plural marking, return one text block saying so.',
        ],
        'gender_forms' => [
            'label' => 'Gender forms',
            'pos' => ['noun', 'adjective'],
            'kinds' => ['pairs', 'text'],
            'instructions' => 'Give the grammatical gender and every gendered/number form in use (masculine, feminine, dual, plural) as pairs, each value including romanization when the script is non-Latin. Note how to recognise the gender in one short text block.',
        ],
        'adjective_forms' => [
            'label' => 'Adjective forms',
            'pos' => ['adjective'],
            'kinds' => ['table', 'pairs', 'text'],
            'instructions' => 'If adjectives in this language inflect, give their forms (masculine, feminine, plural, and comparative/superlative where they exist) as pairs or a small table, including romanization when the script is non-Latin. If they do not inflect, say so in one text block and give the comparative if any.',
        ],
        'root_and_related' => [
            'label' => 'Root & related words',
            'pos' => null,
            'kinds' => ['pairs', 'list', 'text'],
            'instructions' => 'Give the root (radical letters, separated by dashes) and its core meaning as pairs, then a list of 4-6 common words from the same root (target, romanized, translation, note = word pattern or part of speech).',
        ],
        'related_words' => [
            'label' => 'Related words',
            'pos' => null,
            'kinds' => ['list', 'text'],
            'instructions' => 'Give a list of 4-6 common related words (same word family, derived forms, close synonyms or opposites): target, romanized (empty string for Latin-script languages), translation, note = how it relates.',
        ],
        'example_sentences' => [
            'label' => 'Example sentences',
            'pos' => null,
            'kinds' => ['list'],
            'instructions' => 'Give one list of 3 short, natural, everyday example sentences using the word: target, romanized (empty string for Latin-script languages), translation, note = optional tip (empty string if none).',
        ],
        'common_phrases' => [
            'label' => 'Common phrases',
            'pos' => null,
            'kinds' => ['list'],
            'instructions' => 'Give one list of 4-6 common phrases, collocations or idioms that use the word, as a native speaker would actually say them: target, romanized (empty string for Latin-script languages), translation, note = when to use it (empty string if obvious).',
        ],
        'usage_notes' => [
            'label' => 'Usage notes',
            'pos' => null,
            'kinds' => ['text', 'pairs'],
            'instructions' => 'Explain in 2-4 short text blocks how the word is really used: register (formal/casual), common mistakes for English speakers, false friends, regional variation. Keep it friendly and concrete.',
        ],
    ];

    /** Used for any deck language not listed below. */
    private const GENERIC = [
        'name' => null,
        'lang' => null,
        'guidance' => 'Use standard, commonly taught forms. If the language uses a non-Latin script, give a simple, consistent romanization alongside the native script.',
        'reading' => 'Write in the standard written form of the language. If it uses a non-Latin script, romanize every word simply and consistently; for Latin-script languages use an empty string for every romanized field.',
        'chat' => 'Write the language in its usual everyday form. If it uses a non-Latin script, write it romanized only, simply and consistently, never in the native script.',
        'sections' => ['verb_conjugation', 'plural_forms', 'adjective_forms', 'related_words', 'example_sentences', 'common_phrases', 'usage_notes'],
        'overrides' => [],
    ];

    private const LANGUAGES = [
        'levantine-arabic' => [
            'name' => 'Levantine Arabic',
            'lang' => 'ar',
            'aliases' => ['levantine arabic', 'levantine', 'shami', 'syrian arabic', 'lebanese arabic', 'palestinian arabic', 'jordanian arabic', 'syrian', 'lebanese', 'palestinian'],
            'guidance' => 'Teach spoken Levantine (Shami) Arabic as used in Syria, Lebanon, Palestine and Jordan, NOT Modern Standard Arabic. Write Arabic script for the target and romanize in a simple chat alphabet (2 = hamza, 3 = ain, 5 or kh = kha, 7 = ha, sh, gh), matching the style of the card\'s own romanization when it has one. When the MSA word or form differs, mention the MSA equivalent (in a note or a short text block).',
            'reading' => 'Write spoken Levantine (Shami) the way people text it: Arabic script without vowel marks, colloquial words and grammar (بدي، شو، هلق، رح، the b- present), never MSA phrasing. Romanize in the chat alphabet (2 = hamza, 3 = ain, 5 or kh = kha, 7 = ha, sh, gh). Only mention MSA in a translation if a word would confuse.',
            'chat' => 'Write spoken Levantine (Shami) the way people text it, colloquial words and grammar (baddi, shu, halla2, ra7, the b- present), never MSA. Romanized only in the chat alphabet (2 = hamza, 3 = ain, 5 or kh = kha, 7 = ha, sh, gh), never Arabic script.',
            'sections' => ['verb_conjugation', 'plural_forms', 'gender_forms', 'adjective_forms', 'root_and_related', 'example_sentences', 'common_phrases', 'usage_notes'],
            'overrides' => [
                'verb_conjugation' => 'Give one table of Levantine (not MSA) conjugation. Columns: "Person", "Present (b-)", "Bare present (subjunctive)", "Future (رح)", "Past", "Imperative". Rows, in order: ana, inta, inti, huwwe, hiyye, ni7na, into, hinne. Present uses the b- prefix (e.g. بكتب baktob); the bare present drops it (e.g. اكتب ektob) and is the form used after biddi / lazem / fi; future uses رح + bare present; imperative only for inta/inti/into (use "—" elsewhere). Each cell: Arabic script then romanization in parentheses. Then a short text block with the MSA past/present if they differ.',
                'plural_forms' => 'Give the singular and the plural (broken plural where one is used, otherwise sound -iin/-aat plural) as pairs, plus the dual if it is commonly used. Each value: Arabic script then romanization. Add a short text block naming the plural pattern and the MSA plural if it differs.',
                'gender_forms' => 'Give the gender, the masculine and feminine forms (feminine usually with ة -e/-a), the dual where used, and the plural as pairs, each with Arabic script then romanization. Note in a short text block how to tell the gender.',
            ],
        ],
        'msa' => [
            'name' => 'Modern Standard Arabic',
            'lang' => 'ar',
            'aliases' => ['modern standard arabic', 'msa', 'arabic', 'fusha', 'fus7a', 'standard arabic', 'classical arabic'],
            'guidance' => 'Teach Modern Standard Arabic (fuṣḥā). Write Arabic script with the vowel marks that help a learner, and romanize simply and consistently, matching the card\'s own romanization style when it has one.',
            'reading' => 'Write Modern Standard Arabic in Arabic script, adding the vowel marks a learner needs on less common words. Romanize simply and consistently.',
            'chat' => 'Write simple Modern Standard Arabic. Romanized only in the chat alphabet (2 = hamza, 3 = ain, 5 or kh = kha, 7 = ha, sh, gh), never Arabic script.',
            'sections' => ['verb_conjugation', 'plural_forms', 'gender_forms', 'adjective_forms', 'root_and_related', 'example_sentences', 'common_phrases', 'usage_notes'],
            'overrides' => [
                'verb_conjugation' => 'Give one MSA conjugation table. Columns: "Person", "Past", "Present", "Future (سـ)", "Imperative". Rows: ana, anta, anti, huwa, hiya, naḥnu, antum, antunna, hum, hunna (add the duals antumā and humā). Imperative only for second persons ("—" elsewhere). Each cell: Arabic script then romanization in parentheses. Add one short text block naming the verb form (I-X) and the masdar.',
                'plural_forms' => 'Give singular, dual (nominative) and plural (broken or sound) as pairs, each with Arabic script then romanization. Add a short text block naming the plural pattern.',
            ],
        ],
        'spanish' => [
            'name' => 'Spanish',
            'lang' => 'es',
            'aliases' => ['spanish', 'español', 'espanol', 'castellano', 'latin american spanish', 'mexican spanish'],
            'guidance' => 'Teach neutral Latin American Spanish, noting Spain-only usage (vosotros, vocabulary) where relevant. Use an empty string for romanized fields.',
            'reading' => 'Write natural neutral Latin American Spanish. Use an empty string for every romanized field.',
            'chat' => 'Write natural, neutral Latin American Spanish.',
            'sections' => ['verb_conjugation', 'plural_forms', 'gender_forms', 'adjective_forms', 'related_words', 'example_sentences', 'common_phrases', 'usage_notes'],
            'overrides' => [
                'verb_conjugation' => 'Give one table. Columns: "Person", "Present", "Preterite", "Imperfect", "Future", "Present subjunctive". Rows: yo, tú, él/ella/usted, nosotros, vosotros, ellos/ellas/ustedes. Add a short text block for irregular stems or spelling changes only if any.',
            ],
        ],
    ];

    /**
     * Section types available for this card (depends on deck language + card part_of_speech).
     *
     * @return array<string, string> key => human label
     */
    public function sectionTypesFor(Card $card): array
    {
        $language = $this->languageFor($card->deck->language);

        $types = [];
        foreach ($language['sections'] as $type) {
            if ($this->appliesTo(self::SECTIONS[$type], $card->part_of_speech)) {
                $types[$type] = self::SECTIONS[$type]['label'];
            }
        }

        return $types;
    }

    /**
     * Section types shaped for the Learn more chips on the card and review pages.
     *
     * @return list<array{key: string, label: string}>
     */
    public function sectionTypeOptionsFor(Card $card): array
    {
        $types = $this->sectionTypesFor($card);

        return array_map(
            fn (string $key) => ['key' => $key, 'label' => $types[$key]],
            array_keys($types),
        );
    }

    /**
     * Everything the generator needs to prompt for one section, or null when
     * the type isn't offered for this card.
     *
     * @return array{label: string, kinds: list<string>, instructions: string, language: string, guidance: string}|null
     */
    public function promptFor(Card $card, string $type): ?array
    {
        if (! array_key_exists($type, $this->sectionTypesFor($card))) {
            return null;
        }

        $language = $this->languageFor($card->deck->language);
        $section = self::SECTIONS[$type];

        return [
            'label' => $section['label'],
            'kinds' => $section['kinds'],
            'instructions' => $language['overrides'][$type] ?? $section['instructions'],
            'language' => $language['name'] ?? $card->deck->language,
            'guidance' => $language['guidance'],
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
     * LANGUAGES order decides ties: Levantine is listed before MSA's bare "arabic".
     *
     * @return array{name: ?string, lang: ?string, guidance: string, reading: string, chat: string, sections: list<string>, overrides: array<string, string>}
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

    /**
     * @param  array{pos: ?list<string>}  $section
     */
    private function appliesTo(array $section, ?string $partOfSpeech): bool
    {
        // Older cards may hold free text ("Verb"); unknown values offer every section.
        $partOfSpeech = PartOfSpeech::normalize($partOfSpeech);

        return $partOfSpeech === null
            || $section['pos'] === null
            || in_array($partOfSpeech, $section['pos'], true);
    }
}
