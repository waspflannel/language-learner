import { Form, Head, Link } from '@inertiajs/react';
import { MessagesSquare, Sparkles } from 'lucide-react';
import { useState } from 'react';
import ChatController from '@/actions/App/Http/Controllers/ChatController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { languageSuggestions } from '@/lib/languages';
import type { ChatLevel, ChatSummary } from '@/types/models';

const accents = ['bg-sky', 'bg-sunny', 'bg-mint', 'bg-coral', 'bg-grape'];

const topicIdeas = [
    'Ordering coffee',
    'Taking a taxi',
    'At the market',
    'Meeting a neighbour',
    'Buying clothes',
];

export default function ChatIndex({
    chats,
    defaultLanguage,
    levels,
    aiEnabled,
}: {
    chats: ChatSummary[];
    defaultLanguage: string;
    levels: ChatLevel[];
    aiEnabled: boolean;
}) {
    return (
        <>
            <Head title="Chat" />

            <h1 className="mb-8 font-display text-3xl font-extrabold">Chat</h1>

            <StartForm
                defaultLanguage={defaultLanguage}
                levels={levels}
                aiEnabled={aiEnabled}
            />

            <h2 className="mt-10 mb-4 font-display text-2xl font-extrabold">
                Your chats
            </h2>

            {chats.length === 0 ? (
                <EmptyState />
            ) : (
                <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    {chats.map((chat, index) => (
                        <ChatCard
                            key={chat.id}
                            chat={chat}
                            accent={accents[index % accents.length]}
                        />
                    ))}
                </div>
            )}
        </>
    );
}

function StartForm({
    defaultLanguage,
    levels,
    aiEnabled,
}: {
    defaultLanguage: string;
    levels: ChatLevel[];
    aiEnabled: boolean;
}) {
    const [topic, setTopic] = useState('');

    return (
        <Form
            {...ChatController.store.form()}
            className="space-y-5 sticker p-6 sm:p-8"
        >
            {({ processing, errors }) => (
                <>
                    <p className="text-muted-foreground">
                        Role-play a short scene in your language, with a tutor
                        on the side to ask anything in English.
                    </p>

                    {!aiEnabled && (
                        <p className="rounded-2xl border-2 border-ink bg-secondary px-4 py-3 font-semibold text-secondary-foreground">
                            AI is switched off. Add{' '}
                            <code className="font-mono">ANTHROPIC_API_KEY</code>{' '}
                            to <code className="font-mono">.env</code> to start
                            a chat.
                        </p>
                    )}

                    <div className="grid gap-5 sm:grid-cols-2">
                        <div className="grid content-start gap-2">
                            <Label htmlFor="language">Language</Label>
                            <Input
                                id="language"
                                name="language"
                                required
                                list="language-suggestions"
                                defaultValue={defaultLanguage}
                            />
                            <datalist id="language-suggestions">
                                {languageSuggestions.map((suggestion) => (
                                    <option
                                        key={suggestion}
                                        value={suggestion}
                                    />
                                ))}
                            </datalist>
                            <InputError message={errors.language} />
                        </div>

                        <fieldset className="grid content-start gap-2">
                            <legend className="mb-2 text-sm font-medium">
                                Level
                            </legend>
                            <div className="flex flex-wrap gap-3">
                                {levels.map((level, index) => (
                                    <label
                                        key={level}
                                        className="cursor-pointer"
                                    >
                                        <input
                                            type="radio"
                                            name="level"
                                            value={level}
                                            defaultChecked={index === 0}
                                            className="peer sr-only"
                                        />
                                        <span className="inline-block rounded-2xl border-2 border-ink bg-card px-4 py-2 font-bold capitalize shadow-pop-sm peer-checked:bg-grape peer-checked:text-white peer-focus-visible:ring-[3px] peer-focus-visible:ring-ring/50">
                                            {level}
                                        </span>
                                    </label>
                                ))}
                            </div>
                            <InputError message={errors.level} />
                        </fieldset>
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="topic">Situation (optional)</Label>
                        <Input
                            id="topic"
                            name="topic"
                            value={topic}
                            onChange={(event) => setTopic(event.target.value)}
                            placeholder="Leave empty for an everyday surprise"
                        />
                        <div className="flex flex-wrap gap-2 pt-1">
                            {topicIdeas.map((idea) => (
                                <button
                                    key={idea}
                                    type="button"
                                    onClick={() => setTopic(idea)}
                                    className="rounded-full border-2 border-ink bg-card px-3 py-1 text-sm font-bold hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                                >
                                    {idea}
                                </button>
                            ))}
                        </div>
                        <InputError message={errors.topic} />
                    </div>

                    {errors.generation && (
                        <div
                            role="alert"
                            className="rounded-2xl border-2 border-ink bg-coral/20 px-4 py-3 font-semibold"
                        >
                            Oops! {errors.generation}
                        </div>
                    )}

                    {processing && (
                        <div
                            role="status"
                            className="flex items-center gap-3 rounded-2xl border-2 border-ink bg-sunny/30 px-4 py-3"
                        >
                            <Spinner className="size-6" />
                            <span className="font-display text-lg font-bold">
                                Writing your scenario…
                            </span>
                        </div>
                    )}

                    <Button size="lg" disabled={!aiEnabled || processing}>
                        {processing ? <Spinner /> : <Sparkles />}
                        {processing ? 'Starting…' : 'Start chat'}
                    </Button>
                </>
            )}
        </Form>
    );
}

function ChatCard({ chat, accent }: { chat: ChatSummary; accent: string }) {
    return (
        <Link
            href={ChatController.show(chat.id)}
            className="group flex flex-col overflow-hidden sticker transition-transform hover:-translate-y-0.5 focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
        >
            <div className={`h-3 border-b-[3px] border-ink ${accent}`} />
            <div className="flex flex-1 flex-col gap-3 p-5">
                <h3 className="font-display text-xl font-extrabold break-words">
                    {chat.title}
                </h3>
                <p className="line-clamp-2 text-muted-foreground">
                    {chat.excerpt}
                </p>
                <div className="mt-auto flex flex-wrap items-center gap-x-3 gap-y-1 pt-1 text-sm text-muted-foreground">
                    <span>{chat.language}</span>
                    <span className="capitalize">{chat.level}</span>
                    <span>
                        {chat.message_count}{' '}
                        {chat.message_count === 1 ? 'message' : 'messages'}
                    </span>
                    {chat.updated_at && (
                        <span>
                            {new Date(chat.updated_at).toLocaleDateString()}
                        </span>
                    )}
                </div>
            </div>
        </Link>
    );
}

function EmptyState() {
    return (
        <div className="mx-auto max-w-md space-y-4 sticker p-8 text-center">
            <span className="mx-auto flex size-16 -rotate-6 items-center justify-center rounded-2xl border-[3px] border-ink bg-mint shadow-pop-sm">
                <MessagesSquare className="size-8 text-ink" strokeWidth={2.5} />
            </span>
            <h3 className="font-display text-2xl font-extrabold">
                No chats yet
            </h3>
            <p className="text-muted-foreground">
                Start one above. The AI sets the scene and says the first line.
            </p>
        </div>
    );
}
