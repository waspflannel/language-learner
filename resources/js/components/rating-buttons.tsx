import { cn } from '@/lib/utils';
import type { Rating } from '@/types/models';

const RATINGS: { rating: Rating; label: string; color: string }[] = [
    { rating: 1, label: 'Again', color: 'bg-coral' },
    { rating: 2, label: 'Hard', color: 'bg-sunny' },
    { rating: 3, label: 'Good', color: 'bg-mint' },
    { rating: 4, label: 'Easy', color: 'bg-sky' },
];

/** The four chunky FSRS answer buttons, each with its next-interval preview. Keys 1-4 are wired by the page. */
export function RatingButtons({
    intervals,
    disabled,
    onRate,
}: {
    intervals: Record<Rating, string>;
    disabled: boolean;
    onRate: (rating: Rating) => void;
}) {
    return (
        <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
            {RATINGS.map(({ rating, label, color }) => (
                <button
                    key={rating}
                    type="button"
                    disabled={disabled}
                    onClick={() => onRate(rating)}
                    className={cn(
                        'flex flex-col items-center rounded-2xl border-[3px] border-ink py-3 text-ink shadow-pop transition-transform outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 active:translate-x-1 active:translate-y-1 active:shadow-none disabled:opacity-50',
                        color,
                    )}
                >
                    <span className="font-display text-xl font-extrabold">
                        {label}
                    </span>
                    <span className="text-sm font-bold opacity-80">
                        {intervals[rating]}
                    </span>
                    <kbd className="mt-1 hidden text-xs opacity-60 sm:block">
                        {rating}
                    </kbd>
                </button>
            ))}
        </div>
    );
}
