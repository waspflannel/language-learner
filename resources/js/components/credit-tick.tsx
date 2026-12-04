import { router } from '@inertiajs/react';
import { Coins } from 'lucide-react';
import { useEffect, useState } from 'react';

const VISIBLE_MS = 1500;

/**
 * "+3.40 credits" after a rating, from the `creditsEarned` flash the review endpoints send. It floats over the
 * page so the header doesn't reflow, and the live region stays mounted so screen readers announce each one.
 */
export function CreditTick() {
    const [tick, setTick] = useState<{ id: number; amount: number } | null>(
        null,
    );

    useEffect(() => {
        return router.on('flash', (event) => {
            const amount = (event as CustomEvent).detail?.flash?.creditsEarned;

            if (typeof amount === 'number') {
                setTick({ id: Date.now(), amount });
            }
        });
    }, []);

    useEffect(() => {
        if (!tick) {
            return;
        }

        const timer = setTimeout(() => setTick(null), VISIBLE_MS);

        return () => clearTimeout(timer);
    }, [tick]);

    return (
        <div
            aria-live="polite"
            className="pointer-events-none fixed inset-x-0 bottom-6 z-50 flex justify-center"
        >
            {tick && (
                <span
                    key={tick.id}
                    className="flex items-center gap-1.5 rounded-full border-2 border-ink bg-sunny px-3 py-1 font-extrabold text-ink tabular-nums shadow-pop-sm motion-safe:animate-in motion-safe:duration-200 motion-safe:fade-in motion-safe:slide-in-from-bottom-2"
                >
                    <Coins className="size-4" strokeWidth={3} aria-hidden />
                    {`+${tick.amount.toFixed(2)} credits`}
                </span>
            )}
        </div>
    );
}
