import { TargetText } from '@/components/target-text';
import { cn } from '@/lib/utils';
import type { LetterForms } from '@/types/models';

const SLOTS: { key: keyof LetterForms; label: string }[] = [
    { key: 'isolated', label: 'isolated' },
    { key: 'initial', label: 'initial' },
    { key: 'medial', label: 'medial' },
    { key: 'final', label: 'final' },
];

/**
 * The four positional forms of an Arabic letter, shown as a family strip.
 * Non-connectors visually show that initial matches isolated and medial matches final.
 */
export function LetterFormStrip({
    forms,
    connects = true,
    highlight,
    size = 'md',
    lang = 'ar',
}: {
    forms: LetterForms;
    connects?: boolean | null;
    highlight?: keyof LetterForms;
    size?: 'sm' | 'md' | 'lg';
    lang?: string;
}) {
    const typeSize =
        size === 'lg' ? 'text-5xl' : size === 'sm' ? 'text-2xl' : 'text-4xl';

    return (
        <div className="w-full">
            <div className="grid grid-cols-4 gap-2" dir="rtl" lang={lang}>
                {SLOTS.map(({ key, label }) => (
                    <div
                        key={key}
                        className={cn(
                            'flex flex-col items-center gap-1 rounded-2xl border-2 border-ink bg-background px-1 py-3 text-foreground',
                            highlight === key && 'bg-sunny',
                        )}
                    >
                        <TargetText
                            lang={lang}
                            className={cn(
                                'letter-form leading-none font-bold',
                                typeSize,
                            )}
                        >
                            {forms[key]}
                        </TargetText>
                        <span className="text-center text-xs font-bold text-muted-foreground">
                            {label}
                        </span>
                    </div>
                ))}
            </div>
            {connects === false && (
                <p className="mt-3 text-center text-sm font-semibold text-muted-foreground">
                    This letter does not connect to the next one, so initial
                    matches isolated and medial matches final.
                </p>
            )}
        </div>
    );
}
