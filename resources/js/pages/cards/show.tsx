import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Pencil } from 'lucide-react';
import { LearnMore } from '@/components/learn-more';
import { TargetText } from '@/components/target-text';
import { Button } from '@/components/ui/button';
import { edit } from '@/routes/cards';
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

                <LearnMore
                    card={card}
                    sections={sections}
                    sectionTypes={sectionTypes}
                    aiEnabled={aiEnabled}
                />
            </div>
        </>
    );
}
