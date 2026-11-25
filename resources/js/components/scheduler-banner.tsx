import { CloudOff, Hourglass } from 'lucide-react';
import type { SchedulingStatus } from '@/types/models';

/**
 * Shown on study pages when the RWKV scheduler can't be reached, or while answers given during an outage
 * still hold their 1-day placeholder interval.
 */
export function SchedulerBanner({ status }: { status: SchedulingStatus }) {
    if (status.online && status.waiting === 0) {
        return null;
    }

    const plural = status.waiting === 1 ? 'item is' : 'items are';

    return (
        <div
            role="status"
            className="flex items-start gap-3 sticker bg-sunny px-4 py-3 text-ink"
        >
            {status.online ? (
                <Hourglass
                    className="mt-0.5 size-6 shrink-0"
                    strokeWidth={2.5}
                />
            ) : (
                <CloudOff
                    className="mt-0.5 size-6 shrink-0"
                    strokeWidth={2.5}
                />
            )}
            <div>
                <p className="font-display text-lg font-extrabold">
                    {status.online
                        ? 'Catching up on scheduling'
                        : 'The scheduler is offline'}
                </p>
                <p className="text-sm font-semibold">
                    {status.online
                        ? `${status.waiting} ${plural} still waiting for a proper interval.`
                        : 'Keep studying. Cards you pass come back in 1 day, and get their real interval once the scheduler is running again.'}
                    {!status.online && status.waiting > 0 && (
                        <>
                            {' '}
                            {status.waiting} {plural} waiting so far.
                        </>
                    )}
                </p>
            </div>
        </div>
    );
}
