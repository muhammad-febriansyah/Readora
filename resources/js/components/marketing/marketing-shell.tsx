import { Link, router } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { LocaleFlag } from '@/components/locale-flag';
import { SiteFooter } from '@/components/marketing/site-footer';
import { SiteHeader } from '@/components/marketing/site-header';
import { cn } from '@/lib/utils';
import { home } from '@/routes';
import blog from '@/routes/blog';
import type { LocaleOption } from '@/types';

const DOWNLOAD_HREF = `${home.url()}#unduh`;

/**
 * Page frame of the blog and the static pages: header, content, download band, and footer.
 */
export function MarketingShell({
    active,
    children,
}: {
    active?: 'blog';
    children: ReactNode;
}) {
    const links = [
        { label: 'Beranda', href: home.url() },
        { label: 'Fitur', href: `${home.url()}#fitur` },
        { label: 'Harga', href: `${home.url()}#harga` },
        { label: 'Blog', href: blog.index.url(), active: active === 'blog' },
    ];

    return (
        <div className="min-h-screen overflow-x-clip bg-[#f7f8fd] text-[#0e1b16]">
            <div className="mx-auto max-w-[1200px] px-5 sm:px-8">
                <SiteHeader links={links} downloadHref={DOWNLOAD_HREF} />
                {children}
                <section className="mt-20 flex flex-wrap items-center justify-between gap-6 rounded-[28px] bg-[#01402b] px-6 py-8 text-white sm:rounded-[32px] sm:px-12 sm:py-10">
                    <div>
                        <h2 className="max-w-[540px] text-2xl leading-tight font-bold sm:text-[30px]">
                            Selesai membaca? Lanjutkan di aplikasi.
                        </h2>
                        <p className="mt-2 text-white/80">
                            Ringkasan buku 3, 5, atau 10 menit, dalam teks dan
                            audio.
                        </p>
                    </div>
                    <a
                        href={DOWNLOAD_HREF}
                        className="inline-flex h-12 items-center rounded-full bg-white px-6 text-[15px] font-semibold text-[#01402b]"
                    >
                        Unduh Readora
                    </a>
                </section>
                <SiteFooter faqHref={`${home.url()}#faq`} />
            </div>
        </div>
    );
}

/**
 * Language switcher for content written in several languages. Languages without a translation are disabled.
 */
export function LocaleTabs({
    locales,
    current,
    available,
    hrefFor,
    reset,
    className,
}: {
    locales: LocaleOption[];
    current: string;
    available?: string[];
    hrefFor: (locale: string) => string;
    reset?: string[];
    className?: string;
}) {
    return (
        <div
            role="group"
            aria-label="Bahasa"
            className={cn(
                'inline-flex flex-wrap gap-1 rounded-full bg-white p-1.5',
                className,
            )}
        >
            {locales.map((locale) => {
                const isCurrent = locale.value === current;
                const isAvailable =
                    available === undefined || available.includes(locale.value);
                const classes = cn(
                    'inline-flex h-[38px] items-center gap-2 rounded-full px-3.5 text-[13px] font-semibold transition-colors',
                    isCurrent
                        ? 'bg-primary text-white'
                        : 'text-[#56665f] hover:text-[#0e1b16]',
                    !isAvailable && 'pointer-events-none opacity-40',
                );

                return isAvailable && !isCurrent ? (
                    <Link
                        key={locale.value}
                        href={hrefFor(locale.value)}
                        preserveScroll
                        onClick={(event) => {
                            if (reset) {
                                event.preventDefault();
                                router.get(
                                    hrefFor(locale.value),
                                    {},
                                    { preserveScroll: true, reset },
                                );
                            }
                        }}
                        className={classes}
                    >
                        <LocaleFlag locale={locale.value} />
                        {locale.label}
                    </Link>
                ) : (
                    <span
                        key={locale.value}
                        aria-current={isCurrent ? 'true' : undefined}
                        aria-disabled={!isAvailable || undefined}
                        className={classes}
                    >
                        <LocaleFlag locale={locale.value} />
                        {locale.label}
                    </span>
                );
            })}
        </div>
    );
}
