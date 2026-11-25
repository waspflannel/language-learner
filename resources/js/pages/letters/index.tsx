import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { LetterFormStrip } from '@/components/letter-forms';
import { TargetText } from '@/components/target-text';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import type { LetterCounts, LetterItem, LetterQuizMode } from '@/types/models';

const MODE_LABELS: Record<LetterQuizMode, string> = {
    mixed: 'Mixed',
    letters: 'Letters',
    forms: 'Forms',
    marks: 'Marks',
    words: 'Words',
};

const STATE_COLORS: Record<number, string> = {
    0: 'bg-sky',
    1: 'bg-coral',
    2: 'bg-mint',
    3: 'bg-sunny',
};

type Props = {
    language: string | null;
    languageKey: string | null;
    languages: string[];
    items: LetterItem[];
    counts: LetterCounts;
    modes: LetterQuizMode[];
};

export default function LettersIndex({
    language,
    languages,
    items,
    counts,
    modes,
}: Props) {
    const letters = items.filter((item) => item.type === 'letter');
    const marks = items.filter((item) => item.type === 'haraka');
    const words = items.filter((item) => item.type === 'word');
    const alphabet = letters.filter(
        (item) =>
            item.key.startsWith('letter:') &&
            ![
                'letter:taa-marbuta',
                'letter:alif-maqsura',
                'letter:hamza',
                'letter:hamza-seats',
            ].includes(item.key),
    );
    const extras = letters.filter((item) =>
        [
            'letter:taa-marbuta',
            'letter:alif-maqsura',
            'letter:hamza',
            'letter:hamza-seats',
        ].includes(item.key),
    );

    const [selectedKey, setSelectedKey] = useState<string | null>(
        alphabet[0]?.key ?? letters[0]?.key ?? null,
    );
    const selected = items.find((item) => item.key === selectedKey) ?? null;

    return (
        <>
            <Head title="Letters" />

            <div className="mb-8 flex flex-wrap items-end justify-between gap-4">
                <div className="space-y-2">
                    <h1 className="font-display text-3xl font-extrabold">
                        Letters
                    </h1>
                    {languages.length > 1 && language && (
                        <label className="flex items-center gap-2 text-sm font-semibold">
                            <span className="text-muted-foreground">
                                Language
                            </span>
                            <select
                                className="rounded-xl border-2 border-ink bg-card px-3 py-1.5 font-bold shadow-pop-sm"
                                value={language}
                                onChange={(event) =>
                                    router.get(
                                        '/letters',
                                        { language: event.target.value },
                                        { preserveState: false },
                                    )
                                }
                            >
                                {languages.map((label) => (
                                    <option key={label} value={label}>
                                        {label}
                                    </option>
                                ))}
                            </select>
                        </label>
                    )}
                    {languages.length === 1 && language && (
                        <p className="text-sm font-semibold text-muted-foreground">
                            {language}
                        </p>
                    )}
                </div>
                <CountPills counts={counts} />
            </div>

            {language === null ? (
                <div className="mx-auto max-w-md space-y-3 sticker p-8 text-center">
                    <h2 className="font-display text-2xl font-extrabold">
                        Letter quizzes are ready for Arabic first
                    </h2>
                    <p className="text-muted-foreground">
                        This drill teaches the Arabic letters, their shapes, and
                        short vowelled words. Other scripts can be added later.
                    </p>
                </div>
            ) : (
                <div className="space-y-10">
                    <div className="flex flex-col gap-3 sticker p-5 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between">
                        <p className="font-semibold text-muted-foreground">
                            Review due letters, or drill one skill at a time.
                        </p>
                        <div className="flex flex-wrap gap-2">
                            {modes.map((mode) => (
                                <Button
                                    key={mode}
                                    asChild
                                    size="lg"
                                    variant={
                                        mode === 'mixed' ? 'default' : 'outline'
                                    }
                                >
                                    <Link
                                        href={`/letters/quiz?language=${encodeURIComponent(language)}&mode=${mode}`}
                                    >
                                        {MODE_LABELS[mode]}
                                    </Link>
                                </Button>
                            ))}
                        </div>
                    </div>

                    {selected && selected.forms && (
                        <section className="sticker p-6">
                            <div className="mb-6 flex flex-wrap items-end justify-between gap-3">
                                <div>
                                    <TargetText
                                        as="h2"
                                        lang="ar"
                                        className="text-6xl leading-none font-extrabold"
                                    >
                                        {selected.forms.isolated}
                                    </TargetText>
                                    <p className="mt-2 font-display text-xl font-extrabold">
                                        {selected.name_romanized}
                                        {selected.name ? (
                                            <>
                                                {' '}
                                                <TargetText>
                                                    ({selected.name})
                                                </TargetText>
                                            </>
                                        ) : null}
                                    </p>
                                    {selected.sound && (
                                        <p className="font-semibold">
                                            Sound: {selected.sound}
                                        </p>
                                    )}
                                </div>
                                <StateKey />
                            </div>
                            <LetterFormStrip
                                forms={selected.forms}
                                connects={selected.connects}
                                size="lg"
                            />
                            {selected.note && (
                                <p className="mt-4 text-sm font-semibold text-muted-foreground">
                                    {selected.note}
                                </p>
                            )}
                        </section>
                    )}

                    <Section title="The alphabet">
                        <div className="grid grid-cols-4 gap-3 sm:grid-cols-7">
                            {alphabet.map((item) => (
                                <GlyphTile
                                    key={item.key}
                                    item={item}
                                    selected={item.key === selectedKey}
                                    onSelect={() => setSelectedKey(item.key)}
                                />
                            ))}
                        </div>
                    </Section>

                    <Section title="Extra signs">
                        <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                            {extras.map((item) => (
                                <GlyphTile
                                    key={item.key}
                                    item={item}
                                    selected={item.key === selectedKey}
                                    onSelect={() => setSelectedKey(item.key)}
                                    caption={item.name_romanized}
                                />
                            ))}
                        </div>
                    </Section>

                    <Section title="Vowel marks">
                        <div className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            {marks.map((item) => (
                                <button
                                    key={item.key}
                                    type="button"
                                    onClick={() => setSelectedKey(item.key)}
                                    className={cn(
                                        'flex flex-col items-start gap-1 rounded-2xl border-[3px] border-ink bg-card p-4 text-left shadow-pop-sm focus-visible:ring-[3px] focus-visible:ring-ring/50',
                                        item.key === selectedKey && 'bg-sunny',
                                    )}
                                >
                                    <span className="flex items-center gap-2">
                                        <StateDot state={item.state} />
                                        <TargetText className="text-3xl font-extrabold">
                                            {item.glyph}
                                        </TargetText>
                                    </span>
                                    <span className="font-display font-extrabold">
                                        {item.name_romanized}
                                    </span>
                                    <span className="text-sm font-semibold text-muted-foreground">
                                        {item.sound}
                                    </span>
                                </button>
                            ))}
                        </div>
                        {selected?.type === 'haraka' && selected.note && (
                            <p className="mt-3 text-sm font-semibold text-muted-foreground">
                                {selected.note}
                            </p>
                        )}
                    </Section>

                    <Section
                        title={`Practice words (${words.filter((item) => item.unlocked).length} of ${words.length} unlocked)`}
                    >
                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            {words.map((item) => (
                                <div
                                    key={item.key}
                                    className={cn(
                                        'flex items-center gap-3 rounded-2xl border-[3px] border-ink bg-card p-4 shadow-pop-sm',
                                        !item.unlocked && 'opacity-60',
                                    )}
                                >
                                    <StateDot state={item.state} />
                                    <div>
                                        <TargetText className="text-2xl font-extrabold">
                                            {item.glyph}
                                        </TargetText>
                                        {item.unlocked ? (
                                            <p className="text-sm font-semibold">
                                                {item.romanized}
                                                {item.translation
                                                    ? ` — ${item.translation}`
                                                    : ''}
                                            </p>
                                        ) : (
                                            <p className="text-sm font-semibold text-muted-foreground">
                                                Unlocks after you learn its
                                                letters and the short vowel
                                                marks.
                                            </p>
                                        )}
                                    </div>
                                </div>
                            ))}
                        </div>
                    </Section>
                </div>
            )}
        </>
    );
}

