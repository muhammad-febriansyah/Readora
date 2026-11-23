import { usePage } from '@inertiajs/react';

import AppLogoIcon from '@/components/app-logo-icon';

export default function AppLogo() {
    const { name, site } = usePage().props;

    return (
        <>
            {site.logo_url ? (
                <img src={site.logo_url} alt="" className="aspect-square size-9 shrink-0 rounded-xl object-contain" />
            ) : (
                <div className="flex aspect-square size-9 shrink-0 items-center justify-center rounded-xl bg-sidebar-primary text-sidebar-primary-foreground">
                    <AppLogoIcon className="size-5 fill-current text-white" />
                </div>
            )}
            <div className="ml-1 grid flex-1 text-left group-data-[collapsible=icon]:hidden">
                <span className="truncate text-base leading-tight font-bold tracking-tight">
                    {name}
                </span>
            </div>
        </>
    );
}
