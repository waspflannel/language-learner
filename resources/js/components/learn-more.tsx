import { router, usePage } from '@inertiajs/react';
import { RefreshCw, Sparkles } from 'lucide-react';
import { useState } from 'react';
import { GeneratedSectionView } from '@/components/generated-section';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';
import { store as storeSection } from '@/routes/cards/sections';
import type { Card, GeneratedSection, SectionType } from '@/types/models';

/**
 * The AI "Learn more" box: section chips, Generate, pending spinners and the
 * generated sections. Shared by the card page and the review screen; each
 * generate POSTs back to the current page with preserved state, so a review
 * stays on the same revealed card.
 */
export function LearnMore({
    card,
    sections,
    sectionTypes,
    aiEnabled,
}: {
    card: Card;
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
            <section className="space-y-4 sticker p-5">
                <h2 className="flex items-center gap-2 text-2xl">
                    <Sparkles className="size-6 text-grape" />
                    Learn more
                </h2>

                {!aiEnabled && (
                    <p className="rounded-2xl border-2 border-ink bg-secondary px-4 py-3 font-semibold">
                        AI sections are switched off. Add{' '}
                        <code className="font-mono">ANTHROPIC_API_KEY</code> to{' '}
                        <code className="font-mono">.env</code> to generate
                        conjugations, plurals, examples and more.
                    </p>
                )}

                <div className="flex flex-wrap gap-2">
                    {sectionTypes.map((sectionType) => {
                        const isSelected = selected.includes(sectionType.key);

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
                    type="button"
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
                            type="button"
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
                // Interrupted (e.g. the card was rated mid-generation): stop the loop so the next POST can't cancel the rating.
                onCancel: () => {
                    ok = false;
                },
                onFinish: () => resolve(ok),
            },
        );
    });
}
