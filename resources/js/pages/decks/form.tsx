import { Form, Head, Link } from '@inertiajs/react';
import DeckController from '@/actions/App/Http/Controllers/DeckController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Deck } from '@/types/models';

const languageSuggestions = [
    'Levantine Arabic',
    'Modern Standard Arabic',
    'Spanish',
    'French',
    'German',
    'Japanese',
];

export default function DeckForm({ deck }: { deck: Deck | null }) {
    const title = deck ? 'Edit deck' : 'New deck';
    const form = deck
        ? DeckController.update.form(deck.id)
        : DeckController.store.form();

    return (
        <>
            <Head title={title} />

            <div className="mx-auto max-w-xl sticker p-6 sm:p-8">
                <h1 className="mb-6 font-display text-3xl font-extrabold">
                    {title}
                </h1>

                <Form {...form} className="space-y-5">
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="name">Name</Label>
                                <Input
                                    id="name"
                                    name="name"
                                    required
                                    autoFocus
                                    defaultValue={deck?.name}
                                    placeholder="Everyday words"
                                />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="language">Language</Label>
                                <Input
                                    id="language"
                                    name="language"
                                    required
                                    list="language-suggestions"
                                    defaultValue={deck?.language}
                                    placeholder="Levantine Arabic"
                                />
                                <datalist id="language-suggestions">
                                    {languageSuggestions.map((language) => (
                                        <option
                                            key={language}
                                            value={language}
                                        />
                                    ))}
                                </datalist>
                                <InputError message={errors.language} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="description">Description</Label>
                                <textarea
                                    id="description"
                                    name="description"
                                    rows={3}
                                    defaultValue={deck?.description ?? ''}
                                    placeholder="What's this deck for? (optional)"
                                    className="rounded-xl border-2 border-input bg-transparent px-3 py-2 text-base outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm"
                                />
                                <InputError message={errors.description} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="new_cards_per_day">
                                    New cards per day
                                </Label>
                                <Input
                                    id="new_cards_per_day"
                                    name="new_cards_per_day"
                                    type="number"
                                    min={1}
                                    max={500}
                                    required
                                    defaultValue={deck?.new_cards_per_day ?? 20}
                                    className="w-32"
                                />
                                <InputError
                                    message={errors.new_cards_per_day}
                                />
                            </div>

                            <div className="flex flex-wrap gap-3 pt-2">
                                <Button size="lg" disabled={processing}>
                                    {deck ? 'Save deck' : 'Create deck'}
                                </Button>
                                <Button asChild size="lg" variant="outline">
                                    <Link
                                        href={
                                            deck
                                                ? DeckController.show(deck.id)
                                                : DeckController.index()
                                        }
                                    >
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
