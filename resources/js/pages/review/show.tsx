import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, Home, PartyPopper, Repeat, Sparkles } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { CreditTick } from '@/components/credit-tick';
import { LearnMore } from '@/components/learn-more';
import { RatingButtons } from '@/components/rating-buttons';
import { SchedulerBanner } from '@/components/scheduler-banner';
import { TargetText } from '@/components/target-text';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useAnswerTimer } from '@/hooks/use-answer-timer';
import { cn } from '@/lib/utils';
import { home } from '@/routes';
import { show as showDeck } from '@/routes/decks';
import { show as showReview, store as storeReview } from '@/routes/review';
import type {
    Card,
    Deck,
    GeneratedSection,
    Rating,
    SchedulingStatus,
    SectionType,
} from '@/types/models';

type Counts = { new: number; learning: number; review: number };

type StudyMode = 'due' | 'more' | 'new';

type Props = {
    scheduling: SchedulingStatus;
    deck: Deck;
    card: Card | null;
    counts: Counts;
    intervals: Record<Rating, string> | null;
    sections: GeneratedSection[];
    sectionTypes: SectionType[];
    aiEnabled: boolean;
    mode: StudyMode;
    practice: boolean;
    hasSeenCards: boolean;
    hasNewCards: boolean;
};

export default function ReviewShow({
    scheduling,
    deck,
    card,
    counts,
    intervals,
    sections,
    sectionTypes,
    aiEnabled,
    mode,
    practice,
    hasSeenCards,
    hasNewCards,
}: Props) {
    return (
        <>
            <Head title={`Review ${deck.name}`} />

            <div className="mx-auto flex max-w-2xl flex-col gap-6">
                <header className="flex flex-wrap items-center justify-between gap-3">
                    <Link
                        href={showDeck(deck.id).url}
                        className="flex items-center gap-2 rounded-xl font-display text-2xl font-extrabold"
                    >
                        <ArrowLeft className="size-6" strokeWidth={3} />
                        {deck.name}
                    </Link>
                    <CountPills counts={counts} />
                </header>

                <SchedulerBanner status={scheduling} />
                <CreditTick />

                {card && intervals ? (
                    // Keyed by card and reps so the revealed state resets for every answer
                    // (extra practice can repeat a card); a Learn more generate keeps both, so it stays revealed.
                    <Flashcard
                        key={`${card.id}-${card.reps}`}
                        card={card}
                        mode={mode}
                        practice={practice}
                        intervals={intervals}
                        sections={sections}
                        sectionTypes={sectionTypes}
                        aiEnabled={aiEnabled}
                    />
                ) : (
                    <DoneSticker
                        deck={deck}
                        hasSeenCards={hasSeenCards}
                        hasNewCards={hasNewCards}
                    />
                )}
            </div>
        </>
    );
}

