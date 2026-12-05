import { Link, usePage } from '@inertiajs/react';
import { ArrowDown, ArrowUp } from 'lucide-react';
import { cn } from '@/lib/utils';
import { edit as editSync, pull, push } from '@/routes/sync';
import type { SyncBadge } from '@/types';

/**
 * The top bar's quiet sync status: a dot and a short label that open Settings → Sync, plus Pull and Push.
 * Hidden when sync is off. Nothing moves until a button is tapped.
 */
export function SyncControl() {
    const { sync } = usePage().props;

    if (!sync) {
        return null;
    }

    const { label, tone } = status(sync);

    return (
        <div className="flex items-center gap-1 font-sans text-sm font-bold">
            <Link
                href={editSync()}
                className="flex items-center gap-2 rounded-full px-2 py-1 text-muted-foreground transition-colors hover:text-foreground"
                title={sync.last_error ?? label}
            >
                <span
                    aria-hidden
                    className={cn('size-2.5 rounded-full', {
                        'bg-mint': tone === 'ok',
                        'bg-sky': tone === 'pending',
                        'bg-coral': tone === 'problem',
                    })}
                />
                <span className="hidden md:inline">{label}</span>
                <span className="sr-only md:hidden">{label}</span>
            </Link>

            <SyncButton
                href={pull()}
                label="Pull"
                highlighted={sync.to_pull > 0}
            >
                <ArrowDown className="size-4" strokeWidth={2.5} />
            </SyncButton>
            <SyncButton
                href={push()}
                label={
                    sync.conflicts > 0 ? 'Resolve conflicts to push' : 'Push'
                }
                highlighted={sync.to_push > 0}
                disabled={sync.conflicts > 0}
            >
                <ArrowUp className="size-4" strokeWidth={2.5} />
            </SyncButton>
        </div>
    );
}

function SyncButton({
    href,
    label,
    highlighted,
    disabled = false,
    children,
}: {
    href: ReturnType<typeof pull>;
    label: string;
    highlighted: boolean;
    disabled?: boolean;
    children: React.ReactNode;
}) {
    return (
        <Link
            href={href}
            as="button"
            preserveScroll
            disabled={disabled}
            aria-label={label}
            title={label}
            className={cn(
                'flex size-8 items-center justify-center rounded-full text-muted-foreground transition-[color,background-color,transform] hover:bg-muted hover:text-foreground active:scale-95 disabled:pointer-events-none disabled:opacity-40 motion-reduce:transition-none',
                highlighted && 'bg-muted text-foreground',
            )}
        >
            {children}
        </Link>
    );
}

function status(sync: SyncBadge): {
    label: string;
    tone: 'ok' | 'pending' | 'problem';
} {
    if (sync.conflicts > 0) {
        return {
            label: `${sync.conflicts} ${sync.conflicts === 1 ? 'conflict' : 'conflicts'}`,
            tone: 'problem',
        };
    }

    if (sync.to_push > 0) {
        return { label: `${sync.to_push} to push`, tone: 'pending' };
    }

    if (sync.to_pull > 0) {
        return { label: 'Updates to pull', tone: 'pending' };
    }

    if (sync.last_error) {
        return { label: 'Origin offline', tone: 'problem' };
    }

    return { label: 'Up to date', tone: 'ok' };
}
