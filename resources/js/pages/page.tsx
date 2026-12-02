import { Head, Link } from '@inertiajs/react';
import {
    LocaleTabs,
    MarketingShell,
} from '@/components/marketing/marketing-shell';
import { home } from '@/routes';
import pages from '@/routes/pages';
import type { LocaleOption, StaticPage } from '@/types';

type PageProps = {
    page: StaticPage;
    locales: LocaleOption[];
};

const longDate = new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
});

export default function Page({ page, locales }: PageProps) {
    return (
        <MarketingShell>
            <Head title={page.title}>
                {page.excerpt && (
                    <meta name="description" content={page.excerpt} />
                )}
            </Head>

            <nav
                aria-label="Breadcrumb"
                className="mt-8 flex items-center gap-2 text-sm text-[#56665f] sm:mt-14"
            >
                <Link href={home()} className="hover:text-primary">
                    Beranda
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
                            Diperbarui{' '}
                            {longDate.format(new Date(page.updated_at))}
                        </span>
                    )}
                    {page.locales.length > 1 && (
                        <LocaleTabs
                            locales={locales}
                            current={page.locale}
                            available={page.locales}
                            hrefFor={(locale) =>
                                pages.show.url(page.slug, { query: { locale } })
                            }
                        />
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
