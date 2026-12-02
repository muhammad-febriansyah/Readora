import { Link, usePage } from '@inertiajs/react';
import { Download } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { cn } from '@/lib/utils';
import { dashboard, home } from '@/routes';

export type SiteNavLink = {
    label: string;
    href: string;
    active?: boolean;
};

/**
 * The brand mark used across the public website: the uploaded logo, or the default icon.
 */
export function SiteBrand({ className }: { className?: string }) {
    const { name, site } = usePage().props;

    return (
        <Link
            href={home()}
            className={cn(
                'flex items-center gap-2.5 text-xl font-bold text-[#0e1b16]',
                className,
            )}
        >
            {site.logo_url ? (
                <img
                    src={site.logo_url}
                    alt=""
                    className="size-9 object-contain"
                />
            ) : (
                <span className="flex size-9 items-center justify-center rounded-xl bg-primary text-white">
                    <AppLogoIcon className="size-5 fill-current" />
                </span>
            )}
            {name}
        </Link>
    );
}

/**
 * Floating, blurred navigation bar of the landing page and blog.
 */
export function SiteHeader({
    links,
    downloadHref,
}: {
    links: SiteNavLink[];
    downloadHref: string;
}) {
    const { auth } = usePage().props;

    return (
        <header className="sticky top-3 z-40 mt-3 sm:top-5 sm:mt-5">
            <div className="flex h-16 items-center justify-between gap-6 rounded-full bg-white/80 pr-2 pl-5 shadow-[0_10px_40px_-24px_rgba(14,27,22,0.35)] backdrop-blur-md sm:h-[76px] sm:pr-3 sm:pl-6">
                <SiteBrand />
                <nav
                    aria-label="Menu utama"
                    className="hidden items-center gap-8 text-[15px] font-medium lg:flex"
                >
                    {links.map((link) => (
                        <a
                            key={link.label}
                            href={link.href}
                            aria-current={link.active ? 'page' : undefined}
                            className={cn(
                                'transition-colors hover:text-primary',
                                link.active ? 'text-primary' : 'text-[#0e1b16]',
                            )}
                        >
                            {link.label}
                        </a>
                    ))}
                </nav>
                <div className="flex items-center gap-2">
                    {auth.user && (
                        <Link
                            href={dashboard()}
                            className="hidden h-12 items-center rounded-full bg-[#f7f8fd] px-6 text-[15px] font-semibold text-[#0e1b16] transition-colors hover:text-primary sm:inline-flex"
                        >
                            Dashboard
                        </Link>
                    )}
                    <a
                        href={downloadHref}
                        className="mk-shimmer inline-flex h-11 items-center gap-2 rounded-full bg-primary px-5 text-sm font-semibold text-white transition-colors hover:bg-[#01402b] sm:h-12 sm:px-6 sm:text-[15px]"
                    >
                        <Download className="size-4" />
                        Unduh aplikasi
                    </a>
                </div>
            </div>
        </header>
    );
}
