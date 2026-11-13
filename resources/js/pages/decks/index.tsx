import { Head, Link } from '@inertiajs/react';
import { Layers, Play, Plus } from 'lucide-react';
import DeckController from '@/actions/App/Http/Controllers/DeckController';
import { Button } from '@/components/ui/button';
import type { Deck } from '@/types/models';

type DeckSummary = Pick<
    Deck,
    'id' | 'name' | 'language' | 'description' | 'new_cards_per_day'
> & {
    cards_count: number;
    due_today: number;
};

const accents = ['bg-grape', 'bg-sunny', 'bg-mint', 'bg-coral', 'bg-sky'];

export default function DecksIndex({ decks }: { decks: DeckSummary[] }) {
    return (
        <>
            <Head title="Your decks" />

            <div className="mb-8 flex flex-wrap items-center justify-between gap-4">
                <h1 className="font-display text-3xl font-extrabold">
                    Your decks
                </h1>
                {decks.length > 0 && (
                    <Button asChild size="lg">
                        <Link href={DeckController.create()}>
                            <Plus /> New deck
                        </Link>
                    </Button>
                )}
            </div>

            {decks.length === 0 ? (
                <EmptyState />
            ) : (
                <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    {decks.map((deck, index) => (
                        <DeckCard
                            key={deck.id}
                            deck={deck}
                            accent={accents[index % accents.length]}
                        />
                    ))}
                </div>
            )}
        </>
    );
}

function DeckCard({ deck, accent }: { deck: DeckSummary; accent: string }) {
    return (
        <div className="flex flex-col overflow-hidden sticker">
            <div className={`h-3 border-b-[3px] border-ink ${accent}`} />
            <Link
                href={DeckController.show(deck.id)}
                className="flex-1 space-y-1 p-5 hover:bg-accent/40"
            >
                <h2 className="font-display text-xl font-extrabold">
                    {deck.name}
                </h2>
                <p className="text-sm text-muted-foreground">{deck.language}</p>
                <div className="flex gap-4 pt-3 text-sm">
                    <span>
                        <strong className="font-display text-lg">
                            {deck.cards_count}
                        </strong>{' '}
                        cards
                    </span>
                    <span>
                        <strong className="font-display text-lg">
                            {deck.due_today}
                        </strong>{' '}
                        due today
                    </span>
                </div>
            </Link>
            <div className="flex gap-2 p-5 pt-0">
                <Button asChild variant="secondary" className="flex-1">
                    <Link href={`/decks/${deck.id}/review`}>
                        <Play /> Study
                    </Link>
                </Button>
                <Button asChild variant="outline" className="flex-1">
                    <Link href={DeckController.show(deck.id)}>Open</Link>
                </Button>
            </div>
        </div>
    );
}

function EmptyState() {
    return (
        <div className="mx-auto max-w-md space-y-4 sticker p-8 text-center">
            <span className="mx-auto flex size-16 rotate-6 items-center justify-center rounded-2xl border-[3px] border-ink bg-mint shadow-pop-sm">
                <Layers className="size-8" strokeWidth={2.5} />
            </span>
            <h2 className="font-display text-2xl font-extrabold">
                No decks yet
            </h2>
            <p className="text-muted-foreground">
                A deck holds the words you want to learn. Make one and start
                adding cards.
            </p>
            <Button asChild size="lg">
                <Link href={DeckController.create()}>
                    <Plus /> Create your first deck
                </Link>
            </Button>
        </div>
    );
}
