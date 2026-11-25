import { TargetText } from '@/components/target-text';
import { cn } from '@/lib/utils';
import type { PassageToken } from '@/types/models';

type WordToken = Extract<PassageToken, { kind: 'word' }>;

type Piece =
    | { type: 'break'; key: number }
    | {
          type: 'word';
          key: number;
          before: string;
          after: string;
          index: number | null;
          token: WordToken | null;
      };

/**
 * The passage as tappable words. Punctuation rides with the word before it
 * (or the word after it at the start of a line), so a comma never wraps onto
 * a line of its own. With `showRomanized`, each word carries its reading
 * underneath, interlinear style.
 */
export function PassageText({
    tokens,
    lang,
    showRomanized,
    selectedIndex,
    onSelect,
}: {
    tokens: PassageToken[];
    lang: string | null;
    showRomanized: boolean;
    selectedIndex: number | null;
    onSelect: (index: number) => void;
}) {
    return (
        <TargetText
            as="div"
            lang={lang ?? undefined}
            className="flex flex-wrap items-start gap-x-2.5 gap-y-3 text-3xl leading-relaxed sm:text-4xl"
        >
            {piecesOf(tokens).map((piece) =>
                piece.type === 'break' ? (
                    <span key={piece.key} className="basis-full" />
                ) : (
                    <span
                        key={piece.key}
                        className="inline-flex flex-col items-center"
                    >
                        <span className="whitespace-nowrap">
                            {piece.before}
                            {piece.token && piece.index !== null && (
                                <WordButton
                                    token={piece.token}
                                    selected={selectedIndex === piece.index}
                                    onClick={() =>
                                        piece.index !== null &&
                                        onSelect(piece.index)
                                    }
                                />
                            )}
                            {piece.after}
                        </span>
                        {showRomanized && piece.token && (
                            <span
                                dir="ltr"
                                className="min-h-5 font-sans text-sm leading-tight text-muted-foreground italic"
                            >
                                {piece.token.romanized ||
                                    piece.token.card?.romanized ||
                                    ''}
                            </span>
                        )}
                    </span>
                ),
            )}
        </TargetText>
    );
}

function WordButton({
    token,
    selected,
    onClick,
}: {
    token: WordToken;
    selected: boolean;
    onClick: () => void;
}) {
    const known = token.card !== null;

    return (
        <button
            type="button"
            onClick={onClick}
            aria-pressed={selected}
            className={cn(
                'rounded-lg px-1 transition-colors focus-visible:ring-[3px] focus-visible:ring-ring/60 focus-visible:outline-none',
                selected
                    ? 'bg-grape text-white shadow-pop-sm'
                    : token.is_new && !known
                      ? 'bg-sunny/45 hover:bg-sunny/70 dark:bg-sunny/25 dark:hover:bg-sunny/40'
                      : 'hover:bg-accent',
                !selected &&
                    known &&
                    'underline decoration-mint decoration-[3px] underline-offset-8',
            )}
        >
            {token.text}
        </button>
    );
}

function piecesOf(tokens: PassageToken[]): Piece[] {
    const pieces: Piece[] = [];
    let lastWord: Extract<Piece, { type: 'word' }> | null = null;
    let pendingBefore = '';

    const flushPending = (key: number) => {
        if (pendingBefore !== '') {
            pieces.push({
                type: 'word',
                key,
                before: pendingBefore,
                after: '',
                index: null,
                token: null,
            });
            pendingBefore = '';
        }
    };

    for (const [index, token] of tokens.entries()) {
        if (token.kind === 'word') {
            lastWord = {
                type: 'word',
                key: index,
                before: pendingBefore,
                after: '',
                index,
                token,
            };
            pendingBefore = '';
            pieces.push(lastWord);
        } else if (token.kind === 'break') {
            flushPending(-index - 1);
            pieces.push({ type: 'break', key: index });
            lastWord = null;
        } else if (lastWord) {
            lastWord.after += token.text;
        } else {
            pendingBefore += token.text;
        }
    }

    flushPending(-tokens.length - 1);

    return pieces;
}
