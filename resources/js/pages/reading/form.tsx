import { Form, Head, Link } from '@inertiajs/react';
import { ArrowLeft, PenLine, Sparkles } from 'lucide-react';
import { useState } from 'react';
import PassageController from '@/actions/App/Http/Controllers/PassageController';
import PassageGenerateController from '@/actions/App/Http/Controllers/PassageGenerateController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { languageSuggestions } from '@/lib/languages';
import { cn } from '@/lib/utils';
import type { Deck, PassageLevel } from '@/types/models';

type Mode = 'write' | 'generate';

type DeckOption = Pick<Deck, 'id' | 'name' | 'language'>;

type FieldErrors = Record<string, string | undefined>;

const topicIdeas = [
    'Ordering coffee',
    'At the market',
    'Weekend plans',
    'Meeting a friend',
    'Asking for directions',
];

const textareaClass =
    'w-full rounded-xl border-2 border-input bg-transparent px-3 py-2 text-base outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

export default function PassageForm({
    mode: initialMode,
    decks,
    defaultLanguage,
    levels,
    aiEnabled,
}: {
    mode: Mode;
    decks: DeckOption[];
    defaultLanguage: string;
    levels: PassageLevel[];
    aiEnabled: boolean;
}) {
    const [mode, setMode] = useState<Mode>(initialMode);
    const [language, setLanguage] = useState(defaultLanguage);
    const [deckId, setDeckId] = useState('');
    const languageFields = (errors: FieldErrors) => (
        <LanguageAndDeckFields
            decks={decks}
            language={language}
            deckId={deckId}
            errors={errors}
            onLanguageChange={setLanguage}
            onDeckChange={setDeckId}
        />
    );

    return (
        <>
            <Head
                title={
                    mode === 'write' ? 'Write a passage' : 'Generate a passage'
                }
            />

            <div className="mx-auto max-w-2xl space-y-6">
                <Link
                    href={PassageController.index()}
                    className="inline-flex items-center gap-2 rounded-xl font-bold text-muted-foreground hover:text-foreground"
                >
                    <ArrowLeft className="size-5" strokeWidth={3} />
                    Reading
                </Link>

                <div className="space-y-6 sticker p-6 sm:p-8">
                    <div className="flex flex-wrap items-center justify-between gap-4">
                        <h1 className="font-display text-3xl font-extrabold">
                            New passage
                        </h1>
                        <div
                            role="group"
                            aria-label="How to make the passage"
                            className="flex rounded-2xl border-2 border-ink bg-muted p-1"
                        >
                            <ModeButton
                                active={mode === 'write'}
                                onClick={() => setMode('write')}
                            >
                                <PenLine className="size-4" /> Write
                            </ModeButton>
                            <ModeButton
                                active={mode === 'generate'}
                                onClick={() => setMode('generate')}
                            >
                                <Sparkles className="size-4" /> Generate
                            </ModeButton>
                        </div>
                    </div>

                    {mode === 'write' ? (
                        <Form
                            {...PassageController.store.form()}
                            className="space-y-5"
                        >
                            {({ processing, errors }) => (
                                <>
                                    {languageFields(errors)}

                                    <div className="grid gap-2">
                                        <Label htmlFor="title">
                                            Title (optional)
                                        </Label>
                                        <Input
                                            id="title"
                                            name="title"
                                            placeholder="Defaults to the first few words"
                                        />
                                        <InputError message={errors.title} />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="body">Passage</Label>
                                        <textarea
                                            id="body"
                                            name="body"
                                            required
                                            rows={7}
                                            dir="auto"
                                            placeholder="Paste or type the text you want to read"
                                            className={cn(
                                                textareaClass,
                                                'font-display text-xl leading-relaxed',
                                            )}
                                        />
                                        <InputError message={errors.body} />
                                    </div>

                                    <details className="group rounded-2xl border-2 border-dashed border-ink/40 px-4 py-3">
                                        <summary className="cursor-pointer font-bold">
                                            Add your own romanization or
                                            translation
                                        </summary>
                                        <div className="mt-4 grid gap-4">
                                            <div className="grid gap-2">
                                                <Label htmlFor="romanized">
                                                    Romanization
                                                </Label>
                                                <textarea
                                                    id="romanized"
                                                    name="romanized"
                                                    rows={3}
                                                    className={textareaClass}
                                                />
                                                <InputError
                                                    message={errors.romanized}
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label htmlFor="translation">
                                                    Translation
                                                </Label>
                                                <textarea
                                                    id="translation"
                                                    name="translation"
                                                    rows={3}
                                                    className={textareaClass}
                                                />
                                                <InputError
                                                    message={errors.translation}
                                                />
                                            </div>
                                        </div>
                                    </details>

                                    <label
                                        className={cn(
                                            'flex items-start gap-3 rounded-2xl border-2 border-ink bg-sky/15 px-4 py-3',
                                            !aiEnabled && 'opacity-60',
                                        )}
                                    >
                                        <input
                                            type="checkbox"
                                            name="gloss"
                                            value="1"
                                            defaultChecked={aiEnabled}
                                            disabled={!aiEnabled}
                                            className="mt-1 size-5 accent-grape"
                                        />
                                        <span>
                                            <span className="block font-bold">
                                                Gloss with AI
                                            </span>
                                            <span className="text-sm text-muted-foreground">
                                                {aiEnabled
                                                    ? 'Romanize and translate every word so you can tap it. Takes a few seconds.'
                                                    : 'Add ANTHROPIC_API_KEY to .env to gloss passages. Words that are already cards still show their meaning.'}
                                            </span>
                                        </span>
                                    </label>

                                    <div className="flex flex-wrap gap-3 pt-2">
                                        <Button size="lg" disabled={processing}>
                                            {processing && <Spinner />}
                                            {processing
                                                ? 'Saving…'
                                                : 'Save passage'}
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>
                    ) : (
                        <GenerateForm
                            levels={levels}
                            aiEnabled={aiEnabled}
                            languageFields={languageFields}
                        />
                    )}
                </div>
            </div>
        </>
    );
}

function GenerateForm({
    levels,
    aiEnabled,
    languageFields,
}: {
    levels: PassageLevel[];
    aiEnabled: boolean;
    languageFields: (errors: FieldErrors) => React.ReactNode;
}) {
    const [topic, setTopic] = useState('');

    return (
        <Form {...PassageGenerateController.form()} className="space-y-5">
            {({ processing, errors }) => (
                <>
                    {!aiEnabled && (
                        <p className="rounded-2xl border-2 border-ink bg-secondary px-4 py-3 font-semibold text-secondary-foreground">
                            AI generation is switched off. Add{' '}
                            <code className="font-mono">ANTHROPIC_API_KEY</code>{' '}
                            to <code className="font-mono">.env</code> to
                            generate passages.
                        </p>
                    )}

                    {languageFields(errors)}

                    <div className="grid gap-2">
                        <Label htmlFor="topic">Topic</Label>
                        <Input
                            id="topic"
                            name="topic"
                            required
                            value={topic}
                            onChange={(event) => setTopic(event.target.value)}
                            placeholder="What should it be about?"
                        />
                        <div className="flex flex-wrap gap-2 pt-1">
                            {topicIdeas.map((idea) => (
                                <button
                                    key={idea}
                                    type="button"
                                    onClick={() => setTopic(idea)}
                                    className="rounded-full border-2 border-ink bg-card px-3 py-1 text-sm font-bold hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                                >
                                    {idea}
                                </button>
                            ))}
                        </div>
                        <InputError message={errors.topic} />
                    </div>

                    <fieldset className="grid gap-2">
                        <legend className="mb-2 text-sm font-medium">
                            Level
                        </legend>
                        <div className="flex flex-wrap gap-3">
                            {levels.map((level, index) => (
                                <label key={level} className="cursor-pointer">
                                    <input
                                        type="radio"
                                        name="level"
                                        value={level}
                                        defaultChecked={index === 0}
                                        className="peer sr-only"
                                    />
                                    <span className="inline-block rounded-2xl border-2 border-ink bg-card px-4 py-2 font-bold capitalize shadow-pop-sm peer-checked:bg-grape peer-checked:text-white peer-focus-visible:ring-[3px] peer-focus-visible:ring-ring/50">
                                        {level}
                                    </span>
                                </label>
                            ))}
                        </div>
                        <InputError message={errors.level} />
                    </fieldset>

                    <p className="text-sm text-muted-foreground">
                        The AI builds on the words in your decks for this
                        language and adds 5 to 8 new ones.
                    </p>

                    {errors.generation && (
                        <div
                            role="alert"
                            className="rounded-2xl border-2 border-ink bg-coral/20 px-4 py-3 font-semibold"
                        >
                            Oops! {errors.generation}
                        </div>
                    )}

                    {processing && (
                        <div
                            role="status"
                            className="flex items-center gap-3 rounded-2xl border-2 border-ink bg-sunny/30 px-4 py-3"
                        >
                            <Spinner className="size-6" />
                            <span className="font-display text-lg font-bold">
                                Writing your passage… this can take up to a
                                minute.
                            </span>
                        </div>
                    )}

                    <div className="flex flex-wrap gap-3 pt-2">
                        <Button size="lg" disabled={!aiEnabled || processing}>
                            {processing ? <Spinner /> : <Sparkles />}
                            {processing ? 'Generating…' : 'Generate passage'}
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}

/**
 * Language and optional deck, shared by both forms. Picking a deck sets the
 * language too: the server only accepts a deck in the passage language.
 */
function LanguageAndDeckFields({
    decks,
    language,
    deckId,
    errors,
    onLanguageChange,
    onDeckChange,
}: {
    decks: DeckOption[];
    language: string;
    deckId: string;
    errors: FieldErrors;
    onLanguageChange: (language: string) => void;
    onDeckChange: (deckId: string) => void;
}) {
    const pickDeck = (id: string) => {
        onDeckChange(id);
        const deck = decks.find((candidate) => String(candidate.id) === id);

        if (deck) {
            onLanguageChange(deck.language);
        }
    };

    return (
        <div className="grid gap-5 sm:grid-cols-2">
            <div className="grid content-start gap-2">
                <Label htmlFor="language">Language</Label>
                <Input
                    id="language"
                    name="language"
                    required
                    list="language-suggestions"
                    value={language}
                    onChange={(event) => onLanguageChange(event.target.value)}
                />
                <datalist id="language-suggestions">
                    {languageSuggestions.map((suggestion) => (
                        <option key={suggestion} value={suggestion} />
                    ))}
                </datalist>
                <InputError message={errors.language} />
            </div>

            <div className="grid content-start gap-2">
                <Label htmlFor="deck_id">Deck (optional)</Label>
                <select
                    id="deck_id"
                    name="deck_id"
                    value={deckId}
                    onChange={(event) => pickDeck(event.target.value)}
                    className={cn(textareaClass, 'h-10 py-0')}
                >
                    <option value="">Any deck in this language</option>
                    {decks.map((deck) => (
                        <option key={deck.id} value={deck.id}>
                            {deck.name} ({deck.language})
                        </option>
                    ))}
                </select>
                <InputError message={errors.deck_id} />
            </div>
        </div>
    );
}

function ModeButton({
    active,
    onClick,
    children,
}: {
    active: boolean;
    onClick: () => void;
    children: React.ReactNode;
}) {
    return (
        <button
            type="button"
            aria-pressed={active}
            onClick={onClick}
            className={cn(
                'inline-flex items-center gap-1.5 rounded-xl px-3 py-1.5 font-bold focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none',
                active
                    ? 'border-2 border-ink bg-card shadow-pop-sm'
                    : 'border-2 border-transparent text-muted-foreground hover:text-foreground',
            )}
        >
            {children}
        </button>
    );
}
