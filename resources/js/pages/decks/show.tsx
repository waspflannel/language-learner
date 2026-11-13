import { Form, Head, Link } from '@inertiajs/react';
import { Pencil, Play, Plus, Search, Trash2, Upload } from 'lucide-react';
import CardController from '@/actions/App/Http/Controllers/CardController';
import DeckController from '@/actions/App/Http/Controllers/DeckController';
import { ConfirmDelete } from '@/components/deck-confirm-delete';
import { TargetText } from '@/components/target-text';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { Card, Deck } from '@/types/models';

type PaginatedCards = {
    data: Card[];
    total: number;
    links: { url: string | null; label: string; active: boolean }[];
};

export default function DeckShow({
    deck,
    cards,
    search,
}: {
    deck: Deck;
    cards: PaginatedCards;
    search: string;
}) {
    return (
        <>
            <Head title={deck.name} />

            <header className="mb-8 space-y-4 sticker p-6">
                <div>
                    <p className="text-sm text-muted-foreground">
                        {deck.language}
                    </p>
                    <h1 className="font-display text-3xl font-extrabold">
                        {deck.name}
                    </h1>
                    {deck.description && (
                        <p className="mt-2 text-muted-foreground">
                            {deck.description}
                        </p>
                    )}
                </div>

                <div className="flex flex-wrap gap-2">
                    <Button asChild size="lg" variant="secondary">
                        <Link href={`/decks/${deck.id}/review`}>
                            <Play /> Study
                        </Link>
                    </Button>
                    <Button asChild size="lg">
                        <Link href={CardController.create(deck.id)}>
                            <Plus /> Add card
                        </Link>
                    </Button>
                    <Button asChild variant="outline" size="lg">
                        <Link href={`/decks/${deck.id}/import`}>
                            <Upload /> Import CSV
                        </Link>
                    </Button>
                    <Button asChild variant="outline" size="lg">
                        <Link href={DeckController.edit(deck.id)}>
                            <Pencil /> Edit deck
                        </Link>
                    </Button>
                    <ConfirmDelete
                        title={`Delete "${deck.name}"?`}
                        description="This deletes the deck and all of its cards. It can't be undone."
                        form={DeckController.destroy.form(deck.id)}
                    >
                        <Button variant="destructive" size="lg">
                            <Trash2 /> Delete deck
                        </Button>
                    </ConfirmDelete>
                </div>
            </header>

            <Form
                {...DeckController.show.form(deck.id)}
                className="mb-4 flex gap-2"
            >
                <Input
                    name="q"
                    type="search"
                    defaultValue={search}
                    placeholder="Search words, romanized or translation"
                    aria-label="Search cards"
                />
                <Button variant="outline" aria-label="Search">
                    <Search />
                </Button>
            </Form>

            <p className="mb-3 text-sm text-muted-foreground">
                {cards.total} {cards.total === 1 ? 'card' : 'cards'}
            </p>

            {cards.data.length === 0 ? (
                <p className="sticker p-8 text-center text-muted-foreground">
                    {search
                        ? 'No cards match that search.'
                        : 'No cards yet. Add one or import a CSV.'}
                </p>
            ) : (
                <ul className="space-y-3">
                    {cards.data.map((card) => (
                        <CardRow key={card.id} card={card} />
                    ))}
                </ul>
            )}

            <Pagination links={cards.links} />
        </>
    );
}

function CardRow({ card }: { card: Card }) {
    return (
        <li className="flex items-center gap-3 sticker p-4">
            <Link
                href={`/cards/${card.id}`}
                className="flex min-w-0 flex-1 flex-wrap items-baseline gap-x-4 gap-y-1"
            >
                <TargetText className="text-2xl font-bold">
                    {card.word}
                </TargetText>
                {card.romanized && (
                    <span className="text-muted-foreground italic">
                        {card.romanized}
                    </span>
                )}
                <span>{card.translation}</span>
            </Link>

            <div className="flex shrink-0 items-center gap-2">
                {card.part_of_speech && (
                    <span className="hidden rounded-full border-2 border-ink bg-sky/30 px-2 text-xs font-bold sm:inline">
                        {card.part_of_speech}
                    </span>
                )}
                <CardStatus card={card} />
                <Button asChild variant="ghost" size="icon">
                    <Link
                        href={CardController.edit(card.id)}
                        aria-label="Edit card"
                    >
                        <Pencil />
                    </Link>
                </Button>
                <ConfirmDelete
                    title="Delete this card?"
                    description="Its review history goes with it."
                    form={CardController.destroy.form(card.id)}
                >
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label="Delete card"
                    >
                        <Trash2 />
                    </Button>
                </ConfirmDelete>
            </div>
        </li>
    );
}

function CardStatus({ card }: { card: Card }) {
    if (card.state === 0) {
        return <StatusPill className="bg-mint">New</StatusPill>;
    }

    if (card.due_at && new Date(card.due_at) <= new Date()) {
        return <StatusPill className="bg-coral">Due</StatusPill>;
    }

    return (
        <StatusPill className="bg-muted">
            {card.due_at ? new Date(card.due_at).toLocaleDateString() : 'Later'}
        </StatusPill>
    );
}

function StatusPill({
    className,
    children,
}: {
    className: string;
    children: React.ReactNode;
}) {
    return (
        <span
            className={`rounded-full border-2 border-ink px-2 text-xs font-bold text-ink ${className}`}
        >
            {children}
        </span>
    );
}

function Pagination({ links }: { links: PaginatedCards['links'] }) {
    if (links.length <= 3) {
        return null;
    }

    return (
        <nav className="mt-6 flex flex-wrap justify-center gap-2">
            {links.map((link) =>
                link.url ? (
                    <Button
                        key={link.label}
                        asChild
                        size="sm"
                        variant={link.active ? 'default' : 'outline'}
                    >
                        <Link href={link.url} preserveScroll={false}>
                            {link.label
                                .replace('&laquo;', '‹')
                                .replace('&raquo;', '›')}
                        </Link>
                    </Button>
                ) : null,
            )}
        </nav>
    );
}
