import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, PartyPopper } from 'lucide-react';
import { useEffect, useState } from 'react';
import { CreditTick } from '@/components/credit-tick';
import { TargetText } from '@/components/target-text';
import { Button } from '@/components/ui/button';
import { useAnswerTimer } from '@/hooks/use-answer-timer';
import { cn } from '@/lib/utils';
import { store as storeAnswer } from '@/routes/letters/answers';
import type { LetterQuizPrompt } from '@/types/models';

const CHOICE_KEYS = ['A', 'B', 'C', 'D'];

/** Long enough to see the right answer after a miss, short enough to keep the run moving. */
const NEXT_DELAY_MS = { right: 700, wrong: 1800 };

type Props = {
    language: string;
    prompts: LetterQuizPrompt[];
};

/**
 * One run through the alphabet. Round 1 shows every letter; each later round repeats the letters missed in the
 * round before, until a round has no misses.
 */
type Run = {
    round: number;
    queue: LetterQuizPrompt[];
    position: number;
    missed: LetterQuizPrompt[];
    firstPassMissed: LetterQuizPrompt[];
    total: number;
};

export default function LetterQuiz({ language, prompts }: Props) {
    const [run, setRun] = useState<Run | null>(null);
    const current = run?.queue[run.position] ?? null;

    const start = () =>
        setRun({
            round: 1,
            queue: shuffledRound(prompts),
            position: 0,
            missed: [],
            firstPassMissed: [],
            total: prompts.length,
        });

    return (
        <>
            <Head title="Letter quiz" />
            <CreditTick />

            <div className="mx-auto flex max-w-2xl flex-col gap-6">
                <header className="flex flex-wrap items-center justify-between gap-3">
                    <Link
                        href={`/letters?language=${encodeURIComponent(language)}`}
                        className="flex items-center gap-2 rounded-xl font-display text-2xl font-extrabold"
                    >
                        <ArrowLeft className="size-6" strokeWidth={3} />
                        Letters
                    </Link>
                    {run && current && <ProgressPill run={run} />}
                </header>

                {run === null && (
                    <StartSticker count={prompts.length} onStart={start} />
                )}
                {run && current && (
                    <QuestionCard
                        key={`${run.round}:${current.correct_key}`}
                        language={language}
                        prompt={current}
                        onNext={(correct) =>
                            setRun((run) => run && nextStep(run, correct))
                        }
                    />
                )}
                {run && !current && (
                    <ScoreSticker
                        run={run}
                        language={language}
                        onRestart={start}
                    />
                )}
            </div>
        </>
    );
}

/** Move past the current letter, opening a repeat round of this round's misses when the round ends. */
function nextStep(run: Run, correct: boolean): Run {
    const current = run.queue[run.position];
    const missed = correct ? run.missed : [...run.missed, current];
    const firstPassMissed =
        run.round === 1 && !correct
            ? [...run.firstPassMissed, current]
            : run.firstPassMissed;

    if (run.position + 1 < run.queue.length || missed.length === 0) {
        return { ...run, position: run.position + 1, missed, firstPassMissed };
    }

    return {
        ...run,
        round: run.round + 1,
        queue: shuffledRound(missed),
        position: 0,
        missed: [],
        firstPassMissed,
    };
}

/** Random letter order, and the choices reshuffled too so a repeat can't be answered by position. */
function shuffledRound(prompts: LetterQuizPrompt[]): LetterQuizPrompt[] {
    return shuffled(prompts).map((prompt) => ({
        ...prompt,
        choices: shuffled(prompt.choices),
    }));
}

function shuffled<T>(items: T[]): T[] {
    const copy = [...items];

    for (let i = copy.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [copy[i], copy[j]] = [copy[j], copy[i]];
    }

    return copy;
}

function ProgressPill({ run }: { run: Run }) {
    const label =
        run.round === 1
            ? `${run.position + 1} of ${run.queue.length}`
            : `Repeat · ${run.position + 1} of ${run.queue.length}`;

    return (
        <span
            className={cn(
                'rounded-full border-2 border-ink px-3 py-1 text-sm font-extrabold whitespace-nowrap text-ink tabular-nums shadow-pop-sm',
                run.round === 1 ? 'bg-sky' : 'bg-coral',
            )}
        >
            {label}
        </span>
    );
}

function StartSticker({
    count,
    onStart,
}: {
    count: number;
    onStart: () => void;
}) {
    return (
        <div className="flex flex-col items-center gap-5 sticker px-6 py-12 text-center">
            <TargetText
                lang="ar"
                className="text-6xl leading-none font-extrabold sm:text-7xl"
            >
                ا ب ت
            </TargetText>
            <h1 className="font-display text-4xl font-extrabold">
                Letter quiz
            </h1>
            <p className="max-w-sm text-lg font-semibold text-muted-foreground">
                All {count} letters, one at a time, in random order. Missed ones
                come back at the end.
            </p>
            <Button size="lg" onClick={onStart} autoFocus>
                Start quiz
            </Button>
        </div>
    );
}

