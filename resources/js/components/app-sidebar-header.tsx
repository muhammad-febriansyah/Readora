import { usePage } from '@inertiajs/react';
import { NotificationSheet } from '@/components/notification-sheet';
import { TopbarSearch } from '@/components/topbar-search';
import { TopbarUserMenu } from '@/components/topbar-user-menu';
import { SidebarTrigger } from '@/components/ui/sidebar';

export function AppSidebarHeader() {
    const { auth } = usePage().props;
    const isAdmin = auth.user?.role === 'admin';

    return (
        <header className="sticky top-0 z-10 flex h-16 shrink-0 items-center gap-2 bg-card px-4 md:gap-3 md:px-6">
            <SidebarTrigger className="-ml-1 size-9 shrink-0 rounded-lg" />
            <div className="min-w-0 flex-1">{isAdmin && <TopbarSearch />}</div>
            {isAdmin && <NotificationSheet />}
            <TopbarUserMenu />
        </header>
    );
}
