import { usePage } from '@inertiajs/react';

import AppLogoIcon from '@/components/app-logo-icon';

/**
 * The brand in the admin sidebar: an uploaded logo stands on its own and large; without one,
 * the default icon sits next to the site name.
 */
export default function AppLogo() {
    const { name, site } = usePage().props;

    if (site.logo_url) {
        return (
            <img
                src={site.logo_url}
                alt={name}
                className="h-12 w-auto max-w-[170px] shrink-0 object-contain group-data-[collapsible=icon]:h-9 group-data-[collapsible=icon]:max-w-9"
            />
        );
    }

    return (
        <>
            <div className="flex aspect-square size-9 shrink-0 items-center justify-center rounded-xl bg-sidebar-primary text-sidebar-primary-foreground">
                <AppLogoIcon className="size-5 fill-current text-white" />
            </div>
            <div className="ml-1 grid flex-1 text-left group-data-[collapsible=icon]:hidden">
                <span className="truncate text-base leading-tight font-bold tracking-tight">
                    {name}
                </span>
            </div>
        </>
    );
}
