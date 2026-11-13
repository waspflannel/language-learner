import { Head, Link, router, usePage } from '@inertiajs/react';
import { ArrowLeft, Pencil, RefreshCw, Sparkles } from 'lucide-react';
import { useState } from 'react';
import { GeneratedSectionView } from '@/components/generated-section';
import { TargetText } from '@/components/target-text';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';
import { edit } from '@/routes/cards';
import { store as storeSection } from '@/routes/cards/sections';
import { show as showDeck } from '@/routes/decks';
import type { Card, Deck, GeneratedSection, SectionType } from '@/types/models';

export default function CardShow({
    card,
    deck,
    sections,
    sectionTypes,
    aiEnabled,
}: {
    card: Card;
    deck: Deck;
    sections: GeneratedSection[];
    sectionTypes: SectionType[];
    aiEnabled: boolean;
}) {
    const generationError = usePage().props.errors.generation;
    const [selected, setSelected] = useState<string[]>([]);
    const [pending, setPending] = useState<string[]>([]);
    const busy = pending.length > 0;

    const labelFor = (type: string) =>
        sectionTypes.find((sectionType) => sectionType.key === type)?.label ??
        type.replaceAll('_', ' ');

    const toggle = (type: string) =>
        setSelected((current) =>
            current.includes(type)
                ? current.filter((key) => key !== type)
                : [...current, type],
        );

    // One POST per type, in order, so each section lands (or fails) on its own.
    // Stops at the first failure: the error usually applies to all of them.
    const generate = async (types: string[]) => {
        setPending(types);

        for (const type of types) {
            const ok = await postSection(card, type);
            setPending((current) => current.filter((key) => key !== type));

            if (!ok) {
                setPending([]);

                return;
            }
        }

        setSelected([]);
    };

    const generatedTypes = sections.map((section) => section.type);
    const pendingNewTypes = pending.filter(
        (type) => !generatedTypes.includes(type),
    );

    return (
        <>
            <Head title={card.word} />

            <div className="mx-auto max-w-3xl space-y-8">
                <div className="flex items-center justify-between gap-3">
                    <Link
                        href={showDeck(deck.id).url}
                        className="inline-flex items-center gap-2 rounded-xl font-bold text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft className="size-5" strokeWidth={3} />
                        {deck.name}
                    </Link>
                    <Button variant="outline" size="sm" asChild>
                        <Link href={edit(card.id).url}>
                            <Pencil /> Edit
                        </Link>
                    </Button>
                </div>

                <section className="relative space-y-3 sticker px-6 py-10 text-center">
                    {card.part_of_speech && (
                        <span className="absolute top-4 left-4 -rotate-3 rounded-full border-2 border-ink bg-sky px-3 py-0.5 text-sm font-extrabold text-ink capitalize shadow-pop-sm">
                            {card.part_of_speech}
                        </span>
                    )}
                    <TargetText
                        as="h1"
                        className="pt-4 text-6xl font-extrabold break-words sm:text-7xl"
                    >
                        {card.word}
                    </TargetText>
                    {card.romanized && (
                        <p className="text-xl text-muted-foreground italic">
                            {card.romanized}
                        </p>
                    )}
                    <p className="text-2xl font-bold">{card.translation}</p>
                </section>

                <section className="space-y-4 sticker p-5">
                    <h2 className="flex items-center gap-2 text-2xl">
                        <Sparkles className="size-6 text-grape" />
                        Learn more
                    </h2>

                    {!aiEnabled && (
                        <p className="rounded-2xl border-2 border-ink bg-secondary px-4 py-3 font-semibold">
                            AI sections are switched off. Add{' '}
                            <code className="font-mono">ANTHROPIC_API_KEY</code>{' '}
                            to <code className="font-mono">.env</code> to
                            generate conjugations, plurals, examples and more.
                        </p>
                    )}

                    <div className="flex flex-wrap gap-2">
                        {sectionTypes.map((sectionType) => {
                            const isSelected = selected.includes(
                                sectionType.key,
                            );

                            return (
                                <button
                                    key={sectionType.key}
                                    type="button"
                                    aria-pressed={isSelected}
                                    disabled={!aiEnabled || busy}
                                    onClick={() => toggle(sectionType.key)}
                                    className={cn(
                                        'rounded-full border-2 border-ink px-4 py-2 font-bold shadow-pop-sm transition-transform active:translate-x-[2px] active:translate-y-[2px] active:shadow-none disabled:opacity-50',
                                        isSelected
                                            ? 'bg-grape text-white'
                                            : 'bg-card hover:bg-accent',
                                    )}
                                >
                                    {sectionType.label}
                                    {generatedTypes.includes(sectionType.key) &&
                                        ' ✓'}
                                </button>
                            );
                        })}
                    </div>

                    <Button
                        size="lg"
                        disabled={!aiEnabled || busy || selected.length === 0}
                        onClick={() => generate(selected)}
                    >
                        {busy ? <Spinner /> : <Sparkles />}
                        {busy ? 'Generating…' : 'Generate'}
                    </Button>

                    {generationError && (
                        <div
                            role="alert"
                            className="rounded-2xl border-2 border-ink bg-coral/20 px-4 py-3 font-semibold"
                        >
                            Oops! {generationError}
                        </div>
                    )}
                </section>

                {pendingNewTypes.map((type) => (
                    <section
                        key={type}
                        className="flex items-center gap-3 sticker p-5"
                    >
                        <Spinner className="size-6" />
                        <span className="font-display text-xl font-bold">
                            Writing {labelFor(type)}…
                        </span>
                    </section>
                ))}

                {sections.map((section) => (
                    <section key={section.id} className="space-y-4 sticker p-5">
                        <div className="flex items-start justify-between gap-3">
                            <div>
                                <h3 className="text-2xl">
                                    {labelFor(section.type)}
                                </h3>
                                <p className="text-xs text-muted-foreground">
                                    {section.model} ·{' '}
                                    {new Date(
                                        section.updated_at,
                                    ).toLocaleDateString()}
                                </p>
                            </div>
                            <Button
                                variant="outline"
                                size="sm"
                                disabled={!aiEnabled || busy}
                                onClick={() => generate([section.type])}
                            >
                                {pending.includes(section.type) ? (
                                    <Spinner />
                                ) : (
                                    <RefreshCw />
                                )}
                                Regenerate
                            </Button>
                        </div>
                        <GeneratedSectionView section={section} />
                    </section>
                ))}
            </div>
        </>
    );
}

/** Resolves true when the section was saved, false on a generation error. */
function postSection(card: Card, type: string): Promise<boolean> {
    return new Promise((resolve) => {
        let ok = true;

        router.post(
            storeSection(card.id),
            { type },
            {
                preserveScroll: true,
                preserveState: true,
                onError: () => {
                    ok = false;
                },
                onFinish: () => resolve(ok),
            },
        );
    });
}
