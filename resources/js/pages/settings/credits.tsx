import { Form, Head } from '@inertiajs/react';
import { Coins } from 'lucide-react';
import CreditsController from '@/actions/App/Http/Controllers/Settings/CreditsController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import { edit as editCredits } from '@/routes/credits';
import type { CreditEarning, CreditPurchase } from '@/types/models';

type Props = {
    balance: number;
    purchases: CreditPurchase[];
    earnings: CreditEarning[];
};

export default function Credits({ balance, purchases, earnings }: Props) {
    return (
        <>
            <Head title="Credits" />

            <h1 className="sr-only">Credits</h1>

            <BalanceSticker balance={balance} />

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Spend credits"
                    description="Bought something you were saving for? Write it down and take it off your balance."
                />

                <Form
                    {...CreditsController.store.form()}
                    options={{ preserveScroll: true }}
                    resetOnSuccess
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="description">
                                    What are you buying?
                                </Label>
                                <Input
                                    id="description"
                                    name="description"
                                    dir="auto"
                                    maxLength={255}
                                    placeholder="Google AI Pro, one month"
                                    required
                                />
                                <InputError message={errors.description} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="amount">Credits</Label>
                                <Input
                                    id="amount"
                                    name="amount"
                                    type="number"
                                    inputMode="decimal"
                                    min={0.01}
                                    step={0.01}
                                    placeholder="20.00"
                                    required
                                    className="sm:max-w-40"
                                />
                                <InputError message={errors.amount} />
                            </div>

                            <Button disabled={processing}>Spend credits</Button>
                        </>
                    )}
                </Form>
            </div>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Purchase history"
                    description="Everything you have bought with credits, newest first."
                />

                {purchases.length === 0 ? (
                    <p className="rounded-2xl border-2 border-dashed border-ink px-4 py-6 text-center font-semibold text-muted-foreground">
                        No purchases yet. Review cards to earn credits, then
                        spend them here.
                    </p>
                ) : (
                    <LedgerList
                        rows={purchases.map((purchase) => ({
                            ...purchase,
                            detail: formatDate(purchase.created_at),
                            amountLabel: `−${purchase.amount.toFixed(2)}`,
                            tone: 'spend' as const,
                        }))}
                    />
                )}
            </div>

            {earnings.length > 0 && (
                <div className="space-y-6">
                    <Heading
                        variant="small"
                        title="Recent earnings"
                        description="Your last few reviews. Cards you were likely to forget pay more."
                    />

                    <LedgerList
                        rows={earnings.map((earning) => ({
                            ...earning,
                            detail: earningDetail(earning),
                            amountLabel: `+${earning.amount.toFixed(2)}`,
                            tone: 'earn' as const,
                        }))}
                    />
                </div>
            )}
        </>
    );
}

function BalanceSticker({ balance }: { balance: number }) {
    return (
        <div className="flex items-center gap-4 sticker bg-sunny px-5 py-6 text-ink sm:gap-6 sm:px-8">
            <span className="grid size-16 shrink-0 -rotate-6 place-items-center rounded-full border-[3px] border-ink bg-card text-card-foreground shadow-pop-sm sm:size-20">
                <Coins className="size-8 sm:size-10" strokeWidth={2.5} />
            </span>
            <div className="min-w-0">
                <p className="font-bold">Your balance</p>
                <p className="font-display text-5xl leading-none font-extrabold tabular-nums sm:text-6xl">
                    {balance.toFixed(2)}
                </p>
                <p className="mt-2 text-sm font-semibold">
                    Every review pays 1 credit, up to 5 for a card you were
                    about to forget.
                </p>
            </div>
        </div>
    );
}

type LedgerRow = {
    id: number;
    description: string;
    detail: string;
    amountLabel: string;
    tone: 'earn' | 'spend';
};

function LedgerList({ rows }: { rows: LedgerRow[] }) {
    return (
        <ul className="divide-y-2 divide-dashed divide-ink/30 sticker">
            {rows.map((row) => (
                <li
                    key={row.id}
                    className="flex items-center justify-between gap-3 px-4 py-3"
                >
                    <div className="min-w-0">
                        {/* Typed by hand, so it can be in any script. */}
                        <p dir="auto" className="font-bold break-words">
                            {row.description}
                        </p>
                        <p className="text-sm text-muted-foreground">
                            {row.detail}
                        </p>
                    </div>
                    <span
                        className={cn(
                            'shrink-0 rounded-full border-2 border-ink px-2.5 py-1 text-sm font-extrabold tabular-nums shadow-pop-sm',
                            row.tone === 'earn'
                                ? 'bg-mint text-ink'
                                : 'bg-card',
                        )}
                    >
                        {row.amountLabel}
                    </span>
                </li>
            ))}
        </ul>
    );
}

function earningDetail(earning: CreditEarning): string {
    const recall =
        earning.recall_before === null
            ? 'no recall score'
            : `${Math.round(earning.recall_before * 100)}% recall`;

    return `${recall}, ${formatDate(earning.created_at)}`;
}

function formatDate(iso: string | null): string {
    return iso ? new Date(iso).toLocaleDateString() : '';
}

Credits.layout = {
    breadcrumbs: [
        {
            title: 'Credits',
            href: editCredits(),
        },
    ],
};
