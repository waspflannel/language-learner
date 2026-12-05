import { Form, Head, Link, usePage } from '@inertiajs/react';
import { ArrowDown, ArrowUp } from 'lucide-react';
import SyncController from '@/actions/App/Http/Controllers/Settings/SyncController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import { edit as editSync, pull, push, resolve } from '@/routes/sync';

type ConflictRow = {
    id: number;
    table: string;
    deleted: { mine: boolean; theirs: boolean };
    mine: Record<string, unknown>;
    theirs: Record<string, unknown>;
};

type Props = {
    originUrl: string | null;
    hasApiKey: boolean;
    enabled: boolean;
    lastSyncedAt: string | null;
    lastError: string | null;
    conflicts: ConflictRow[];
};

const TABLE_LABELS: Record<string, string> = {
    settings: 'Study settings',
    decks: 'Deck',
    cards: 'Card',
    generated_sections: 'Card section',
    passages: 'Passage',
    script_reviews: 'Letter',
};

export default function Sync({
    originUrl,
    hasApiKey,
    enabled,
    lastSyncedAt,
    lastError,
    conflicts,
}: Props) {
    const { sync } = usePage().props;

    return (
        <>
            <Head title="Sync" />

            <h1 className="sr-only">Sync</h1>

            {enabled && sync && (
                <div className="space-y-6">
                    <Heading
                        variant="small"
                        title="Sync with origin"
                        description="Like git: pull origin's changes, push yours. Nothing moves until you tap."
                    />

                    <dl className="grid grid-cols-3 gap-4 text-sm">
                        <Stat label="To push" value={sync.to_push} />
                        <Stat label="To pull" value={sync.to_pull} />
                        <Stat
                            label="Conflicts"
                            value={conflicts.length}
                            warn={conflicts.length > 0}
                        />
                    </dl>

                    <div className="flex flex-wrap gap-3">
                        <Button variant="outline" asChild>
                            <Link href={pull()} as="button" preserveScroll>
                                <ArrowDown strokeWidth={2.5} />
                                Pull
                            </Link>
                        </Button>
                        <Button asChild disabled={conflicts.length > 0}>
                            <Link
                                href={push()}
                                as="button"
                                preserveScroll
                                disabled={conflicts.length > 0}
                            >
                                <ArrowUp strokeWidth={2.5} />
                                Push
                            </Link>
                        </Button>
                    </div>

                    <p className="text-sm text-muted-foreground">
                        {lastSyncedAt
                            ? `Last synced ${new Date(lastSyncedAt).toLocaleString()}.`
                            : 'Not synced yet.'}
                        {conflicts.length > 0 &&
                            ' Push is paused until every conflict below is resolved.'}
                    </p>

                    {lastError && (
                        <p className="text-sm font-bold text-coral">
                            {lastError}
                        </p>
                    )}
                </div>
            )}

            {conflicts.length > 0 && (
                <div className="space-y-6">
                    <Heading
                        variant="small"
                        title="Conflicts"
                        description="Edited here and on origin since your last pull. Pick the version to keep."
                    />

                    <ul className="divide-y divide-border">
                        {conflicts.map((conflict) => (
                            <ConflictItem
                                key={conflict.id}
                                conflict={conflict}
                            />
                        ))}
                    </ul>
                </div>
            )}

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Origin"
                    description="The cloud copy that holds the truth. Leave the URL empty to turn sync off."
                />

                <Form
                    {...SyncController.update.form()}
                    options={{ preserveScroll: true }}
                    resetOnSuccess={['api_key']}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="origin_url">Origin URL</Label>
                                <Input
                                    id="origin_url"
                                    name="origin_url"
                                    type="url"
                                    placeholder="https://learner.example.com"
                                    defaultValue={originUrl ?? ''}
                                />
                                <InputError message={errors.origin_url} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="api_key">API key</Label>
                                <Input
                                    id="api_key"
                                    name="api_key"
                                    type="password"
                                    autoComplete="off"
                                    placeholder={
                                        hasApiKey
                                            ? '•••••••• saved, type to replace'
                                            : 'SYNC_API_KEY from origin'
                                    }
                                />
                                <InputError message={errors.api_key} />
                            </div>

                            <Button disabled={processing}>
                                Save sync settings
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

function Stat({
    label,
    value,
    warn = false,
}: {
    label: string;
    value: number;
    warn?: boolean;
}) {
    return (
        <div>
            <dt className="text-muted-foreground">{label}</dt>
            <dd
                className={cn(
                    'font-display text-2xl font-extrabold tabular-nums',
                    warn && 'text-coral',
                )}
            >
                {value}
            </dd>
        </div>
    );
}

function ConflictItem({ conflict }: { conflict: ConflictRow }) {
    const fields = Object.keys({ ...conflict.mine, ...conflict.theirs }).filter(
        (field) =>
            JSON.stringify(conflict.mine[field]) !==
            JSON.stringify(conflict.theirs[field]),
    );

    return (
        <li className="space-y-4 py-5 first:pt-0">
            <p className="font-bold">
                {TABLE_LABELS[conflict.table] ?? conflict.table}
                <span className="font-normal text-muted-foreground">
                    {' '}
                    · {title(conflict)}
                </span>
            </p>

            <div className="grid gap-4 sm:grid-cols-2">
                <Side
                    heading="Mine"
                    deleted={conflict.deleted.mine}
                    data={conflict.mine}
                    fields={fields}
                />
                <Side
                    heading="Origin"
                    deleted={conflict.deleted.theirs}
                    data={conflict.theirs}
                    fields={fields}
                />
            </div>

            <div className="flex flex-wrap gap-2">
                <ResolveButton conflict={conflict} keep="mine">
                    Keep mine
                </ResolveButton>
                <ResolveButton conflict={conflict} keep="theirs">
                    Keep origin's
                </ResolveButton>
            </div>
        </li>
    );
}

function Side({
    heading,
    deleted,
    data,
    fields,
}: {
    heading: string;
    deleted: boolean;
    data: Record<string, unknown>;
    fields: string[];
}) {
    return (
        <div className="space-y-2 border-l-2 border-border pl-3">
            <p className="text-sm text-muted-foreground">{heading}</p>
            {deleted ? (
                <p className="text-sm font-bold text-coral">Deleted</p>
            ) : (
                <dl className="space-y-1 text-sm">
                    {fields.map((field) => (
                        <div key={field}>
                            <dt className="text-muted-foreground">
                                {field.replaceAll('_', ' ')}
                            </dt>
                            <dd dir="auto" className="break-words">
                                {display(data[field])}
                            </dd>
                        </div>
                    ))}
                </dl>
            )}
        </div>
    );
}

function ResolveButton({
    conflict,
    keep,
    children,
}: {
    conflict: ConflictRow;
    keep: 'mine' | 'theirs';
    children: React.ReactNode;
}) {
    return (
        <Button variant="outline" size="sm" asChild>
            <Link
                href={resolve(conflict.id)}
                as="button"
                data={{ keep }}
                preserveScroll
            >
                {children}
            </Link>
        </Button>
    );
}

function title(conflict: ConflictRow): string {
    const data = { ...conflict.theirs, ...conflict.mine };

    for (const key of ['word', 'name', 'title', 'item_key', 'type']) {
        if (typeof data[key] === 'string') {
            return data[key];
        }
    }

    return 'your settings';
}

function display(value: unknown): string {
    if (value === null || value === undefined || value === '') {
        return '—';
    }

    return typeof value === 'string' ? value : JSON.stringify(value);
}

Sync.layout = {
    breadcrumbs: [
        {
            title: 'Sync',
            href: editSync(),
        },
    ],
};
