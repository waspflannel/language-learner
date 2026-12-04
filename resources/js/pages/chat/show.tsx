import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, RotateCcw, Send, Trash2 } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import ChatController from '@/actions/App/Http/Controllers/ChatController';
import ChatMessageController from '@/actions/App/Http/Controllers/ChatMessageController';
import { ConfirmDelete } from '@/components/deck-confirm-delete';
import { TargetText } from '@/components/target-text';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import type { ChatMessage, ChatSession } from '@/types/models';

type Thread = 'scenario' | 'tutor';

export default function ChatShow({
    chat,
    maxMessageLength,
    aiEnabled,
}: {
    chat: ChatSession;
    maxMessageLength: number;
    aiEnabled: boolean;
}) {
    const [tab, setTab] = useState<Thread>('scenario');

    return (
        <>
            <Head title={chat.title} />

            <div className="space-y-6">
                <Link
                    href={ChatController.index()}
                    className="inline-flex items-center gap-2 rounded-xl font-bold text-muted-foreground hover:text-foreground"
                >
                    <ArrowLeft className="size-5" strokeWidth={3} />
                    Chat
                </Link>

                <div className="space-y-3 sticker p-5 sm:p-6">
                    <div className="flex flex-wrap items-start justify-between gap-3">
                        <h1 className="min-w-0 flex-1 font-display text-2xl font-extrabold break-words lg:text-3xl">
                            {chat.title}
                        </h1>
                        <ConfirmDelete
                            title="Delete this chat?"
                            description="The scenario and both conversations will be gone for good."
                            form={ChatController.destroy.form(chat.id)}
                        >
                            <Button variant="outline">
                                <Trash2 /> Delete
                            </Button>
                        </ConfirmDelete>
                    </div>
                    <div className="hidden space-y-3 lg:block">
                        <p className="break-words">{chat.setting}</p>
                        <div className="flex flex-wrap gap-x-4 gap-y-1 text-sm">
                            <span>
                                <strong>You:</strong> {chat.user_role}
                            </span>
                            <span>
                                <strong>Them:</strong> {chat.partner_role}
                            </span>
                            <span className="text-muted-foreground capitalize">
                                {chat.level}
                            </span>
                            <span className="text-muted-foreground">
                                {chat.language}
                            </span>
                        </div>
                    </div>
                    {!aiEnabled && (
                        <p className="rounded-2xl border-2 border-ink bg-secondary px-4 py-3 font-semibold text-secondary-foreground">
                            AI is switched off. Add{' '}
                            <code className="font-mono">ANTHROPIC_API_KEY</code>{' '}
                            to <code className="font-mono">.env</code> to keep
                            chatting.
                        </p>
                    )}
                </div>

                <div
                    role="group"
                    aria-label="Which conversation"
                    className="flex rounded-2xl border-2 border-ink bg-muted p-1 lg:hidden"
                >
                    <TabButton
                        active={tab === 'scenario'}
                        onClick={() => setTab('scenario')}
                    >
                        Scenario
                    </TabButton>
                    <TabButton
                        active={tab === 'tutor'}
                        onClick={() => setTab('tutor')}
                    >
                        Tutor
                    </TabButton>
                </div>

                <div className="grid gap-6 lg:grid-cols-2">
                    <Pane
                        thread="scenario"
                        heading="Scenario"
                        chatId={chat.id}
                        messages={chat.scenario}
                        visible={tab === 'scenario'}
                        maxLength={maxMessageLength}
                        disabled={!aiEnabled}
                        placeholder="Answer in your language…"
                        brief={
                            // Below lg the brief lives in the history so the composer stays on screen.
                            <div className="space-y-1 rounded-2xl bg-muted px-4 py-3 text-sm text-muted-foreground lg:hidden">
                                <p className="break-words">{chat.setting}</p>
                                <p>
                                    <strong>You:</strong> {chat.user_role} ·{' '}
                                    <strong>Them:</strong> {chat.partner_role}
                                </p>
                            </div>
                        }
                    />
                    <Pane
                        thread="tutor"
                        heading="Tutor"
                        chatId={chat.id}
                        messages={chat.tutor}
                        visible={tab === 'tutor'}
                        maxLength={maxMessageLength}
                        disabled={!aiEnabled}
                        placeholder="Ask anything in English…"
                    />
                </div>
            </div>
        </>
    );
}

/**
 * One conversation. A message is only saved once the AI answers, so while it
 * is pending it shows as a faded bubble, and on failure the text goes back
 * into the composer with a "Try again" button that re-sends it.
 */
