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
