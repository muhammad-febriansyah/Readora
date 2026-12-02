import { Head, Link, usePage } from '@inertiajs/react';
import { Languages } from 'lucide-react';
import { useEffect, useState } from 'react';
import { MarketingShell } from '@/components/marketing/marketing-shell';
import { PostCover, ViewCount } from '@/components/marketing/post-card';
import { Reveal } from '@/components/marketing/reveal';
import { ShareButtons } from '@/components/marketing/share-buttons';
import AppLogoIcon from '@/components/app-logo-icon';
import { blogCopy } from '@/lang/public/blog';
import {
    formatLongDate,
    intlLocale,
    isPublicLocale,
    usePublicLocale,
} from '@/lib/public-locale';
import type { PublicLocale } from '@/lib/public-locale';
import { cn } from '@/lib/utils';
import { home } from '@/routes';
import blog from '@/routes/blog';
import type {
    ArticleHeading,
    BlogPost,
    PostCard as PostCardData,
} from '@/types';

type BlogShowProps = {
    post: BlogPost;
    headings: ArticleHeading[];
    related: PostCardData[];
};

/**
 * A short date such as "2 Des 2026" in the page's language.
 */
function formatShortDate(
    value: string | null,
    locale: PublicLocale,
): string | null {
    return value
        ? new Intl.DateTimeFormat(intlLocale(locale), {
              day: 'numeric',
              month: 'short',
              year: 'numeric',
          }).format(new Date(value))
        : null;
}

/**
 * The id of the section heading the reader is currently in.
 */
function useActiveHeading(headings: ArticleHeading[]): string | null {
    const [active, setActive] = useState<string | null>(
        headings[0]?.id ?? null,
    );

    useEffect(() => {
        const elements = headings
            .map((heading) => document.getElementById(heading.id))
            .filter((element): element is HTMLElement => element !== null);

        if (
            elements.length === 0 ||
            typeof IntersectionObserver === 'undefined'
        ) {
            return;
        }

        const observer = new IntersectionObserver(
            (entries) => {
                const visible = entries
                    .filter((entry) => entry.isIntersecting)
                    .sort(
                        (a, b) =>
                            a.boundingClientRect.top - b.boundingClientRect.top,
                    );

                if (visible.length > 0) {
                    setActive(visible[0].target.id);
                }
            },
            { rootMargin: '-15% 0px -70% 0px' },
        );

        elements.forEach((element) => observer.observe(element));

        return () => observer.disconnect();
    }, [headings]);

    return active;
}

