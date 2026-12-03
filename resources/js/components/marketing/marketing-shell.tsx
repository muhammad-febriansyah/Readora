import type { ReactNode } from 'react';
import { DownloadMenu } from '@/components/marketing/download-menu';
import { FloatingActions } from '@/components/marketing/floating-actions';
import { SiteFooter } from '@/components/marketing/site-footer';
import { SiteHeader, siteNavLinks } from '@/components/marketing/site-header';
import { useSmoothAnchors } from '@/hooks/use-smooth-anchors';
import { shellCopy } from '@/lang/public/shell';
import { usePublicLocale } from '@/lib/public-locale';
import { home } from '@/routes';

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
    useSmoothAnchors();
    const locale = usePublicLocale();
    const copy = shellCopy[locale].band;

    return (
        <div className="min-h-screen overflow-x-clip bg-[#f7f8fd] text-[#0e1b16]">
            <SiteHeader
                links={siteNavLinks({ active, locale })}
                downloadHref={DOWNLOAD_HREF}
            />
            <div className="mx-auto max-w-[1200px] px-5 sm:px-8">
                {children}
                <section className="mt-20 flex flex-wrap items-center justify-between gap-6 rounded-[28px] bg-[#01402b] px-6 py-8 text-white sm:rounded-[32px] sm:px-12 sm:py-10">
                    <div>
                        <h2 className="max-w-[540px] text-2xl leading-tight font-bold sm:text-[30px]">
                            {copy.title}
                        </h2>
                        <p className="mt-2 text-white/80">{copy.body}</p>
                    </div>
                    <DownloadMenu qrHref={DOWNLOAD_HREF}>
                        <button
                            type="button"
                            className="inline-flex h-12 cursor-pointer items-center rounded-full bg-white px-6 text-[15px] font-semibold text-[#01402b]"
                        >
                            {copy.cta}
                        </button>
                    </DownloadMenu>
                </section>
            </div>
            <SiteFooter faqHref={`${home.url()}#faq`} />
            <FloatingActions />
        </div>
    );
}
