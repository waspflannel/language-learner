import { Link, usePage } from '@inertiajs/react';
import { Layers } from 'lucide-react';
import { SyncControl } from '@/components/sync-control';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn } from '@/lib/utils';
import type { BreadcrumbItem } from '@/types';

/**
 * The one app shell: a chunky top bar with the logo and a settings link.
 * Pages own their own headings; breadcrumbs are accepted for the settings
 * pages but intentionally not rendered (the app is only two levels deep).
 */
export default function AppLayout({
    children,
}: {
    breadcrumbs?: BreadcrumbItem[];
    children: React.ReactNode;
}) {
    const { auth, name } = usePage().props;
    const { isCurrentOrParentUrl } = useCurrentUrl();

    return (
        <div className="min-h-screen">
            <header className="border-b-[3px] border-ink bg-card">
                <div className="mx-auto flex h-16 max-w-5xl items-center justify-between px-4">
                    <div className="flex items-center gap-3 sm:gap-6">
                        <Link
                            href="/decks"
                            className="hidden items-center gap-2 rounded-xl sm:flex"
                        >
                            <span className="flex size-10 -rotate-6 items-center justify-center rounded-xl border-2 border-ink bg-sunny text-ink shadow-pop-sm">
                                <Layers className="size-5" strokeWidth={2.5} />
                            </span>
                            <span className="hidden font-display text-xl font-extrabold sm:inline">
                                {name}
                            </span>
                        </Link>

                        {auth.user && (
                            <nav className="flex items-center gap-1 font-display text-base font-extrabold sm:gap-4 sm:text-lg">
                                <NavLink
                                    href="/decks"
                                    current={isCurrentOrParentUrl('/decks')}
                                >
                                    Decks
                                </NavLink>
                                <NavLink
                                    href="/reading"
                                    current={isCurrentOrParentUrl('/reading')}
                                >
                                    Reading
                                </NavLink>
                                <NavLink
                                    href="/chat"
                                    current={isCurrentOrParentUrl('/chat')}
                                >
                                    Chat
                                </NavLink>
                                <NavLink
                                    href="/letters"
                                    current={isCurrentOrParentUrl('/letters')}
                                >
                                    Letters
                                </NavLink>
                            </nav>
                        )}
                    </div>

                    {auth.user && (
                        <nav className="flex items-center gap-1 font-display text-base font-extrabold sm:gap-3 sm:text-lg">
                            <SyncControl />
                            <NavLink
                                href="/settings/study"
                                current={isCurrentOrParentUrl('/settings')}
                            >
                                Settings
                            </NavLink>
                        </nav>
                    )}
                </div>
            </header>

            <main className="mx-auto w-full max-w-5xl px-4 py-8">
                {children}
            </main>
        </div>
    );
}

function NavLink({
    href,
    current,
    children,
}: {
    href: string;
    current: boolean;
    children: React.ReactNode;
}) {
    return (
        <Link
            href={href}
            className={cn(
                'rounded-xl px-1 py-0.5 decoration-sunny decoration-4 underline-offset-4',
                current && 'underline',
            )}
        >
            {children}
        </Link>
    );
}
