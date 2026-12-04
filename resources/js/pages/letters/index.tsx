import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { LetterFormStrip } from '@/components/letter-forms';
import { TargetText } from '@/components/target-text';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import type { LetterItem } from '@/types/models';

const STATE_COLORS: Record<number, string> = {
    0: 'bg-sky',
    1: 'bg-coral',
    2: 'bg-mint',
    3: 'bg-sunny',
};

const EXTRA_KEYS = [
    'letter:taa-marbuta',
    'letter:alif-maqsura',
    'letter:hamza',
    'letter:hamza-seats',
];

type Props = {
    language: string | null;
    languageKey: string | null;
    languages: string[];
    items: LetterItem[];
};

export default function LettersIndex({ language, languages, items }: Props) {
    const alphabet = items.filter((item) => !EXTRA_KEYS.includes(item.key));
    const extras = items.filter((item) => EXTRA_KEYS.includes(item.key));

    const [selectedKey, setSelectedKey] = useState<string | null>(
        alphabet[0]?.key ?? items[0]?.key ?? null,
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
            </div>

            {language === null ? (
                <div className="mx-auto max-w-md space-y-3 sticker p-8 text-center">
                    <h2 className="font-display text-2xl font-extrabold">
                        Letter quizzes are ready for Arabic first
                    </h2>
                    <p className="text-muted-foreground">
                        This page is a letter chart and a quiz for Arabic. Other
                        scripts can be added later.
                    </p>
                </div>
            ) : (
                <div className="space-y-10">
                    <div className="flex flex-col gap-3 sticker p-5 sm:flex-row sm:items-center sm:justify-between">
                        <p className="font-semibold text-muted-foreground">
                            Every letter once, in random order. Missed ones come
                            back until you get them.
                        </p>
                        <Button asChild size="lg">
                            <Link
                                href={`/letters/quiz?language=${encodeURIComponent(language)}`}
                            >
                                Letter quiz
                            </Link>
                        </Button>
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
