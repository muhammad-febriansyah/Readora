import { Link } from '@inertiajs/react';
import type { PropsWithChildren } from 'react';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { ADMIN_FIELD_STYLES } from '@/lib/admin';
import { cn, toUrl } from '@/lib/utils';
import { edit } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import type { NavItem } from '@/types';

const sidebarNavItems: NavItem[] = [
    {
        title: 'Profil',
        href: edit(),
        icon: null,
    },
    {
        title: 'Keamanan',
        href: editSecurity(),
        icon: null,
    },
];

export default function SettingsLayout({ children }: PropsWithChildren) {
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const activeItem = sidebarNavItems.find((item) => isCurrentOrParentUrl(item.href)) ?? sidebarNavItems[0];

    return (
        <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
            <PageHeader
                title="Pengaturan Akun"
                description="Kelola profil dan keamanan akun kamu"
                breadcrumbs={[
                    { title: 'Pengaturan Akun', href: edit() },
                    { title: activeItem.title, href: activeItem.href },
                ]}
            />

            <div className="grid min-w-0 items-start gap-5 lg:grid-cols-[220px_minmax(0,1fr)]">
                <nav className="flex gap-2 lg:flex-col lg:gap-1" aria-label="Pengaturan akun">
                    {sidebarNavItems.map((item) => {
                        const isActive = isCurrentOrParentUrl(item.href);

                        return (
                            <Button
                                key={toUrl(item.href)}
                                variant={isActive ? 'default' : 'ghost'}
                                asChild
                                className={cn('h-10 justify-start rounded-xl px-3.5 shadow-none', !isActive && 'bg-card text-muted-foreground lg:bg-transparent')}
                            >
                                <Link href={item.href} aria-current={isActive ? 'page' : undefined}>
                                    {item.title}
                                </Link>
                            </Button>
                        );
                    })}
                </nav>

                <section className={cn('flex max-w-3xl min-w-0 flex-col gap-10 rounded-2xl bg-card p-5 sm:p-6', ADMIN_FIELD_STYLES)}>{children}</section>
            </div>
        </div>
    );
}