function Pane({
    thread,
    heading,
    chatId,
    messages,
    visible,
    maxLength,
    disabled,
    placeholder,
    brief,
}: {
    thread: Thread;
    heading: string;
    chatId: number;
    messages: ChatMessage[];
    visible: boolean;
    maxLength: number;
    disabled: boolean;
    placeholder: string;
    brief?: React.ReactNode;
}) {
    const [draft, setDraft] = useState('');
    const [pending, setPending] = useState<string | null>(null);
    const [failed, setFailed] = useState<string | null>(null);
    const listRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        const list = listRef.current;

        if (list) {
            list.scrollTop = list.scrollHeight;
        }
    }, [messages.length, pending, visible]);

    const send = (text: string) => {
        const content = text.trim();

        if (content === '' || pending !== null) {
            return;
        }

        const action =
            thread === 'scenario'
                ? ChatMessageController.scenario(chatId)
                : ChatMessageController.tutor(chatId);

        const fail = (error: string) => {
            setDraft(content);
            setFailed(error);
        };

        setPending(content);
        setFailed(null);
        setDraft('');

        router.post(
            action,
            { content },
            {
                async: true,
                preserveScroll: true,
                preserveState: true,
                onError: (errors) =>
                    fail(
                        errors[thread] ??
                            errors.content ??
                            'Something went wrong.',
                    ),
                // Returning false skips Inertia's error page so the text stays in the composer.
                onNetworkError: () => {
                    fail(
                        "Couldn't reach the app. Check it's running and try again.",
                    );

                    return false;
                },
                onHttpException: () => {
                    fail('Something went wrong. Try again.');

                    return false;
                },
                onFinish: () => setPending(null),
            },
        );
    };

    return (
        <section
            aria-label={heading}
            className={cn(
                'h-[calc(100dvh-24rem)] min-h-[18rem] min-w-0 flex-col overflow-hidden sticker lg:flex lg:h-[34rem]',
                visible ? 'flex' : 'hidden',
            )}
        >
            <h2 className="border-b-[3px] border-ink px-5 py-3 font-display text-xl font-extrabold">
                {heading}
            </h2>

            <div
                ref={listRef}
                className="flex flex-1 flex-col gap-3 overflow-y-auto p-4"
            >
                {brief}
                {messages.length === 0 && pending === null && (
                    <p className="m-auto max-w-xs text-center text-muted-foreground">
                        Stuck on a word or not sure what to say? Ask here.
                    </p>
                )}
                {messages.map((message) => (
                    <Bubble
                        key={message.id}
                        mine={message.role === 'user'}
                        thread={thread}
                    >
                        {message.content}
                    </Bubble>
                ))}
                {pending !== null && (
                    <>
                        <Bubble mine thread={thread} faded>
                            {pending}
                        </Bubble>
                        <TypingBubble />
                    </>
                )}
            </div>

            {failed && (
                <div
                    role="alert"
                    className="mx-4 mb-3 flex flex-wrap items-center justify-between gap-2 rounded-2xl border-2 border-ink bg-coral/20 px-4 py-2 font-semibold"
                >
                    <span className="min-w-0 break-words">Oops! {failed}</span>
                    <Button
                        size="sm"
                        variant="outline"
                        onClick={() => send(draft)}
                    >
                        <RotateCcw /> Try again
                    </Button>
                </div>
            )}

            <form
                className="flex items-end gap-2 border-t-[3px] border-ink p-3"
                onSubmit={(event) => {
                    event.preventDefault();
                    send(draft);
                }}
            >
                <textarea
                    aria-label={`Message to ${heading.toLowerCase()}`}
                    value={draft}
                    onChange={(event) => setDraft(event.target.value)}
                    onKeyDown={(event) => {
                        if (event.key === 'Enter' && !event.shiftKey) {
                            event.preventDefault();
                            send(draft);
                        }
                    }}
                    rows={2}
                    maxLength={maxLength}
                    dir="auto"
                    disabled={disabled}
                    placeholder={placeholder}
                    className={cn(
                        'min-w-0 flex-1 resize-none rounded-xl border-2 border-input bg-transparent px-3 py-2 text-base outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50',
                        thread === 'scenario' && 'font-display text-lg',
                    )}
                />
                <Button
                    type="submit"
                    size="lg"
                    aria-label="Send"
                    disabled={
                        disabled || pending !== null || draft.trim() === ''
                    }
                >
                    <Send />
                </Button>
            </form>
        </section>
    );
}

function Bubble({
    mine,
    thread,
    faded = false,
    children,
}: {
    mine: boolean;
    thread: Thread;
    faded?: boolean;
    children: string;
}) {
    const className = cn(
        'max-w-[85%] rounded-2xl border-2 border-ink px-4 py-2 break-words whitespace-pre-wrap',
        mine ? 'self-end bg-grape text-white' : 'self-start bg-card',
        faded && 'opacity-60',
    );

    return thread === 'scenario' ? (
        <TargetText as="div" className={cn(className, 'font-display text-lg')}>
            {children}
        </TargetText>
    ) : (
        <div dir="auto" className={className}>
            {children}
        </div>
    );
}

function TypingBubble() {
    return (
        <div
            role="status"
            aria-label="Typing"
            className="flex gap-1 self-start rounded-2xl border-2 border-ink bg-card px-4 py-3"
        >
            {[0, 150, 300].map((delay) => (
                <span
                    key={delay}
                    style={{ animationDelay: `${delay}ms` }}
                    className="size-2 animate-bounce rounded-full bg-ink motion-reduce:animate-none"
                />
            ))}
        </div>
    );
}

function TabButton({
    active,
    onClick,
    children,
}: {
    active: boolean;
    onClick: () => void;
    children: React.ReactNode;
}) {
    return (
        <button
            type="button"
            aria-pressed={active}
            onClick={onClick}
            className={cn(
                'flex-1 rounded-xl px-3 py-1.5 font-bold focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none',
                active
                    ? 'border-2 border-ink bg-card shadow-pop-sm'
                    : 'border-2 border-transparent text-muted-foreground hover:text-foreground',
            )}
        >
            {children}
        </button>
    );
}
