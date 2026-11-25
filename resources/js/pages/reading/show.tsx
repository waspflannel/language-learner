import { Form, Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowLeft,
    BookOpenCheck,
    Check,
    Plus,
    Sparkles,
    Trash2,
    X,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import PassageController from '@/actions/App/Http/Controllers/PassageController';
import PassageGlossController from '@/actions/App/Http/Controllers/PassageGlossController';
import PassageReadController from '@/actions/App/Http/Controllers/PassageReadController';
import PassageWordController from '@/actions/App/Http/Controllers/PassageWordController';
import { ConfirmDelete } from '@/components/deck-confirm-delete';
import InputError from '@/components/input-error';
import { PassageText } from '@/components/passage-text';
import { TargetText } from '@/components/target-text';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';
import { create as createDeck } from '@/routes/decks';
import { show as showCard } from '@/routes/cards';
import type { Deck, Passage, PassageToken } from '@/types/models';

type WordToken = Extract<PassageToken, { kind: 'word' }>;

type DeckOption = Pick<Deck, 'id' | 'name'>;

const partsOfSpeech = [
    'noun',
    'verb',
    'adjective',
    'adverb',
    'phrase',
    'other',
];

const fieldClass =
    'h-10 w-full rounded-xl border-2 border-input bg-transparent px-3 text-base outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

export default function ReadingShow({
    passage,
    decks,
    aiEnabled,
}: {
    passage: Passage;
    decks: DeckOption[];
    aiEnabled: boolean;
}) {
    const generationError = usePage().props.errors.generation;
    const [showRomanized, setShowRomanized] = useState(false);
    const [showTranslation, setShowTranslation] = useState(false);
    const [selectedIndex, setSelectedIndex] = useState<number | null>(null);

    const selectedToken =
        selectedIndex === null ? null : passage.tokens[selectedIndex];
    const selectedWord = selectedToken?.kind === 'word' ? selectedToken : null;
    const hasWordRomanization = passage.tokens.some(
        (token) => token.kind === 'word' && token.romanized !== '',
    );

    useEffect(() => {
        const closeOnEscape = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                setSelectedIndex(null);
            }
        };
        window.addEventListener('keydown', closeOnEscape);

        return () => window.removeEventListener('keydown', closeOnEscape);
    }, []);

    return (
        <>
            <Head title={passage.title} />

            <div
                className={cn(
                    'mx-auto max-w-2xl space-y-6',
                    selectedWord && 'pb-80',
                )}
            >
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <Link
                        href={PassageController.index()}
                        className="inline-flex items-center gap-2 rounded-xl font-bold text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft className="size-5" strokeWidth={3} />
                        Reading
                    </Link>
                    <div className="flex gap-2">
                        <TogglePill
                            pressed={showRomanized}
                            onClick={() => setShowRomanized(!showRomanized)}
                        >
                            Romanization
                        </TogglePill>
                        <TogglePill
                            pressed={showTranslation}
                            onClick={() => setShowTranslation(!showTranslation)}
                        >
                            Translation
                        </TogglePill>
                    </div>
                </div>

                <header className="space-y-1">
                    <TargetText
                        as="h1"
                        lang={passage.lang ?? undefined}
                        className="text-3xl font-extrabold break-words sm:text-4xl"
                    >
                        {passage.title}
                    </TargetText>
                    <p className="text-sm text-muted-foreground">
                        {[
                            passage.language,
                            passage.source === 'generated'
                                ? 'Generated'
                                : 'Written',
                            passage.level,
                            passage.topic,
                        ]
                            .filter(Boolean)
                            .join(' · ')}
                    </p>
                </header>

                <section className="space-y-5 sticker px-5 py-6 sm:px-8 sm:py-8">
                    <PassageText
                        tokens={passage.tokens}
                        lang={passage.lang}
                        showRomanized={showRomanized && hasWordRomanization}
                        selectedIndex={selectedIndex}
                        onSelect={(index) =>
                            setSelectedIndex(
                                index === selectedIndex ? null : index,
                            )
                        }
                    />
                    {showRomanized &&
                        !hasWordRomanization &&
                        passage.romanized && (
                            <p className="text-lg whitespace-pre-line text-muted-foreground italic">
                                {passage.romanized}
                            </p>
                        )}
                    <Legend />
                </section>

                {showTranslation && (
                    <section className="space-y-1 rounded-3xl border-[3px] border-ink bg-sky/15 px-5 py-4">
                        <h2 className="text-sm font-extrabold text-muted-foreground">
                            Translation
                        </h2>
                        <p className="text-lg whitespace-pre-line">
                            {passage.translation ??
                                'No translation yet. Gloss it with AI to get one.'}
                        </p>
                    </section>
                )}

                {generationError && (
                    <div
                        role="alert"
                        className="rounded-2xl border-2 border-ink bg-coral/20 px-4 py-3 font-semibold"
                    >
                        Oops! {generationError}
                    </div>
                )}

                {passage.needs_gloss && (
                    <GlossPrompt passage={passage} aiEnabled={aiEnabled} />
                )}

                <div className="flex flex-wrap items-center justify-between gap-3">
                    {passage.read_at ? (
                        <span className="inline-flex items-center gap-2 rounded-2xl border-2 border-ink bg-mint px-4 py-2 font-display text-lg font-extrabold text-ink">
                            <Check className="size-5" strokeWidth={3} />
                            Read on{' '}
                            {new Date(passage.read_at).toLocaleDateString()}
                        </span>
                    ) : (
                        <Form
                            {...PassageReadController.form(passage.id)}
                            options={{ preserveScroll: true }}
                        >
                            {({ processing }) => (
                                <Button size="lg" disabled={processing}>
                                    <BookOpenCheck /> Mark as read
                                </Button>
                            )}
                        </Form>
                    )}

                    <ConfirmDelete
                        title="Delete this passage?"
                        description="The passage goes away. Cards you added from it stay in their decks."
                        form={PassageController.destroy.form(passage.id)}
                    >
                        <Button variant="outline">
                            <Trash2 /> Delete
                        </Button>
                    </ConfirmDelete>
                </div>
            </div>

            {selectedWord && selectedIndex !== null && (
                <WordPanel
                    key={selectedIndex}
                    passage={passage}
                    token={selectedWord}
                    decks={decks}
                    onClose={() => setSelectedIndex(null)}
                />
            )}
        </>
    );
}

