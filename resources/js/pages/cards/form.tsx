import { Form, Head, Link } from '@inertiajs/react';
import CardController from '@/actions/App/Http/Controllers/CardController';
import DeckController from '@/actions/App/Http/Controllers/DeckController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { Card, Deck } from '@/types/models';

const partsOfSpeech = [
    'noun',
    'verb',
    'adjective',
    'adverb',
    'phrase',
    'other',
];
const noPartOfSpeech = 'none';

export default function CardForm({
    deck,
    card,
    langTag,
}: {
    deck: Deck;
    card: Card | null;
    // From LanguageRegistry, e.g. 'ar'; null for languages it doesn't know.
    langTag: string | null;
}) {
    const title = card ? 'Edit card' : 'Add a card';
    const form = card
        ? CardController.update.form(card.id)
        : CardController.store.form(deck.id);

    return (
        <>
            <Head title={title} />

            <div className="mx-auto max-w-xl sticker p-6 sm:p-8">
                <p className="text-sm text-muted-foreground">{deck.name}</p>
                <h1 className="mb-6 font-display text-3xl font-extrabold">
                    {title}
                </h1>

                <Form
                    {...form}
                    resetOnSuccess
                    transform={(data) => ({
                        ...data,
                        part_of_speech:
                            data.part_of_speech === noPartOfSpeech
                                ? null
                                : data.part_of_speech,
                    })}
                    className="space-y-5"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="word">Word</Label>
                                <Input
                                    id="word"
                                    name="word"
                                    dir="auto"
                                    lang={langTag ?? undefined}
                                    required
                                    maxLength={255}
                                    autoFocus
                                    defaultValue={card?.word}
                                    className="h-16 font-display text-3xl md:text-3xl"
                                />
                                <InputError message={errors.word} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="romanized">Romanized</Label>
                                <Input
                                    id="romanized"
                                    name="romanized"
                                    maxLength={255}
                                    defaultValue={card?.romanized ?? ''}
                                    placeholder="Optional"
                                />
                                <InputError message={errors.romanized} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="translation">Translation</Label>
                                <Input
                                    id="translation"
                                    name="translation"
                                    required
                                    maxLength={255}
                                    defaultValue={card?.translation}
                                />
                                <InputError message={errors.translation} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="part_of_speech">
                                    Part of speech
                                </Label>
                                <Select
                                    name="part_of_speech"
                                    defaultValue={
                                        card?.part_of_speech ?? noPartOfSpeech
                                    }
                                >
                                    <SelectTrigger
                                        id="part_of_speech"
                                        className="w-48"
                                    >
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value={noPartOfSpeech}>
                                            None
                                        </SelectItem>
                                        {partsOfSpeech.map((part) => (
                                            <SelectItem key={part} value={part}>
                                                {capitalize(part)}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <InputError message={errors.part_of_speech} />
                            </div>

                            <div className="flex flex-wrap gap-3 pt-2">
                                <Button size="lg" disabled={processing}>
                                    Save
                                </Button>
                                {!card && (
                                    <Button
                                        size="lg"
                                        variant="secondary"
                                        name="add_another"
                                        value="1"
                                        disabled={processing}
                                    >
                                        Save and add another
                                    </Button>
                                )}
                                <Button asChild size="lg" variant="outline">
                                    <Link href={DeckController.show(deck.id)}>
                                        Cancel
                                    </Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

function capitalize(text: string): string {
    return text.charAt(0).toUpperCase() + text.slice(1);
}
