import { createInertiaApp } from '@inertiajs/react';
import { PageLoadingIndicator } from '@/components/page-loading-indicator';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import SettingsLayout from '@/layouts/settings/layout';

const siteName = (): string =>
    document.querySelector<HTMLMetaElement>('meta[name="application-name"]')?.content || import.meta.env.VITE_APP_NAME || 'Laravel';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${siteName()}` : siteName()),
    layout: (name) => {
        switch (true) {
            case ['welcome', 'landing', 'page'].includes(name):
            case name.startsWith('blog/'):
                return null;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    strictMode: true,
    withApp(app) {
        return (
            <TooltipProvider delayDuration={0}>
                {app}
                <PageLoadingIndicator />
                <Toaster />
            </TooltipProvider>
        );
    },
    progress: false,
});
