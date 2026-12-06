import { Form, Head } from '@inertiajs/react';
import { ArrowRight, KeyRound } from 'lucide-react';
import AccessController from '@/actions/App/Http/Controllers/AccessController';
import { Spinner } from '@/components/ui/spinner';

// One quiet page, outside the app shell: the browser proves it has the key once, then it's remembered.
export default function Access() {
    return (
        <>
            <Head title="Welcome back" />

            <main className="relative flex min-h-svh items-center justify-center overflow-hidden bg-background px-4 text-foreground">
                <div
                    aria-hidden
                    className="pointer-events-none absolute top-1/2 left-1/2 size-[36rem] -translate-x-1/2 -translate-y-1/2 rounded-full bg-primary/15 blur-3xl"
                />

                <div className="relative w-full max-w-sm animate-in duration-300 ease-out fade-in slide-in-from-bottom-2 motion-reduce:animate-none">
                    <div className="mb-8 flex size-11 items-center justify-center rounded-full bg-primary/10 text-primary">
                        <KeyRound className="size-5" aria-hidden />
                    </div>

                    <h1 className="font-display text-3xl font-bold tracking-tight">
                        Welcome back
                    </h1>
                    <p className="mt-2 text-muted-foreground">
                        Enter your access key once and this browser will
                        remember it.
                    </p>

                    <Form
                        {...AccessController.store.form()}
                        resetOnError
                        className="mt-8"
                    >
                        {({ processing, errors }) => (
                            <>
                                <label htmlFor="key" className="sr-only">
                                    Access key
                                </label>
                                <div className="flex items-center gap-2 rounded-full bg-card/70 p-1.5 pl-5 shadow-sm ring-1 ring-foreground/10 backdrop-blur transition focus-within:ring-2 focus-within:ring-primary/60">
                                    <input
                                        id="key"
                                        name="key"
                                        type="password"
                                        autoComplete="current-password"
                                        autoFocus
                                        required
                                        placeholder="Access key"
                                        aria-invalid={
                                            errors.key ? true : undefined
                                        }
                                        aria-describedby={
                                            errors.key ? 'key-error' : undefined
                                        }
                                        className="min-w-0 flex-1 bg-transparent py-2 text-base outline-none placeholder:text-muted-foreground"
                                    />
                                    <button
                                        type="submit"
                                        disabled={processing}
                                        aria-label="Unlock"
                                        className="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary text-primary-foreground transition hover:opacity-90 active:scale-95 disabled:opacity-60"
                                    >
                                        {processing ? (
                                            <Spinner />
                                        ) : (
                                            <ArrowRight
                                                className="size-5"
                                                aria-hidden
                                            />
                                        )}
                                    </button>
                                </div>
                                <p
                                    id="key-error"
                                    role="alert"
                                    className="mt-3 min-h-5 pl-5 text-sm text-destructive"
                                >
                                    {errors.key}
                                </p>
                            </>
                        )}
                    </Form>
                </div>
            </main>
        </>
    );
}
