// Shapes of the flashcard models as they arrive in Inertia props.

export type Deck = {
    id: number;
    name: string;
    language: string;
    description: string | null;
    new_cards_per_day: number;
    created_at: string;
    updated_at: string;
};

/** 0 new, 1 learning, 2 review, 3 relearning (mirrors App\Enums\CardState). */
export type CardState = 0 | 1 | 2 | 3;

/** 1 again, 2 hard, 3 good, 4 easy (mirrors App\Enums\Rating). */
export type Rating = 1 | 2 | 3 | 4;

export type Card = {
    id: number;
    deck_id: number;
    word: string;
    romanized: string | null;
    translation: string;
    part_of_speech: string | null;
    state: CardState;
    due_at: string | null;
    last_reviewed_at: string | null;
    reps: number;
    lapses: number;
    created_at: string;
    updated_at: string;
};

export type GeneratedSection = {
    id: number;
    card_id: number;
    type: string;
    content: Record<string, unknown>;
    rendered: string;
    model: string;
    created_at: string;
    updated_at: string;
};

/** A section the user can generate for a card (from the language registry). */
export type SectionType = {
    key: string;
    label: string;
};

export type LetterForms = {
    isolated: string;
    initial: string;
    medial: string;
    final: string;
};

/** 0 new, 1 learning, 2 review, 3 relearning (same as CardState). */
export type ScriptItemState = 0 | 1 | 2 | 3;

export type LetterItemType = 'letter' | 'letter-forms' | 'haraka' | 'word';

export type LetterItem = {
    key: string;
    type: LetterItemType;
    glyph: string;
    name: string | null;
    name_romanized: string | null;
    sound: string | null;
    translation: string | null;
    romanized: string | null;
    forms: LetterForms | null;
    connects: boolean | null;
    note: string | null;
    unlocked: boolean;
    state: ScriptItemState | null;
};

export type LetterCounts = { new: number; learning: number; review: number };

export type LetterQuizMode = 'mixed' | 'letters' | 'forms' | 'marks' | 'words';

export type LetterQuizChoice = {
    key: string;
    label: string;
};

export type LetterQuizPrompt = {
    review: {
        id: number;
        item_key: string;
        type: LetterItemType;
        reps: number;
    };
    question: string;
    stem: string;
    forms: LetterForms | null;
    connects: boolean | null;
    note: string | null;
    choices: LetterQuizChoice[];
    correct_key: string;
    reveal: {
        name: string | null;
        name_romanized: string | null;
        sound: string | null;
        translation: string | null;
        romanized: string | null;
    };
};

/** Whether the RWKV scheduler sidecar answered, and how many items still hold a fallback interval. */
export type SchedulingStatus = {
    online: boolean;
    waiting: number;
};
