import { Form, Head } from '@inertiajs/react';
import CsvImportController from '@/actions/App/Http/Controllers/CsvImportController';
import InputError from '@/components/input-error';
import { TargetText } from '@/components/target-text';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import type { Deck } from '@/types/models';

type RowStatus = 'ok' | 'duplicate' | 'error';

type PreviewRow = {
    line: number;
    word: string;
    romanized: string | null;
    translation: string;
    part_of_speech: string | null;
    status: RowStatus;
    error: string | null;
};

const statusStyles: Record<RowStatus, { label: string; className: string }> = {
    ok: { label: 'Ready', className: 'bg-mint' },
    duplicate: { label: 'Duplicate', className: 'bg-sunny' },
    error: { label: 'Error', className: 'bg-coral' },
};

export default function ImportCards({
    deck,
    csv,
    rows,
    counts,
}: {
    deck: Deck;
    csv?: string;
    rows?: PreviewRow[];
    counts?: Record<RowStatus, number>;
}) {
    return (
        <>
            <Head title={`Import into ${deck.name}`} />

            <div className="mx-auto w-full max-w-4xl space-y-6 p-4">
                <h1 className="text-3xl">Import cards into {deck.name}</h1>

                <section className="space-y-3 sticker p-5">
                    <p>
                        Upload a CSV file or paste rows below. Columns are{' '}
                        <strong>word, romanized, translation</strong>, plus an
                        optional <strong>part of speech</strong>. A header row
                        is fine but not required.
                    </p>
                    {/* CSV columns always run left to right, even when a line starts with Arabic. */}
                    <pre
                        dir="ltr"
                        className="rounded-2xl border-2 border-ink bg-sky/30 p-3 font-mono text-sm"
                    >
                        {'بيت,beit,house\nكتاب,kitaab,book,noun\nقطة,,cat'}
                    </pre>
                </section>

                <Form
                    {...CsvImportController.preview.form(deck.id)}
                    className="space-y-4 sticker p-5"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="file">CSV file</Label>
                                <input
                                    id="file"
                                    name="file"
                                    type="file"
                                    accept=".csv,.txt,text/csv,text/plain"
                                    className="block w-full text-sm file:mr-3 file:rounded-xl file:border-2 file:border-ink file:bg-sunny file:px-4 file:py-2 file:font-bold"
                                />
                                <InputError message={errors.file} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="csv">Or paste rows</Label>
                                <textarea
                                    id="csv"
                                    name="csv"
                                    dir="ltr"
                                    rows={6}
                                    defaultValue={csv}
                                    placeholder="بيت,beit,house"
                                    className="w-full rounded-2xl border-2 border-ink bg-card p-3 font-mono text-sm"
                                />
                                <InputError message={errors.csv} />
                            </div>

                            <Button
                                size="lg"
                                disabled={processing}
                                className="w-full sm:w-auto"
                            >
                                Preview
                            </Button>
                        </>
                    )}
                </Form>

                {rows && counts && (
                    <section className="space-y-4 sticker p-5">
                        <h2 className="text-2xl">Preview</h2>

                        <div className="flex flex-wrap gap-2 text-sm font-bold">
                            {(Object.keys(statusStyles) as RowStatus[]).map(
                                (status) => (
                                    <span
                                        key={status}
                                        className={`rounded-full border-2 border-ink px-3 py-1 text-ink ${statusStyles[status].className}`}
                                    >
                                        {counts[status]}{' '}
                                        {statusStyles[
                                            status
                                        ].label.toLowerCase()}
                                    </span>
                                ),
                            )}
                        </div>

                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead>
                                    <tr className="border-b-2 border-ink">
                                        <th className="p-2">Line</th>
                                        <th className="p-2">Word</th>
                                        <th className="p-2">Romanized</th>
                                        <th className="p-2">Translation</th>
                                        <th className="p-2">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {rows.map((row) => (
                                        <tr
                                            key={row.line}
                                            className="border-b border-ink/20 align-top"
                                        >
                                            <td className="p-2">{row.line}</td>
                                            <TargetText
                                                as="td"
                                                className="p-2 text-lg"
                                            >
                                                {row.word}
                                            </TargetText>
                                            <td className="p-2">
                                                {row.romanized}
                                            </td>
                                            <td className="p-2">
                                                {row.translation}
                                            </td>
                                            <td className="p-2">
                                                <span
                                                    className={`inline-block rounded-full border-2 border-ink px-2 py-0.5 text-xs font-bold text-ink ${statusStyles[row.status].className}`}
                                                >
                                                    {
                                                        statusStyles[row.status]
                                                            .label
                                                    }
                                                </span>
                                                {row.error && (
                                                    <p className="mt-1 text-xs">
                                                        {row.error}
                                                    </p>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <Form
                            {...CsvImportController.store.form(deck.id)}
                            className="space-y-2"
                        >
                            {({ processing }) => (
                                <>
                                    <input
                                        type="hidden"
                                        name="csv"
                                        value={csv ?? ''}
                                    />
                                    <Button
                                        size="lg"
                                        disabled={processing || counts.ok === 0}
                                        className="w-full sm:w-auto"
                                    >
                                        Import {counts.ok}{' '}
                                        {counts.ok === 1 ? 'card' : 'cards'}
                                    </Button>
                                    <p className="text-sm text-muted-foreground">
                                        Duplicates and rows with errors are
                                        skipped.
                                    </p>
                                </>
                            )}
                        </Form>
                    </section>
                )}
            </div>
        </>
    );
}
