import { cn } from '@/lib/utils';

/**
 * Renders text in the deck's target language (Arabic, etc.). `dir="auto"`
 * lets the browser pick RTL/LTR from the first strong character, so Arabic
 * reads right-to-left while romanized or Latin-script decks stay LTR.
 */
export function TargetText({
    children,
    className,
    as: Tag = 'span',
    lang,
}: {
    children: React.ReactNode;
    className?: string;
    as?: 'span' | 'p' | 'div' | 'h1' | 'h2' | 'td';
    lang?: string;
}) {
    return (
        <Tag dir="auto" lang={lang} className={cn('target-text', className)}>
            {children}
        </Tag>
    );
}
