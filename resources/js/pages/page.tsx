import { Head, Link } from '@inertiajs/react';
import { Languages } from 'lucide-react';
import { MarketingShell } from '@/components/marketing/marketing-shell';
import { blogCopy } from '@/lang/public/blog';
import {
    formatLongDate,
    isPublicLocale,
    usePublicLocale,
} from '@/lib/public-locale';
import { home } from '@/routes';
import type { StaticPage } from '@/types';

type PageProps = {
    page: StaticPage;
};

export default function Page({ page }: PageProps) {
    const locale = usePublicLocale();
    const copy = blogCopy[locale].page;

    return (
        <MarketingShell>
            <Head title={page.title} />

            <nav
                aria-label={copy.breadcrumb}
                className="mt-8 flex items-center gap-2 text-sm text-[#56665f] sm:mt-14"
            >
                <Link href={home()} className="hover:text-primary">
                    {copy.home}
                </Link>
                <span aria-hidden="true">/</span>
                <span>{page.title}</span>
            </nav>

            <div className="mx-auto mt-6 max-w-[760px]">
                <h1 className="text-[34px] leading-[1.08] font-bold tracking-[-0.03em] text-balance sm:text-[48px]">
                    {page.title}
                </h1>
                <div className="mt-5 flex flex-wrap items-center justify-between gap-4">
                    {page.updated_at && (
                        <span className="text-sm text-[#56665f]">
                            {copy.updated(
                                formatLongDate(page.updated_at, locale),
                            )}
                        </span>
                    )}
                    {page.locale !== locale && isPublicLocale(page.locale) && (
                        <p className="flex items-center gap-2 rounded-full bg-[#e6f2ed] px-3.5 py-1.5 text-[13px] text-[#0e1b16]">
                            <Languages
                                aria-hidden="true"
                                className="size-4 shrink-0 text-primary"
                            />
                            {copy.fallback(locale, page.locale)}
                        </p>
                    )}
                </div>
                <div
                    className="article-body mt-10 rounded-[32px] bg-white p-6 sm:p-12"
                    dangerouslySetInnerHTML={{ __html: page.body }}
                />
            </div>
        </MarketingShell>
    );
}