function TogglePill({
    pressed,
    onClick,
    children,
}: {
    pressed: boolean;
    onClick: () => void;
    children: React.ReactNode;
}) {
    return (
        <button
            type="button"
            aria-pressed={pressed}
            onClick={onClick}
            className={cn(
                'rounded-full border-2 border-ink px-3 py-1.5 text-sm font-bold shadow-pop-sm transition-transform focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none active:translate-x-[2px] active:translate-y-[2px] active:shadow-none',
                pressed ? 'bg-grape text-white' : 'bg-card hover:bg-accent',
            )}
        >
            {children}
        </button>
    );
}

function Legend() {
    return (
        <p className="flex flex-wrap gap-x-5 gap-y-1 border-t-2 border-dashed border-ink/20 pt-3 text-sm text-muted-foreground">
            <span>Tap any word for its meaning.</span>
            <span className="whitespace-nowrap">
                <span className="underline decoration-mint decoration-[3px] underline-offset-4">
                    underlined
                </span>{' '}
                = already a card
            </span>
            <span className="whitespace-nowrap">
                <span className="rounded bg-sunny/45 px-1">highlighted</span> =
                new in this passage
            </span>
        </p>
    );
}

function GlossPrompt({
    passage,
    aiEnabled,
}: {
    passage: Passage;
    aiEnabled: boolean;
}) {
    if (!aiEnabled) {
        return (
            <p className="rounded-2xl border-2 border-ink bg-secondary px-4 py-3 font-semibold text-secondary-foreground">
                Some words have no meaning yet. Add{' '}
                <code className="font-mono">ANTHROPIC_API_KEY</code> to{' '}
                <code className="font-mono">.env</code> to gloss them with AI,
                or type a meaning when you add a word to a deck.
            </p>
        );
    }

    return (
        <Form
            {...PassageGlossController.form(passage.id)}
            options={{ preserveScroll: true }}
            className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border-2 border-ink bg-sunny/25 px-4 py-3"
        >
            {({ processing }) => (
                <>
                    <span className="font-semibold">
                        {processing
                            ? 'Romanizing and translating every word…'
                            : 'Some words have no meaning yet.'}
                    </span>
                    <Button variant="secondary" disabled={processing}>
                        {processing ? <Spinner /> : <Sparkles />}
                        {processing ? 'Glossing…' : 'Gloss with AI'}
                    </Button>
                </>
            )}
        </Form>
    );
}

