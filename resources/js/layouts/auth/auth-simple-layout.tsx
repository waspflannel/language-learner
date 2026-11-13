import { Layers } from 'lucide-react';
import type { AuthLayoutProps } from '@/types';

export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    return (
        <div className="flex min-h-svh flex-col items-center justify-center bg-background p-6 md:p-10">
            <div className="w-full max-w-sm">
                <div className="mb-6 flex flex-col items-center gap-3 text-center">
                    <span className="flex size-14 -rotate-6 items-center justify-center rounded-2xl border-[3px] border-ink bg-sunny text-ink shadow-pop">
                        <Layers className="size-7" strokeWidth={2.5} />
                    </span>
                    <h1 className="text-3xl">{title}</h1>
                    <p className="text-sm text-muted-foreground">
                        {description}
                    </p>
                </div>
                <div className="sticker p-6">{children}</div>
            </div>
        </div>
    );
}
