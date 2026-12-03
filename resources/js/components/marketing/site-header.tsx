import { Link, usePage } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { useEffect, useState } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import { DownloadMenu } from '@/components/marketing/download-menu';
import { LanguageSwitcher } from '@/components/marketing/language-switcher';
import { shellCopy } from '@/lang/public/shell';
import type { ShellCopy } from '@/lang/public/shell';
import { useCopy } from '@/lib/public-locale';
import type { PublicLocale } from '@/lib/public-locale';
import { cn } from '@/lib/utils';
import { dashboard, home } from '@/routes';
import blog from '@/routes/blog';

export type SiteNavKey = keyof ShellCopy['nav'];

export type SiteNavLink = {
    label: string;
    href: string;
    active?: boolean;
    /** Which menu item this is, so the header can show its label in the page's language. */
    key?: SiteNavKey;
};

/**
 * The one main menu of the public website, so every page shows the same links. On the landing page
 * the links scroll to its sections; elsewhere they lead back to them. Pricing and FAQ drop out when
 * the landing page has none to show. The header shows each label in the page's language by its key.
 */
export function siteNavLinks({
    onLanding = false,
    active,
    hasPlans = true,
    hasFaqs = true,
    locale = 'id',
}: {
    onLanding?: boolean;
    active?: 'blog';
    hasPlans?: boolean;
    hasFaqs?: boolean;
    locale?: PublicLocale;
} = {}): SiteNavLink[] {
    const labels = shellCopy[locale].nav;
    const section = (id: string) =>
        onLanding ? `#${id}` : `${home.url()}#${id}`;
    const link = (
        key: SiteNavKey,
        href: string,
        active?: boolean,
    ): SiteNavLink => ({ key, label: labels[key], href, active });

    return [
        link('features', section('fitur')),
        link('how', section('cara')),
        ...(hasPlans ? [link('pricing', section('harga'))] : []),
        link('blog', blog.index.url(), active === 'blog'),
        ...(hasFaqs ? [link('faq', section('faq'))] : []),
    ];
}

/**
 * The brand mark used across the public website. With `logoOnly`, an uploaded logo stands on its
 * own and larger; without a logo the name is always shown next to the default icon.
 */
export function SiteBrand({
    logoOnly = false,
    className,
}: {
    logoOnly?: boolean;
    className?: string;
}) {
    const { name, site } = usePage().props;
    const copy = useCopy(shellCopy).header;
    const showLogoOnly = logoOnly && site.logo_url !== null;

    return (
        <Link
            href={home()}
            aria-label={showLogoOnly ? copy.home(name) : undefined}
            className={cn(
                'flex items-center gap-2.5 text-xl font-bold text-[#0e1b16]',
                className,
            )}
        >
            {site.logo_url ? (
                <img
                    src={site.logo_url}
                    alt=""
                    className={cn(
                        'object-contain',
                        showLogoOnly ? 'h-11 w-auto sm:h-14' : 'size-9',
                    )}
                />
            ) : (
                <span className="flex size-9 items-center justify-center rounded-xl bg-primary text-white">
                    <AppLogoIcon className="size-5 fill-current" />
                </span>
            )}
            {!showLogoOnly && name}
        </Link>
    );
}

/**
 * Whether the page has scrolled past the top, checked on load and on every scroll.
 */
function useScrolledPast(offset: number): boolean {
    const [scrolled, setScrolled] = useState(false);

    useEffect(() => {
        const update = () => setScrolled(window.scrollY > offset);

        update();
        window.addEventListener('scroll', update, { passive: true });

        return () => window.removeEventListener('scroll', update);
    }, [offset]);

    return scrolled;
}

/**
 * Navigation bar of the landing page and blog: a full-width bar at the top of the page
 * that shrinks into a floating, blurred pill once the visitor scrolls.
 */
export function SiteHeader({
    links,
    downloadHref,
}: {
    links: SiteNavLink[];
    downloadHref: string;
}) {
    const { auth } = usePage().props;
    const copy = useCopy(shellCopy);
    const scrolled = useScrolledPast(24);

    return (
        <header
            className={cn(
                'pointer-events-none sticky top-0 z-40 transition-[padding] duration-500 ease-[cubic-bezier(0.2,0.7,0.2,1)]',
                scrolled ? 'pt-3 sm:pt-5' : 'pt-0',
            )}
        >
            <div className="mx-auto max-w-[1200px] px-5 sm:px-8">
                <div
                    className={cn(
                        'pointer-events-auto backdrop-blur-md transition-all duration-500 ease-[cubic-bezier(0.2,0.7,0.2,1)]',
                        scrolled
                            ? 'ml-[calc((100%_-_min(100%,1000px))/2)] w-[min(100%,1000px)] rounded-full bg-white/80 shadow-[0_10px_40px_-24px_rgba(14,27,22,0.35)]'
                            : 'ml-[calc(50%-50vw)] w-screen rounded-none bg-white/70',
                    )}
                >
                    <div
                        className={cn(
                            'mx-auto flex items-center justify-between gap-6 transition-all duration-500 ease-[cubic-bezier(0.2,0.7,0.2,1)]',
                            scrolled
                                ? 'h-16 max-w-full pr-2 pl-5 sm:h-[76px] sm:pr-3 sm:pl-6'
                                : 'h-[72px] max-w-[1200px] px-5 sm:h-20 sm:px-8',
                        )}
                    >
                        <SiteBrand logoOnly className="shrink-0" />
                        <nav
                            aria-label={copy.header.mainMenu}
                            className="hidden items-center gap-6 text-[15px] font-medium lg:flex xl:gap-8"
                        >
                            {links.map((link) => (
                                <a
                                    key={link.label}
                                    href={link.href}
                                    aria-current={
                                        link.active ? 'page' : undefined
                                    }
                                    className={cn(
                                        'whitespace-nowrap transition-colors hover:text-primary',
                                        link.active
                                            ? 'text-primary'
                                            : 'text-[#0e1b16]',
                                    )}
                                >
                                    {link.key ? copy.nav[link.key] : link.label}
                                </a>
                            ))}
                        </nav>
                        <div className="flex shrink-0 items-center gap-2">
                            <LanguageSwitcher />
                            {auth.user && (
                                <Link
                                    href={dashboard()}
                                    className="hidden h-12 items-center rounded-full bg-[#f7f8fd] px-6 text-[15px] font-semibold text-[#0e1b16] transition-colors hover:text-primary xl:inline-flex"
                                >
                                    {copy.header.dashboard}
                                </Link>
                            )}
                            <DownloadMenu qrHref={downloadHref}>
                                <button
                                    type="button"
                                    className="mk-shimmer inline-flex h-11 shrink-0 cursor-pointer items-center gap-2 rounded-full bg-primary px-5 text-sm font-semibold whitespace-nowrap text-white transition-colors hover:bg-[#01402b] sm:h-12 sm:px-6 sm:text-[15px]"
                                >
                                    <Download className="size-4" />
                                    <span className="sm:hidden">
                                        {copy.header.downloadShort}
                                    </span>
                                    <span className="hidden sm:inline">
                                        {copy.header.download}
                                    </span>
                                </button>
                            </DownloadMenu>
                        </div>
                    </div>
                </div>
            </div>
        </header>
    );
}
