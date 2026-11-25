<?php

namespace App\Enums;

enum PartOfSpeech: string
{
    case Noun = 'noun';
    case Verb = 'verb';
    case Adjective = 'adjective';
    case Adverb = 'adverb';
    case Phrase = 'phrase';
    case Other = 'other';

    /** Abbreviations people actually type in CSVs and chat. */
    private const ALIASES = [
        'n' => 'noun',
        'v' => 'verb',
        'vb' => 'verb',
        'adj' => 'adjective',
        'adv' => 'adverb',
        'phr' => 'phrase',
        'expression' => 'phrase',
        'idiom' => 'phrase',
    ];

    /**
     * Canonical value for free-text input ("Verb", "adj.", " n "), or null when empty or unknown.
     */
    public static function normalize(?string $value): ?string
    {
        $key = rtrim(mb_strtolower(trim($value ?? '')), '.');

        return self::tryFrom(self::ALIASES[$key] ?? $key)?->value;
    }
}
