<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\AddCards;
use App\Mcp\Tools\AddPassageWord;
use App\Mcp\Tools\CreateDeck;
use App\Mcp\Tools\CreatePassage;
use App\Mcp\Tools\DeckStats;
use App\Mcp\Tools\DeleteCard;
use App\Mcp\Tools\GenerateGuide;
use App\Mcp\Tools\GeneratePassage;
use App\Mcp\Tools\GetCard;
use App\Mcp\Tools\GetDueCards;
use App\Mcp\Tools\GetDueLetters;
use App\Mcp\Tools\GetPassage;
use App\Mcp\Tools\GlossPassage;
use App\Mcp\Tools\ImportCsv;
use App\Mcp\Tools\ListDecks;
use App\Mcp\Tools\ListPassages;
use App\Mcp\Tools\ListScript;
use App\Mcp\Tools\MarkPassageRead;
use App\Mcp\Tools\SearchCards;
use App\Mcp\Tools\SubmitLetterReview;
use App\Mcp\Tools\SubmitReview;
use App\Mcp\Tools\UpdateCard;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Language Learner')]
#[Version('1.0.0')]
#[Instructions(<<<'TEXT'
Language Learner is the user's personal, language-agnostic vocabulary flashcard app (Anki-style) with spaced-repetition scheduling by an RWKV memory model (word cards and letter-quiz items share one review history).
Data model: decks (one target language each) contain cards (word, optional romanized/reading, translation, optional part of speech). Cards can have one AI-generated reference guide (grammar tables for the part of speech, root or word family, example sentences, usage notes). Reading passages belong to the user, have a language, and are split into word tokens matched against the user's cards.

Typical flows:
- Orient: list-decks shows every deck with card counts and what is due now.
- Add vocabulary: add-cards for a handful of words (duplicates are skipped), or import-csv for bulk lists (columns: word,romanized,translation,part_of_speech). create-deck first if no suitable deck exists.
- Study session: get-due-cards, show the user one card's word (hide the translation), let them answer, judge it, then submit-review with again/hard/good/easy (add duration_ms if you timed the answer). Repeat; fetch more due cards when you run out.
- Look up / fix: search-cards to find cards, get-card for full detail, update-card to correct, delete-card to remove (permanent; confirm with the user first).
- Enrich: get-card returns the card's `guide` (markdown, or null); generate-guide creates or regenerates it (calls an AI model, may take a few seconds).
- Progress: deck-stats.
- Letter quiz (Arabic first): list-script shows the alphabet and extra reading signs with the user's progress. get-due-letters returns due letters (mode mixed or letters; both are letters only) with a multiple-choice prompt and rating intervals. Hide correct_key and reveal until the user answers, then submit-letter-review (again/hard/good/easy). New items may have a null id; pass language plus item_key in that case.
- Reading: list-passages shows the user's passages. generate-passage writes a short graded passage built on the user's own cards (takes several seconds), or create-passage saves a text you or the user wrote (gloss: true, or gloss-passage later, adds per-word meanings). The user reads it in the app's Reading page; you can also get-passage and walk them through it. When they want to keep a word, add-passage-word puts it in a deck of the same language (duplicates are skipped). mark-passage-read when they finish.
All IDs are integers. Never invent IDs; look them up first.
TEXT)]
class LanguageLearnerServer extends Server
{
    protected array $tools = [
        ListDecks::class,
        CreateDeck::class,
        SearchCards::class,
        AddCards::class,
        UpdateCard::class,
        DeleteCard::class,
        ImportCsv::class,
        GetDueCards::class,
        SubmitReview::class,
        GenerateGuide::class,
        GetCard::class,
        DeckStats::class,
        ListScript::class,
        GetDueLetters::class,
        SubmitLetterReview::class,
        ListPassages::class,
        CreatePassage::class,
        GeneratePassage::class,
        GetPassage::class,
        GlossPassage::class,
        AddPassageWord::class,
        MarkPassageRead::class,
    ];
}
