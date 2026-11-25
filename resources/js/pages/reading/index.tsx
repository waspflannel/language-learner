import { Head, Link } from '@inertiajs/react';
import { BookOpen, Check, PenLine, Sparkles } from 'lucide-react';
import PassageController from '@/actions/App/Http/Controllers/PassageController';
import { TargetText } from '@/components/target-text';
import { Button } from '@/components/ui/button';
import type { PassageSummary } from '@/types/models';

const accents = ['bg-sky', 'bg-sunny', 'bg-mint', 'bg-coral', 'bg-grape'];

export default function ReadingIndex({
    passages,
}: {
    passages: PassageSummary[];
}) {
    return (
        <>
            <Head title="Reading" />

            <div className="mb-8 flex flex-wrap items-center justify-between gap-4">
                <h1 className="font-display text-3xl font-extrabold">
                    Reading
                </h1>
                {passages.length > 0 && <NewPassageButtons />}
            </div>

            {passages.length === 0 ? (
                <EmptyState />
            ) : (
                <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    {passages.map((passage, index) => (
                        <PassageCard
                            key={passage.id}
                            passage={passage}
                            accent={accents[index % accents.length]}
                        />
                    ))}
                </div>
            )}
        </>
    );
}

function NewPassageButtons() {
    return (
        <div className="flex flex-wrap gap-3">
            <Button asChild size="lg" variant="outline">
                <Link href={PassageController.create()}>
                    <PenLine /> Write
                </Link>
            </Button>
            <Button asChild size="lg">
                <Link
                    href={PassageController.create({
                        query: { mode: 'generate' },
                    })}
                >
                    <Sparkles /> Generate
                </Link>
            </Button>
        </div>
    );
}

function PassageCard({
    passage,
    accent,
}: {
    passage: PassageSummary;
    accent: string;
}) {
    return (
        <Link
            href={PassageController.show(passage.id)}
            className="group flex flex-col overflow-hidden sticker transition-transform hover:-translate-y-0.5 focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
        >
            <div className={`h-3 border-b-[3px] border-ink ${accent}`} />
            <div className="flex flex-1 flex-col gap-3 p-5">
                <div className="flex items-start justify-between gap-3">
                    <TargetText
                        as="h2"
                        className="min-w-0 flex-1 text-xl font-extrabold break-words"
                    >
                        {passage.title}
                    </TargetText>
                    {passage.read_at && (
                        <span className="inline-flex shrink-0 items-center gap-1 rounded-full border-2 border-ink bg-mint px-2 py-0.5 text-xs font-extrabold text-ink">
                            <Check className="size-3" strokeWidth={3} /> Read
                        </span>
                    )}
                </div>
                <TargetText
                    as="p"
                    className="line-clamp-2 text-lg text-muted-foreground"
                >
                    {passage.excerpt}
                </TargetText>
                <div className="mt-auto flex flex-wrap items-center gap-x-3 gap-y-1 pt-1 text-sm">
                    <span className="text-muted-foreground">
                        {passage.language}
                    </span>
                    <span className="text-muted-foreground">
                        {passage.source === 'generated'
                            ? `Generated${passage.level ? `, ${passage.level}` : ''}`
                            : 'Written'}
                    </span>
                    <span>
                        <strong className="font-display text-lg">
                            {passage.unknown_word_count}
                        </strong>{' '}
                        {passage.unknown_word_count === 1
                            ? 'word to learn'
                            : 'words to learn'}
                    </span>
                </div>
            </div>
        </Link>
    );
}

function EmptyState() {
    return (
        <div className="mx-auto max-w-md space-y-4 sticker p-8 text-center">
            <span className="mx-auto flex size-16 -rotate-6 items-center justify-center rounded-2xl border-[3px] border-ink bg-sky shadow-pop-sm">
                <BookOpen className="size-8 text-ink" strokeWidth={2.5} />
            </span>
            <h2 className="font-display text-2xl font-extrabold">
                Nothing to read yet
            </h2>
            <p className="text-muted-foreground">
                Paste a text you found, or have the AI write a short one built
                on the words in your decks. Tap any word to see what it means.
            </p>
            <div className="flex justify-center">
                <NewPassageButtons />
            </div>
        </div>
    );
}
