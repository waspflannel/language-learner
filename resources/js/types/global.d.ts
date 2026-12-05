import type { Auth } from '@/types/auth';
import type { SyncBadge } from '@/types/models';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            sidebarOpen: boolean;
            sync: SyncBadge | null;
            [key: string]: unknown;
        };
    }
}
