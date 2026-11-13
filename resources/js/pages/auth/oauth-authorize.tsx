import { Head } from '@inertiajs/react';
import { Button } from '@/components/ui/button';

type Props = {
    client: { id: string | number; name: string };
    scopes: { id: string; description: string }[];
    redirectHost: string | null;
    authToken: string;
    state: string | null;
    csrfToken: string;
    approveUrl: string;
};

// Plain HTML forms, not Inertia visits: Passport answers with a redirect to the
// client's (external) callback URL, which an XHR visit can't follow.
export default function OAuthAuthorize({
    client,
    scopes,
    redirectHost,
    authToken,
    state,
    csrfToken,
    approveUrl,
}: Props) {
    const hidden = (
        <>
            <input type="hidden" name="_token" value={csrfToken} />
            <input type="hidden" name="state" value={state ?? ''} />
            <input type="hidden" name="client_id" value={client.id} />
            <input type="hidden" name="auth_token" value={authToken} />
        </>
    );

    return (
        <>
            <Head title="Authorize application" />

            <div className="space-y-6">
                <p className="text-center text-sm">
                    <span className="font-semibold">{client.name}</span> is
                    requesting access to your decks and cards.
                </p>

                {redirectHost && (
                    <p className="text-center text-sm">
                        After you approve, you'll be sent back to{' '}
                        <span className="font-semibold break-all">
                            {redirectHost}
                        </span>
                        . Only approve if you recognise it.
                    </p>
                )}

                {scopes.length > 0 && (
                    <div className="space-y-2">
                        <p className="text-sm font-medium">
                            This application will be able to:
                        </p>
                        <ul className="list-disc space-y-1 pl-5 text-sm text-muted-foreground">
                            {scopes.map((scope) => (
                                <li key={scope.id}>{scope.description}</li>
                            ))}
                        </ul>
                    </div>
                )}

                <div className="flex gap-3">
                    <form method="post" action={approveUrl} className="flex-1">
                        {hidden}
                        <input type="hidden" name="_method" value="DELETE" />
                        <Button
                            type="submit"
                            variant="outline"
                            className="w-full"
                        >
                            Deny
                        </Button>
                    </form>

                    <form method="post" action={approveUrl} className="flex-1">
                        {hidden}
                        <Button type="submit" className="w-full">
                            Approve
                        </Button>
                    </form>
                </div>
            </div>
        </>
    );
}

OAuthAuthorize.layout = {
    title: 'Authorize application',
    description:
        'An application wants to connect to your Language Learner account.',
};
