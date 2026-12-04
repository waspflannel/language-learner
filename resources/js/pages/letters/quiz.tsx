import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, PartyPopper } from 'lucide-react';
import { useEffect, useState } from 'react';
import { LetterFormStrip } from '@/components/letter-forms';
import { CreditTick } from '@/components/credit-tick';
import { RatingButtons } from '@/components/rating-buttons';
import { SchedulerBanner } from '@/components/scheduler-banner';
import { TargetText } from '@/components/target-text';
import { Button } from '@/components/ui/button';
import { useAnswerTimer } from '@/hooks/use-answer-timer';
import { cn } from '@/lib/utils';
import type {
    LetterCounts,
    LetterQuizMode,
    LetterQuizPrompt,
    Rating,
    SchedulingStatus,
} from '@/types/models';

const MODE_LABELS: Record<LetterQuizMode, string> = {
    mixed: 'Mixed',
    letters: 'Letters',
    forms: 'Forms',
    marks: 'Marks',
    words: 'Words',
};

type Props = {
    scheduling: SchedulingStatus;
    language: string;
    languageKey: string;
    mode: LetterQuizMode;
    counts: LetterCounts;
    prompt: LetterQuizPrompt | null;
    intervals: Record<Rating, string> | null;
};

export default function LetterQuiz({
    scheduling,
    language,
    mode,
    counts,
    prompt,
    intervals,
}: Props) {
    return (
        <>
            <Head title={`Letter quiz · ${MODE_LABELS[mode]}`} />

            <div className="mx-auto flex max-w-2xl flex-col gap-6">
                <header className="flex flex-wrap items-center justify-between gap-3">
                    <Link
                        href={`/letters?language=${encodeURIComponent(language)}`}
                        className="flex items-center gap-2 rounded-xl font-display text-2xl font-extrabold"
                    >
                        <ArrowLeft className="size-6" strokeWidth={3} />
                        Letters
                    </Link>
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="rounded-full border-2 border-ink bg-card px-2.5 py-1 text-sm font-extrabold shadow-pop-sm">
                            {MODE_LABELS[mode]}
                        </span>
                        <CountPills counts={counts} />
                    </div>
                </header>

                <SchedulerBanner status={scheduling} />
                <CreditTick />

                {prompt && intervals ? (
                    <QuizCard
                        key={prompt.review.id}
                        language={language}
                        mode={mode}
                        prompt={prompt}
                        intervals={intervals}
                    />
                ) : (
                    <DoneSticker
                        language={language}
                        mode={mode}
                        counts={counts}
                    />
                )}
            </div>
        </>
    );
}