function QuestionCard({
    language,
    prompt,
    onNext,
}: {
    language: string;
    prompt: LetterQuizPrompt;
    onNext: (correct: boolean) => void;
}) {
    const [choice, setChoice] = useState<string | null>(null);
    const answerTime = useAnswerTimer();
    const revealed = choice !== null;
    const correct = choice === prompt.correct_key;

    const pick = (key: string) => {
        if (revealed) {
            return;
        }

        const right = key === prompt.correct_key;
        setChoice(key);

        // async: answers can overlap with the next letter, and a newer visit must not cancel an unsaved answer.
        router.post(
            storeAnswer().url,
            {
                language,
                item_key: prompt.correct_key,
                correct: right,
                duration_ms: answerTime(),
            },
            { async: true, preserveState: true, preserveScroll: true },
        );

        setTimeout(
            () => onNext(right),
            right ? NEXT_DELAY_MS.right : NEXT_DELAY_MS.wrong,
        );
    };

    // Keys A–D pick a choice. Re-bound each render so `pick` sees fresh state.
    useEffect(() => {
        const onKeyDown = (event: KeyboardEvent) => {
            if (
                event.ctrlKey ||
                event.metaKey ||
                event.altKey ||
                event.repeat
            ) {
                return;
            }

            const index = CHOICE_KEYS.indexOf(event.key.toUpperCase());

            if (index !== -1 && prompt.choices[index]) {
                event.preventDefault();
                pick(prompt.choices[index].key);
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
                    className="text-8xl leading-none font-extrabold"
                >
                    {prompt.stem}
                </TargetText>
                <p
                    aria-live="polite"
                    className="min-h-8 font-display text-xl font-extrabold"
                >
                    {revealed && (
                        <span className="motion-safe:animate-in motion-safe:fade-in">
                            {correct ? 'Nice!' : 'Not this time: '}
                            {!correct && prompt.reveal.name_romanized}
                            {!correct && prompt.reveal.name && (
                                <>
                                    {' '}
                                    <TargetText>
                                        ({prompt.reveal.name})
                                    </TargetText>
                                </>
                            )}
                        </span>
                    )}
                </p>
            </article>

            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                {prompt.choices.map((option, index) => {
                    const isChosen = choice === option.key;
                    const isCorrect = option.key === prompt.correct_key;

                    return (
                        <button
                            key={option.key}
                            type="button"
                            disabled={revealed}
                            onClick={() => pick(option.key)}
                            className={cn(
                                'flex items-center gap-3 rounded-2xl border-[3px] border-ink bg-card px-4 py-3 text-left text-card-foreground shadow-pop transition-transform outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 active:translate-x-1 active:translate-y-1 active:shadow-none disabled:opacity-100',
                                revealed && isCorrect && 'bg-mint text-ink',
                                revealed &&
                                    isChosen &&
                                    !isCorrect &&
                                    'bg-coral text-ink',
                            )}
                        >
                            <kbd className="flex size-8 shrink-0 items-center justify-center rounded-xl border-2 border-ink bg-background text-sm font-extrabold text-foreground">
                                {CHOICE_KEYS[index]}
                            </kbd>
                            <span className="font-display text-lg font-extrabold">
                                {option.label}
                            </span>
                        </button>
                    );
                })}
            </div>
        </div>
    );
}

function ScoreSticker({
    run,
    language,
    onRestart,
}: {
    run: Run;
    language: string;
    onRestart: () => void;
}) {
    const score = run.total - run.firstPassMissed.length;
    const perfect = run.firstPassMissed.length === 0;

    return (
        <div className="flex flex-col items-center gap-5 sticker bg-sunny px-6 py-10 text-center text-ink">
            {perfect && (
                <PartyPopper className="size-14 -rotate-12" strokeWidth={2.5} />
            )}
            <p className="font-display text-6xl leading-none font-extrabold tabular-nums">
                {score} / {run.total}
            </p>
            <h1 className="font-display text-2xl font-extrabold">
                {perfect
                    ? 'Every letter right first time!'
                    : 'Right first time'}
            </h1>

            {!perfect && (
                <div className="w-full space-y-3">
                    <p className="font-semibold">
                        You missed these, then got them all in the end:
                    </p>
                    <ul className="flex flex-wrap justify-center gap-2">
                        {run.firstPassMissed.map((prompt) => (
                            <li
                                key={prompt.correct_key}
                                className="flex min-w-20 flex-col items-center gap-1 rounded-2xl border-[3px] border-ink bg-card px-3 py-2 text-card-foreground shadow-pop-sm"
                            >
                                <TargetText
                                    lang="ar"
                                    className="text-3xl leading-none font-extrabold"
                                >
                                    {prompt.stem}
                                </TargetText>
                                <span className="text-sm font-bold">
                                    {prompt.reveal.name_romanized}
                                </span>
                            </li>
                        ))}
                    </ul>
                </div>
            )}

            <div className="flex flex-wrap justify-center gap-2">
                <Button size="lg" onClick={onRestart} autoFocus>
                    Start again
                </Button>
                <Button asChild size="lg" variant="outline">
                    <Link
                        href={`/letters?language=${encodeURIComponent(language)}`}
                    >
                        Back to letters
                    </Link>
                </Button>
            </div>
        </div>
    );
}
