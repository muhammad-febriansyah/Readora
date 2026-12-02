import { Link } from '@inertiajs/react';
import { SiteBrand } from '@/components/marketing/site-header';
import blog from '@/routes/blog';
import pages from '@/routes/pages';

const LEGAL_PAGES = [
    { slug: 'privacy', label: 'Kebijakan privasi' },
    { slug: 'terms', label: 'Syarat layanan' },
    { slug: 'refund', label: 'Kebijakan refund' },
];

/**
 * Footer of the public website with the blog and the legal pages the apps also link to.
 */
export function SiteFooter({ faqHref }: { faqHref?: string }) {
    return (
        <footer className="flex flex-wrap justify-between gap-8 py-14 text-sm text-[#56665f]">
            <div className="flex max-w-xs flex-col gap-2.5">
                <SiteBrand />
                <span>Read more. Know more. Grow more.</span>
            </div>
            <nav
                aria-label="Tautan bawah"
                className="flex flex-wrap gap-x-6 gap-y-3"
            >
                <Link href={blog.index()} className="hover:text-primary">
                    Blog
                </Link>
                {faqHref && (
                    <a href={faqHref} className="hover:text-primary">
                        FAQ
                    </a>
                )}
                {LEGAL_PAGES.map((page) => (
                    <Link
                        key={page.slug}
                        href={pages.show(page.slug)}
                        className="hover:text-primary"
                    >
                        {page.label}
                    </Link>
                ))}
            </nav>
            <span>© {new Date().getFullYear()} Readora</span>
        </footer>
    );
}