function QuizCard({
    language,
    mode,
    prompt,
    intervals,
}: {
    language: string;
    mode: LetterQuizMode;
    prompt: LetterQuizPrompt;
    intervals: Record<Rating, string>;
}) {
    const [choice, setChoice] = useState<string | null>(null);
    const [submitting, setSubmitting] = useState(false);
    const revealed = choice !== null;
    const correct = choice === prompt.correct_key;
    const answerTime = useAnswerTimer();

    const rate = (rating: Rating) => {
        if (submitting) {
            return;
        }

        router.post(
            `/letters/reviews/${prompt.review.id}`,
            {
                rating,
                reps: prompt.review.reps,
                duration_ms: answerTime(),
                language,
                mode,
            },
            {
                preserveScroll: true,
                onStart: () => setSubmitting(true),
                onFinish: () => setSubmitting(false),
            },
        );
    };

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

            const letters = ['a', 'b', 'c', 'd'];
            const letterIndex = letters.indexOf(event.key.toLowerCase());

            if (
                !revealed &&
                letterIndex !== -1 &&
                prompt.choices[letterIndex]
            ) {
                event.preventDefault();
                setChoice(prompt.choices[letterIndex].key);
            } else if (revealed && ['1', '2', '3', '4'].includes(event.key)) {
                rate(Number(event.key) as Rating);
            }
        };

        window.addEventListener('keydown', onKeyDown);

        return () => window.removeEventListener('keydown', onKeyDown);
    });

    return (
        <div className="flex flex-col gap-6">
            <article className="flex flex-col items-center gap-4 sticker px-6 py-8 text-center">
                <p className="font-display text-xl font-extrabold">
                    {prompt.question}
                </p>
                <TargetText
                    lang="ar"
                    className="text-7xl leading-none font-extrabold break-words sm:text-8xl"
                >
                    {prompt.stem}
                </TargetText>

                {revealed && prompt.forms && (
                    <div className="mt-2 w-full border-t-[3px] border-dashed border-ink pt-6 motion-safe:animate-in motion-safe:zoom-in-95 motion-safe:fade-in">
                        <LetterFormStrip
                            forms={prompt.forms}
                            connects={prompt.connects}
                        />
                    </div>
                )}

                {revealed && (
                    <div className="space-y-1 motion-safe:animate-in motion-safe:fade-in">
                        {prompt.reveal.name_romanized && (
                            <p className="font-display text-2xl font-extrabold">
                                {prompt.reveal.name_romanized}
                                {prompt.reveal.name ? (
                                    <>
                                        {' '}
                                        <TargetText>
                                            ({prompt.reveal.name})
                                        </TargetText>
                                    </>
                                ) : null}
                            </p>
                        )}
                        {prompt.reveal.sound && (
                            <p className="text-lg font-semibold">
                                Sound: {prompt.reveal.sound}
                            </p>
                        )}
                        {prompt.reveal.romanized && (
                            <p className="text-lg font-semibold">
                                {prompt.reveal.romanized}
                                {prompt.reveal.translation
                                    ? ` — ${prompt.reveal.translation}`
                                    : ''}
                            </p>
                        )}
                        {prompt.note && (
                            <p className="text-sm font-semibold text-muted-foreground">
                                {prompt.note}
                            </p>
                        )}
                        <p
                            className={cn(
                                'font-display text-xl font-extrabold',
                                correct ? 'text-ink' : '',
                            )}
                        >
                            {correct ? 'Nice.' : 'Not this time.'}
                        </p>
                    </div>
                )}
            </article>

            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                {prompt.choices.map((option, index) => {
                    const letter = ['A', 'B', 'C', 'D'][index];
                    const isChosen = choice === option.key;
                    const isCorrect = option.key === prompt.correct_key;

                    return (
                        <button
                            key={option.key}
                            type="button"
                            disabled={revealed}
                            onClick={() => setChoice(option.key)}
                            className={cn(
                                'flex items-center gap-3 rounded-2xl border-[3px] border-ink bg-card px-4 py-3 text-left text-ink shadow-pop transition-transform outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 active:translate-x-1 active:translate-y-1 active:shadow-none disabled:opacity-100',
                                revealed && isCorrect && 'bg-mint',
                                revealed &&
                                    isChosen &&
                                    !isCorrect &&
                                    'bg-coral',
                            )}
                        >
                            <kbd className="flex size-8 shrink-0 items-center justify-center rounded-xl border-2 border-ink bg-background text-sm font-extrabold text-foreground">
                                {letter}
                            </kbd>
                            <span className="font-display text-lg font-extrabold">
                                {option.label}
                            </span>
                        </button>
                    );
                })}
            </div>

            {revealed ? (
                <RatingButtons
                    intervals={intervals}
                    disabled={submitting}
                    onRate={rate}
                />
            ) : (
                <p className="text-center text-sm font-semibold text-muted-foreground">
                    Pick an answer, then rate how well you knew it. Keys A–D
                    choose, 1–4 rate.
                </p>
            )}
        </div>
    );
}

function DoneSticker({
    language,
    mode,
    counts,
}: {
    language: string;
    mode: LetterQuizMode;
    counts: LetterCounts;
}) {
    return (
        <div className="flex flex-col items-center gap-4 sticker bg-sunny px-6 py-12 text-center text-ink">
            <PartyPopper className="size-16 -rotate-12" strokeWidth={2.5} />
            <h1 className="font-display text-4xl font-extrabold">
                All done for now!
            </h1>
            <p className="text-lg font-semibold">
                {mode === 'forms'
                    ? 'Form drills unlock after you review each letter in Letters or Mixed.'
                    : mode === 'words'
                      ? 'Short words unlock after you review their letters and the basic vowel marks.'
                      : 'Nothing left in this quiz. Learning items come back in a few minutes, or try another mode.'}
            </p>
            <CountPills counts={counts} />
            <div className="flex flex-wrap justify-center gap-2">
                <Button asChild size="lg" variant="outline">
                    <Link
                        href={`/letters?language=${encodeURIComponent(language)}`}
                    >
                        Back to letters
                    </Link>
                </Button>
                {mode !== 'mixed' && (
                    <Button asChild size="lg">
                        <Link
                            href={`/letters/quiz?language=${encodeURIComponent(language)}&mode=mixed`}
                        >
                            Mixed quiz
                        </Link>
                    </Button>
                )}
            </div>
        </div>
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