function CountPills({ counts }: { counts: Counts }) {
    const pills = [
        {
            label: 'new',
            title: 'New cards',
            value: counts.new,
            color: 'bg-sky',
        },
        {
            label: 'learning',
            title: 'Learning cards due',
            value: counts.learning,
            color: 'bg-coral',
        },
        {
            label: 'due',
            title: 'Reviews due',
            value: counts.review,
            color: 'bg-mint',
        },
    ];

    return (
        <div className="flex flex-wrap gap-2">
            {pills.map(({ label, title, value, color }) => (
                <span
                    key={label}
                    title={title}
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

function Flashcard({
    card,
    mode,
    practice,
    intervals,
    sections,
    sectionTypes,
    aiEnabled,
}: {
    card: Card;
    mode: StudyMode;
    practice: boolean;
    intervals: Record<Rating, string>;
    sections: GeneratedSection[];
    sectionTypes: SectionType[];
    aiEnabled: boolean;
}) {
    const [revealed, setRevealed] = useState(false);
    const [submitting, setSubmitting] = useState(false);
    // A ref, not just state: two clicks in one tick would both still see submitting === false.
    const inFlight = useRef(false);
    const answerTime = useAnswerTimer();

    const rate = (rating: Rating) => {
        if (inFlight.current) {
            return;
        }

        inFlight.current = true;
        setSubmitting(true);
        router.post(
            storeReview(card.id).url,
            // reps lets the server drop a second submit for a card already rated (double tap, back + resubmit).
            {
                rating,
                reps: card.reps,
                duration_ms: answerTime(),
                more: mode === 'more',
                new: mode === 'new',
            },
            {
                preserveScroll: true,
                onFinish: () => {
                    inFlight.current = false;
                    setSubmitting(false);
                },
            },
        );
    };

    // Space reveals, 1-4 rate once revealed. Re-bound each render so `rate` sees fresh state.
    useEffect(() => {
        const onKeyDown = (event: KeyboardEvent) => {
            if (
                event.ctrlKey ||
                event.metaKey ||
                event.altKey ||
                event.repeat ||
                (event.target instanceof HTMLElement &&
                    (event.target.isContentEditable ||
                        event.target.closest('input, textarea, select')))
            ) {
                return;
            }

            if (!revealed && event.key === ' ') {
                event.preventDefault();
                setRevealed(true);
            } else if (revealed && ['1', '2', '3', '4'].includes(event.key)) {
                rate(Number(event.key) as Rating);
            }
        };

        window.addEventListener('keydown', onKeyDown);

        return () => window.removeEventListener('keydown', onKeyDown);
    });

    return (
        <div className="flex flex-col gap-6">
            {practice && (
                <p className="self-center rounded-full border-2 border-ink bg-sky px-4 py-1 text-sm font-bold text-ink">
                    Extra practice, no credits
                </p>
            )}
            <article className="flex min-h-72 flex-col items-center justify-center gap-2 sticker px-6 py-10 text-center">
                <TargetText
                    as="h1"
                    className="text-6xl font-extrabold break-words"
                >
                    {card.word}
                </TargetText>
                {card.romanized && (
                    <p className="text-lg font-semibold text-muted-foreground">
                        {card.romanized}
                    </p>
                )}

                {revealed && (
                    // The one motion moment (tw-animate-css), skipped under prefers-reduced-motion.
                    <div className="mt-6 flex w-full flex-col items-center gap-3 border-t-[3px] border-dashed border-ink pt-6 motion-safe:animate-in motion-safe:zoom-in-95 motion-safe:fade-in">
                        <p className="font-display text-4xl font-extrabold">
                            {card.translation}
                        </p>
                        {card.part_of_speech && (
                            <Badge className="border-2 border-ink bg-grape text-white">
                                {card.part_of_speech}
                            </Badge>
                        )}
                    </div>
                )}
            </article>

            {revealed ? (
                <RatingButtons
                    intervals={intervals}
                    disabled={submitting}
                    onRate={rate}
                />
            ) : (
                <Button
                    size="lg"
                    className="h-16 text-xl"
                    onClick={() => setRevealed(true)}
                >
                    Show answer
                    <kbd className="hidden text-sm opacity-70 sm:inline">
                        Space
                    </kbd>
                </Button>
            )}

            {/* Below the rating buttons so rating stays one tap after reveal. */}
            {revealed && (
                <LearnMore
                    card={card}
                    sections={sections}
                    sectionTypes={sectionTypes}
                    aiEnabled={aiEnabled}
                />
            )}
        </div>
    );
}

function DoneSticker({
    deck,
    hasSeenCards,
    hasNewCards,
}: {
    deck: Deck;
    hasSeenCards: boolean;
    hasNewCards: boolean;
}) {
    return (
        <div className="flex flex-col items-center gap-4 sticker bg-sunny px-6 py-12 text-center text-ink">
            <PartyPopper className="size-16 -rotate-12" strokeWidth={2.5} />
            <h1 className="font-display text-4xl font-extrabold">
                Studying done!
            </h1>
            <p className="text-lg font-semibold">
                Nothing left to study right now. Learning cards come back in a
                few minutes, reviews tomorrow.
            </p>
            <div className="flex w-full flex-col gap-3 sm:w-auto sm:flex-row sm:flex-wrap sm:justify-center">
                {hasNewCards && (
                    <Button asChild size="lg" className="h-14 text-lg">
                        <Link
                            href={
                                showReview(deck.id, { query: { new: 1 } }).url
                            }
                        >
                            <Sparkles strokeWidth={3} />
                            Learn new cards
                        </Link>
                    </Button>
                )}
                {hasSeenCards && (
                    <Button
                        asChild
                        size="lg"
                        variant={hasNewCards ? 'outline' : 'default'}
                        className={cn(
                            'h-14 text-lg',
                            hasNewCards &&
                                'bg-white text-ink hover:bg-white/80 dark:bg-white dark:hover:bg-white/80',
                        )}
                    >
                        <Link
                            href={
                                showReview(deck.id, { query: { more: 1 } }).url
                            }
                        >
                            <Repeat strokeWidth={3} />
                            Re-practise
                        </Link>
                    </Button>
                )}
                <Button
                    asChild
                    size="lg"
                    variant="outline"
                    className="h-14 bg-white text-lg text-ink hover:bg-white/80 dark:bg-white dark:hover:bg-white/80"
                >
                    <Link href={home().url}>
                        <Home strokeWidth={3} />
                        Back home
                    </Link>
                </Button>
            </div>
            {(hasNewCards || hasSeenCards) && (
                <p className="text-sm font-semibold">
                    {hasNewCards &&
                        "Learn new cards goes past today's new-card limit and earns credits as usual. "}
                    {hasSeenCards &&
                        "Re-practise goes over cards you've seen; ones that aren't due earn no credits."}
                </p>
            )}
        </div>
    );
}
