<?php

namespace App\Services\Script;

use App\Services\Generation\LanguageRegistry;

/**
 * Which writing-system drills a language offers. Adding a script is one entry
 * here, after the language itself is listed in LanguageRegistry.
 *
 * @phpstan-type LetterForms array{isolated: string, initial: string, medial: string, final: string}
 * @phpstan-type ScriptItem array{
 *     key: string,
 *     type: 'letter'|'letter-forms'|'haraka'|'word',
 *     glyph: string,
 *     name: ?string,
 *     name_romanized: ?string,
 *     sound: ?string,
 *     choice_label: ?string,
 *     translation: ?string,
 *     romanized: ?string,
 *     forms: ?LetterForms,
 *     connects: ?bool,
 *     note: ?string,
 *     depends_on: list<string>
 * }
 * @phpstan-type Script array{key: string, name: string, lang: string, items: list<ScriptItem>}
 */
class ScriptRegistry
{
    public function __construct(private LanguageRegistry $languages) {}

    /**
     * @return Script|null
     */
    public function forLanguage(string $deckLanguage): ?array
    {
        $key = $this->languages->keyFor($deckLanguage);

        return $key === null ? null : $this->forKey($key);
    }

    /**
     * @return Script|null
     */
    public function forKey(string $languageKey): ?array
    {
        if ($languageKey !== 'levantine-arabic' && $languageKey !== 'msa') {
            return null;
        }

        $name = $languageKey === 'msa' ? 'Modern Standard Arabic' : 'Levantine Arabic';

        return [
            'key' => $languageKey,
            'name' => $name,
            'lang' => 'ar',
            'items' => ArabicScript::items(),
        ];
    }

    /**
     * @return ScriptItem|null
     */
    public function item(string $languageKey, string $itemKey): ?array
    {
        foreach ($this->items($languageKey) as $item) {
            if ($item['key'] === $itemKey) {
                return $item;
            }
        }

        return null;
    }

    /**
     * @param  list<string>|null  $types
     * @return list<ScriptItem>
     */
    public function items(string $languageKey, ?array $types = null): array
    {
        $script = $this->forKey($languageKey);
        if ($script === null) {
            return [];
        }

        if ($types === null) {
            return $script['items'];
        }

        return array_values(array_filter(
            $script['items'],
            fn (array $item) => in_array($item['type'], $types, true),
        ));
    }

    /**
     * Item keys in curriculum order: letters, extra signs, harakat, forms, words.
     *
     * @param  list<string>|null  $types
     * @return list<string>
     */
    public function curriculumKeys(string $languageKey, ?array $types = null): array
    {
        return array_map(fn (array $item) => $item['key'], $this->items($languageKey, $types));
    }
}