export default function BlogShow({ post, headings, related }: BlogShowProps) {
    const { name, site } = usePage().props;
    const locale = usePublicLocale();
    const copy = blogCopy[locale].show;
    const activeHeading = useActiveHeading(headings);
    const date = post.published_at
        ? formatLongDate(post.published_at, locale)
        : null;

    return (
        <MarketingShell active="blog">
            <Head title={post.title} />
            <div aria-hidden="true" className="fixed inset-x-0 top-0 z-50 h-1">
                <i className="mk-scroll-progress block h-full w-full rounded-r bg-gradient-to-r from-primary to-[#4fb58c]" />
            </div>

            <nav
                aria-label={copy.breadcrumb}
                className="mt-8 flex flex-wrap items-center gap-2 text-sm text-[#56665f] sm:mt-14"
            >
                <Link href={home()} className="hover:text-primary">
                    {copy.home}
                </Link>
                <span aria-hidden="true">/</span>
                <Link href={blog.index()} className="hover:text-primary">
                    {copy.blog}
                </Link>
            </nav>

            <header className="max-w-[880px]">
                <h1 className="mt-4 text-[34px] leading-[1.08] font-bold tracking-[-0.03em] text-balance sm:text-[54px]">
                    {post.title}
                </h1>
                {post.excerpt && (
                    <p className="mt-4 max-w-[720px] text-[17px] leading-normal text-[#56665f] sm:text-xl sm:leading-normal">
                        {post.excerpt}
                    </p>
                )}
            </header>

            <div className="mt-7 flex flex-wrap items-center justify-between gap-4">
                <div className="flex items-center gap-3 text-sm">
                    <span className="flex size-11 items-center justify-center rounded-full bg-[#e6f2ed] p-1.5 text-primary">
                        {site.logo_url ? (
                            <img
                                src={site.logo_url}
                                alt=""
                                className="size-full object-contain"
                            />
                        ) : (
                            <AppLogoIcon className="size-5 fill-current" />
                        )}
                    </span>
                    <div>
                        <b>{copy.team(name)}</b>
                        <span className="flex flex-wrap items-center gap-x-2 text-[#56665f]">
                            {date && (
                                <>
                                    <span>{date}</span>
                                    <span aria-hidden="true">·</span>
                                </>
                            )}
                            <span>
                                {copy.readingTime(post.reading_minutes)}
                            </span>
                            <span aria-hidden="true">·</span>
                            <ViewCount count={post.views_count} />
                        </span>
                    </div>
                </div>
                {post.locale !== locale && isPublicLocale(post.locale) && (
                    <p className="flex items-center gap-2 rounded-full bg-[#e6f2ed] px-3.5 py-1.5 text-[13px] text-[#0e1b16]">
                        <Languages
                            aria-hidden="true"
                            className="size-4 shrink-0 text-primary"
                        />
                        {copy.fallback(locale, post.locale)}
                    </p>
                )}
            </div>

            <div className="mt-6 flex flex-wrap items-center gap-3 text-sm text-[#56665f]">
                <span>{copy.share}</span>
                <ShareButtons title={post.title} size="sm" />
            </div>

            <PostCover
                post={post}
                index={0}
                className="mt-9 aspect-[16/10] rounded-3xl sm:aspect-[21/9] sm:rounded-[32px]"
            />

            <div
                className={cn(
                    'mt-8 grid items-start gap-8 sm:mt-14',
                    headings.length > 0
                        ? 'md:grid-cols-[40px_minmax(0,1fr)] xl:grid-cols-[40px_minmax(0,700px)_minmax(0,1fr)]'
                        : 'md:grid-cols-[40px_minmax(0,760px)]',
                )}
            >
                <div
                    aria-hidden="true"
                    className="sticky top-32 hidden h-[520px] justify-center md:flex"
                >
                    <span className="h-full w-0.5 rounded bg-[#e3e8ee]" />
                    <b className="absolute -top-1.5 size-3.5 rounded-full bg-white shadow-[inset_0_0_0_3px_#016040]" />
                    <i className="mk-trace absolute top-0 h-[140px] w-0.5 rounded bg-gradient-to-b from-transparent via-primary to-transparent" />
                </div>
                <article>
                    <div
                        className="article-body"
                        dangerouslySetInnerHTML={{ __html: post.body }}
                    />
                    <div className="mt-12 flex flex-col gap-4 rounded-3xl bg-white p-6 ring-1 ring-[#e3e8ee]">
                        <div>
                            <b className="block text-[17px] text-[#0e1b16]">
                                {copy.shareTitle}
                            </b>
                            <span className="text-sm text-[#56665f]">
                                {copy.shareBody}
                            </span>
                        </div>
                        <ShareButtons title={post.title} />
                    </div>
                </article>
                {headings.length > 0 && (
                    <aside
                        aria-label={copy.tableOfContents}
                        className="sticky top-32 hidden flex-col gap-1 rounded-3xl bg-white p-6 xl:flex"
                    >
                        <span className="mb-2 text-[13px] font-semibold tracking-[0.06em] text-[#56665f] uppercase">
                            {copy.inThisArticle}
                        </span>
                        {headings.map((heading) => (
                            <a
                                key={heading.id}
                                href={`#${heading.id}`}
                                aria-current={
                                    activeHeading === heading.id
                                        ? 'location'
                                        : undefined
                                }
                                className={cn(
                                    'rounded-xl px-3 py-2 text-sm transition-colors hover:text-primary',
                                    activeHeading === heading.id
                                        ? 'bg-[#e6f2ed] font-semibold text-primary'
                                        : 'text-[#56665f]',
                                )}
                            >
                                {heading.text}
                            </a>
                        ))}
                    </aside>
                )}
            </div>

            {related.length > 0 && (
                <section className="mt-24">
                    <h2 className="mb-6 text-[26px] font-bold tracking-tight sm:text-[30px]">
                        {copy.related}
                    </h2>
                    <div className="grid gap-5 md:grid-cols-3">
                        {related.map((item, index) => (
                            <Reveal key={item.slug} delay={index * 0.08}>
                                <Link
                                    href={blog.show(item.slug)}
                                    className="flex h-full flex-col gap-3 rounded-3xl bg-white p-3.5 pb-[22px] transition-transform duration-300 hover:-translate-y-1"
                                >
                                    <PostCover post={item} index={index + 1} />
                                    <span className="px-2 text-[13px] text-[#56665f]">
                                        {[
                                            formatShortDate(
                                                item.published_at,
                                                locale,
                                            ),
                                            copy.readingTime(
                                                item.reading_minutes,
                                            ),
                                        ]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </span>
                                    <h3 className="px-2 text-lg leading-snug font-semibold">
                                        {item.title}
                                    </h3>
                                </Link>
                            </Reveal>
                        ))}
                    </div>
                </section>
            )}
        </MarketingShell>
    );
}
