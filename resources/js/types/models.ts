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

export type LetterItemType = 'letter';

export type LetterItem = {
    key: string;
    type: LetterItemType;
    glyph: string;
    name: string | null;
    name_romanized: string | null;
    sound: string | null;
    forms: LetterForms | null;
    connects: boolean | null;
    note: string | null;
    state: ScriptItemState | null;
};

export type LetterQuizChoice = {
    key: string;
    label: string;
};

export type LetterQuizPrompt = {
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
    };
};

/** Whether the RWKV scheduler sidecar answered, and how many items still hold a fallback interval. */
export type SchedulingStatus = {
    online: boolean;
    waiting: number;
};

export type PassageLevel = 'beginner' | 'intermediate';

export type PassageSource = 'manual' | 'generated';

/** A card in the user's decks that a passage word matches. */
export type PassageCard = Pick<
    Card,
    'id' | 'deck_id' | 'word' | 'romanized' | 'translation'
>;

/** One tappable piece of a passage (see App\Services\Reading\PassageTokenizer). */
export type PassageToken =
    | {
          kind: 'word';
          text: string;
          romanized: string;
          translation: string;
          is_new: boolean;
          card: PassageCard | null;
      }
    | { kind: 'punct' | 'break'; text: string };

export type PassageSummary = {
    id: number;
    title: string;
    language: string;
    deck_id: number | null;
    source: PassageSource;
    level: PassageLevel | null;
    excerpt: string;
    word_count: number;
    unknown_word_count: number;
    read_at: string | null;
    created_at: string;
};

export type Passage = PassageSummary & {
    topic: string | null;
    body: string;
    romanized: string | null;
    translation: string | null;
    model: string | null;
    lang: string | null;
    needs_gloss: boolean;
    tokens: PassageToken[];
};

export type CreditPurchase = {
    id: number;
    description: string;
    amount: number;
    created_at: string | null;
};

export type CreditEarning = CreditPurchase & {
    recall_before: number | null;
};

export type ChatLevel = 'beginner' | 'intermediate';

export type ChatSummary = {
    id: number;
    title: string;
    language: string;
    level: ChatLevel;
    updated_at: string | null;
    excerpt: string;
    message_count: number;
};

export type ChatMessage = {
    id: number;
    role: 'user' | 'assistant';
    content: string;
};

export type ChatSession = Omit<ChatSummary, 'excerpt' | 'message_count'> & {
    setting: string;
    user_role: string;
    partner_role: string;
    scenario: ChatMessage[];
    tutor: ChatMessage[];
};

/** Nav sync counts from ClientSync::badge(); null when sync is off. */
export type SyncBadge = {
    to_push: number;
    to_pull: number;
    conflicts: number;
    last_error: string | null;
};
