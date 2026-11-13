import { TargetText } from '@/components/target-text';
import type { GeneratedSection } from '@/types/models';

// The block shapes App\Services\Generation\SectionGenerator validates and saves.
type Block =
    | { kind: 'table'; title: string; columns: string[]; rows: string[][] }
    | {
          kind: 'list';
          title: string;
          items: {
              target: string;
              romanized: string;
              translation: string;
              note: string;
          }[];
      }
    | { kind: 'text'; title: string; body: string }
    | {
          kind: 'pairs';
          title: string;
          items: { label: string; value: string }[];
      };

/**
 * Renders any generated section. Target-script fields (list targets, table
 * cells) get dir="auto" so Arabic reads right-to-left inside them. English
 * prose stays in normal LTR flow and the browser's bidi algorithm handles
 * Arabic words embedded in it; dir="auto" there would flip a sentence that
 * happens to start with an Arabic word.
 */
export function GeneratedSectionView({
    section,
}: {
    section: GeneratedSection;
}) {
    const blocks = (section.content as { blocks?: Block[] }).blocks;

    if (!blocks) {
        return <p className="whitespace-pre-wrap">{section.rendered}</p>;
    }

    return (
        <div className="space-y-5">
            {blocks.map((block, index) => (
                <div key={index} className="space-y-2">
                    {block.title && (
                        <h4 className="font-display text-lg font-bold">
                            {block.title}
                        </h4>
                    )}
                    <BlockBody block={block} />
                </div>
            ))}
        </div>
    );
}

function BlockBody({ block }: { block: Block }) {
    switch (block.kind) {
        case 'table':
            return <TableBlock columns={block.columns} rows={block.rows} />;
        case 'list':
            return (
                <ul className="divide-y-2 divide-ink/15 overflow-hidden rounded-2xl border-[3px] border-ink bg-card">
                    {block.items.map((item, index) => (
                        <li key={index} className="space-y-0.5 px-4 py-3">
                            <TargetText as="p" className="text-2xl">
                                {item.target}
                            </TargetText>
                            {item.romanized && (
                                <p className="text-sm text-muted-foreground italic">
                                    {item.romanized}
                                </p>
                            )}
                            {item.translation && (
                                <p className="font-semibold">
                                    {item.translation}
                                </p>
                            )}
                            {item.note && (
                                <p className="text-sm text-muted-foreground">
                                    {item.note}
                                </p>
                            )}
                        </li>
                    ))}
                </ul>
            );
        case 'text':
            return (
                <p className="leading-relaxed whitespace-pre-line">
                    {block.body}
                </p>
            );
        case 'pairs':
            return (
                <dl className="grid grid-cols-1 gap-2 sm:grid-cols-[auto_1fr] sm:gap-x-4">
                    {block.items.map((item, index) => (
                        <div key={index} className="contents">
                            <dt className="pt-1 text-sm font-bold text-muted-foreground">
                                {item.label}
                            </dt>
                            <dd className="rounded-xl border-2 border-ink/20 bg-muted/40 px-3 py-1 target-text text-lg">
                                {item.value}
                            </dd>
                        </div>
                    ))}
                </dl>
            );
    }
}

function TableBlock({
    columns,
    rows,
}: {
    columns: string[];
    rows: string[][];
}) {
    return (
        <div className="overflow-x-auto rounded-2xl border-[3px] border-ink bg-card">
            <table className="w-full border-collapse text-left">
                <thead className="bg-sunny text-ink">
                    <tr>
                        {columns.map((column, index) => (
                            <th
                                key={index}
                                dir="auto"
                                className="border-b-[3px] border-ink px-3 py-2 text-sm font-extrabold whitespace-nowrap"
                            >
                                {column}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {rows.map((row, rowIndex) => (
                        <tr
                            key={rowIndex}
                            className="border-t-2 border-ink/15 first:border-t-0"
                        >
                            {row.map((cell, cellIndex) =>
                                cellIndex === 0 ? (
                                    <th
                                        key={cellIndex}
                                        scope="row"
                                        dir="auto"
                                        className="px-3 py-2 font-bold whitespace-nowrap text-muted-foreground"
                                    >
                                        {cell}
                                    </th>
                                ) : (
                                    <TargetText
                                        key={cellIndex}
                                        as="td"
                                        className="px-3 py-2 text-lg"
                                    >
                                        {cell}
                                    </TargetText>
                                ),
                            )}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