function Section({
    title,
    children,
}: {
    title: string;
    children: React.ReactNode;
}) {
    return (
        <section className="space-y-4">
            <h2 className="font-display text-2xl font-extrabold">{title}</h2>
            {children}
        </section>
    );
}

function GlyphTile({
    item,
    selected,
    onSelect,
    caption,
}: {
    item: LetterItem;
    selected: boolean;
    onSelect: () => void;
    caption?: string | null;
}) {
    return (
        <button
            type="button"
            onClick={onSelect}
            aria-label={item.name_romanized ?? item.glyph}
            aria-pressed={selected}
            className={cn(
                'relative flex min-h-20 flex-col items-center justify-center gap-1 rounded-2xl border-[3px] border-ink bg-card p-2 text-card-foreground shadow-pop-sm outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50',
                selected && 'bg-sunny text-ink',
            )}
        >
            <span className="absolute top-1.5 left-1.5">
                <StateDot state={item.state} />
            </span>
            <TargetText
                lang="ar"
                className="text-3xl leading-none font-extrabold sm:text-4xl"
            >
                {item.forms?.isolated ?? item.glyph}
            </TargetText>
            {caption && (
                <span className="text-center text-xs font-bold text-muted-foreground">
                    {caption}
                </span>
            )}
        </button>
    );
}

function StateDot({ state }: { state: number | null }) {
    const color =
        state === null ? 'bg-muted' : (STATE_COLORS[state] ?? 'bg-muted');

    return (
        <span
            className={cn('size-2.5 rounded-full border border-ink', color)}
            title={
                state === 1
                    ? 'Learning'
                    : state === 2
                      ? 'Review'
                      : state === 3
                        ? 'Relearning'
                        : 'New'
            }
        />
    );
}

function StateKey() {
    return (
        <ul className="flex flex-wrap gap-3 text-xs font-bold">
            {[
                [0, 'New'],
                [1, 'Learning'],
                [2, 'Review'],
                [3, 'Relearning'],
            ].map(([state, label]) => (
                <li key={label} className="flex items-center gap-1.5">
                    <StateDot state={state as number} />
                    {label}
                </li>
            ))}
        </ul>
    );
}

function CountPills({ counts }: { counts: LetterCounts }) {
    const pills = [
        { label: 'new', value: counts.new, color: 'bg-sky' },
        { label: 'learning', value: counts.learning, color: 'bg-coral' },
        { label: 'due', value: counts.review, color: 'bg-mint' },
    ];

    return (
        <div className="flex flex-wrap gap-2">
            {pills.map(({ label, value, color }) => (
                <span
                    key={label}
                    className={cn(
                        'rounded-full border-2 border-ink px-2.5 py-1 text-sm font-extrabold whitespace-nowrap text-ink shadow-pop-sm',
                        color,
                    )}
                >
                    {value} <span className="font-bold">{label}</span>
                </span>
            ))}
        </div>
    );
}
