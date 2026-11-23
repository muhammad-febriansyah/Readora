import type { AdminNotification } from '@/types/admin-books';
import type { Auth } from '@/types/auth';
import type { SiteBranding } from '@/types/settings';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            site: SiteBranding;
            auth: Auth;
            sidebarOpen: boolean;
            notificationCount: number;
            notifications?: AdminNotification[];
            [key: string]: unknown;
        };
    }
}
