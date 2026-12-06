import { router, usePage } from '@inertiajs/react';
import { RefreshCw, Sparkles } from 'lucide-react';
import { useState } from 'react';
import { GeneratedSectionView } from '@/components/generated-section';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { store as storeGuide } from '@/routes/cards/guide';
import type { Card, GeneratedSection } from '@/types/models';

/**
 * The AI "Learn more" box: one button that writes the card's reference guide,
 * then the cached guide with a small Regenerate. Shared by the card page and
 * the review screen; the POST goes back to the current page with preserved
 * state, and the review page pins the shown card so it stays put meanwhile.
 */
export function LearnMore({
    card,
    guide,
    aiEnabled,
}: {
    card: Card;
    guide: GeneratedSection | null;
    aiEnabled: boolean;
}) {
    const generationError = usePage().props.errors.generation;
    const [pending, setPending] = useState(false);

    const generate = () =>
        router.post(
            storeGuide(card.id),
            {},
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => setPending(true),
                onFinish: () => setPending(false),
            },
        );

    return (
        <section className="space-y-5 sticker p-5 sm:p-6">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h2 className="flex items-center gap-2 text-2xl">
                    <Sparkles className="size-6 text-grape" />
                    Learn more
                </h2>
                {guide && (
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        disabled={!aiEnabled || pending}
                        onClick={generate}
                        className="text-muted-foreground"
                    >
                        {pending ? <Spinner /> : <RefreshCw />}
                        {pending ? 'Rewriting…' : 'Regenerate'}
                    </Button>
                )}
            </div>

            {!aiEnabled && (
                <p className="text-muted-foreground">
                    AI is switched off. Add{' '}
                    <code className="font-mono">ANTHROPIC_API_KEY</code> to{' '}
                    <code className="font-mono">.env</code> to write a guide for
                    this word.
                </p>
            )}

            {!guide && aiEnabled && (
                <div className="space-y-3">
                    <p className="text-muted-foreground">
                        A reference guide for this word: grammar forms, related
                        words, example sentences and usage notes.
                    </p>
                    <Button
                        type="button"
                        size="lg"
                        disabled={pending}
                        onClick={generate}
                    >
                        {pending ? <Spinner /> : <Sparkles />}
                        {pending ? 'Writing the guide…' : 'Learn more'}
                    </Button>
                </div>
            )}

            {generationError && (
                <p
                    role="alert"
                    className="rounded-xl bg-coral/15 px-4 py-3 font-semibold"
                >
                    {generationError}
                </p>
            )}

            {guide && (
                <div className={pending ? 'opacity-50 transition-opacity' : ''}>
                    <GeneratedSectionView section={guide} />
                </div>
            )}
        </section>
    );
}