function WordPanel({
    passage,
    token,
    decks,
    onClose,
}: {
    passage: Passage;
    token: WordToken;
    decks: DeckOption[];
    onClose: () => void;
}) {
    const [adding, setAdding] = useState(false);
    const meaning = token.translation || token.card?.translation || '';
    const romanized = token.romanized || token.card?.romanized || '';
    const cardDeck = decks.find((deck) => deck.id === token.card?.deck_id);
    const defaultDeckId =
        decks.find((deck) => deck.id === passage.deck_id)?.id ?? decks[0]?.id;

    return (
        <div className="fixed inset-x-0 bottom-0 z-40 px-3 pb-3 sm:px-4 sm:pb-6">
            <section
                aria-label={`Word: ${token.text}`}
                className="mx-auto max-h-[70vh] max-w-2xl overflow-y-auto sticker p-5 motion-safe:animate-in motion-safe:fade-in-0 motion-safe:slide-in-from-bottom-4"
            >
                <div className="flex items-start justify-between gap-3">
                    <div className="min-w-0 space-y-1">
                        <TargetText
                            as="p"
                            lang={passage.lang ?? undefined}
                            className="text-4xl font-extrabold break-words"
                        >
                            {token.text}
                        </TargetText>
                        {romanized && (
                            <p className="text-lg text-muted-foreground italic">
                                {romanized}
                            </p>
                        )}
                        <p className="text-xl font-bold">
                            {meaning || (
                                <span className="text-muted-foreground">
                                    No meaning yet
                                </span>
                            )}
                        </p>
                        {token.card && token.card.translation !== meaning && (
                            <p className="text-sm text-muted-foreground">
                                Your card says: {token.card.translation}
                            </p>
                        )}
                    </div>
                    <Button
                        variant="ghost"
                        size="icon"
                        onClick={onClose}
                        aria-label="Close"
                    >
                        <X />
                    </Button>
                </div>

                <div className="mt-4 flex flex-wrap items-center gap-2">
                    {token.card ? (
                        <Link
                            href={showCard(token.card.id).url}
                            className="inline-flex items-center gap-1.5 rounded-full border-2 border-ink bg-mint px-3 py-1 text-sm font-extrabold text-ink"
                        >
                            <Check className="size-4" strokeWidth={3} />
                            In {cardDeck?.name ?? 'your decks'}
                        </Link>
                    ) : (
                        !adding && (
                            <Button onClick={() => setAdding(true)}>
                                <Plus /> Add to a deck
                            </Button>
                        )
                    )}
                    {token.is_new && (
                        <span className="rounded-full border-2 border-ink bg-sunny px-3 py-1 text-sm font-extrabold text-ink">
                            New word
                        </span>
                    )}
                </div>

                {adding &&
                    (decks.length === 0 ? (
                        <p className="mt-4 rounded-2xl border-2 border-ink bg-secondary px-4 py-3 font-semibold text-secondary-foreground">
                            You have no {passage.language} deck yet.{' '}
                            <Link
                                href={createDeck().url}
                                className="underline underline-offset-4"
                            >
                                Make one
                            </Link>{' '}
                            and come back.
                        </p>
                    ) : (
                        <Form
                            {...PassageWordController.store.form(passage.id)}
                            options={{ preserveScroll: true }}
                            onSuccess={onClose}
                            className="mt-4 grid gap-3 sm:grid-cols-2"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="word-deck">Deck</Label>
                                        <select
                                            id="word-deck"
                                            name="deck_id"
                                            defaultValue={defaultDeckId}
                                            className={fieldClass}
                                        >
                                            {decks.map((deck) => (
                                                <option
                                                    key={deck.id}
                                                    value={deck.id}
                                                >
                                                    {deck.name}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError message={errors.deck_id} />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="word-word">Word</Label>
                                        <Input
                                            id="word-word"
                                            name="word"
                                            dir="auto"
                                            lang={passage.lang ?? undefined}
                                            required
                                            defaultValue={token.text}
                                            className="font-display text-lg"
                                        />
                                        <InputError message={errors.word} />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="word-romanized">
                                            Romanized
                                        </Label>
                                        <Input
                                            id="word-romanized"
                                            name="romanized"
                                            defaultValue={romanized}
                                        />
                                        <InputError
                                            message={errors.romanized}
                                        />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="word-translation">
                                            Meaning
                                        </Label>
                                        <Input
                                            id="word-translation"
                                            name="translation"
                                            required
                                            autoFocus={meaning === ''}
                                            defaultValue={meaning}
                                        />
                                        <InputError
                                            message={errors.translation}
                                        />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="word-pos">
                                            Part of speech
                                        </Label>
                                        <select
                                            id="word-pos"
                                            name="part_of_speech"
                                            defaultValue=""
                                            className={fieldClass}
                                        >
                                            <option value="">Not sure</option>
                                            {partsOfSpeech.map((part) => (
                                                <option key={part} value={part}>
                                                    {part}
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                    <div className="flex items-end gap-2">
                                        <Button disabled={processing}>
                                            {processing ? (
                                                <Spinner />
                                            ) : (
                                                <Plus />
                                            )}
                                            Add card
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            onClick={() => setAdding(false)}
                                        >
                                            Cancel
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>
                    ))}
            </section>
        </div>
    );
}
