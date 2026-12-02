import { Link } from '@inertiajs/react';
import { Eye } from 'lucide-react';
import { shellCopy } from '@/lang/public/shell';
import { intlLocale, usePublicLocale } from '@/lib/public-locale';
import type { PublicLocale } from '@/lib/public-locale';
import { cn } from '@/lib/utils';
import blog from '@/routes/blog';
import type { PostCard as PostCardData } from '@/types';

/**
 * Eye icon with how many readers opened the post, such as 1,2 rb in Indonesian.
 */
export function ViewCount({
    count,
    className,
}: {
    count: number;
    className?: string;
}) {
    const locale = usePublicLocale();
    const copy = shellCopy[locale].post;
    const compactNumber = new Intl.NumberFormat(intlLocale(locale), {
        notation: 'compact',
        maximumFractionDigits: 1,
    });

    return (
        <span
            className={cn('inline-flex items-center gap-1.5', className)}
            title={copy.timesReadTitle(
                count.toLocaleString(intlLocale(locale)),
            )}
        >
            <Eye aria-hidden="true" className="size-4" />
            <span className="tabular-nums">{compactNumber.format(count)}</span>
            <span className="sr-only">{copy.timesRead}</span>
        </span>
    );
}

/**
 * A short publish date such as "2 Des 2026", in the given language (Indonesian when none is given).
 */
export function formatPostDate(
    value: string | null,
    locale: PublicLocale = 'id',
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
 * The post cover, or a drawn pattern when the post has none.
 */
export function PostCover({
    post,
    index,
    className,
}: {
    post: Pick<PostCardData, 'cover_url' | 'title'>;
    index: number;
    className?: string;
}) {
    if (post.cover_url) {
        return (
            <div
                className={cn(
                    'relative aspect-[16/10] overflow-hidden rounded-2xl bg-[#e6f2ed]',
                    className,
                )}
            >
                <img
                    src={post.cover_url}
                    alt=""
                    loading="lazy"
                    className="size-full object-cover"
                />
            </div>
        );
    }

    return (
        <div
            aria-hidden="true"
            className={cn(
                `mk-art-${index % 6} relative aspect-[16/10] overflow-hidden rounded-2xl`,
                className,
            )}
        />
    );
}

export function PostMeta({
    post,
    className,
}: {
    post: Pick<PostCardData, 'published_at' | 'reading_minutes'> &
        Partial<Pick<PostCardData, 'views_count'>>;
    className?: string;
}) {
    const locale = usePublicLocale();
    const date = formatPostDate(post.published_at, locale);

    return (
        <div
            className={cn(
                'flex flex-wrap items-center gap-2.5 text-[13px] text-[#56665f]',
                className,
            )}
        >
            {date && (
                <>
                    <span>{date}</span>
                    <span aria-hidden="true">·</span>
                </>
            )}
            <span>
                {shellCopy[locale].post.readingMinutes(post.reading_minutes)}
            </span>
            {post.views_count !== undefined && (
                <>
                    <span aria-hidden="true">·</span>
                    <ViewCount count={post.views_count} />
                </>
            )}
        </div>
    );
}

/**
 * A blog post card with its cover, date, reading time, title, and excerpt.
 */
export function PostCard({
    post,
    index,
    locale,
    className,
}: {
    post: PostCardData;
    index: number;
    locale?: string;
    className?: string;
}) {
    return (
        <Link
            href={blog.show(
                post.slug,
                locale ? { query: { locale } } : undefined,
            )}
            className={cn(
                'group relative flex h-full flex-col gap-3.5 rounded-3xl bg-white p-3.5 pb-6 text-[#0e1b16] transition duration-300',
                className,
            )}
        >
            <span
                aria-hidden="true"
                className="absolute inset-0 scale-[.96] rounded-3xl bg-[#e6f2ed] opacity-0 transition duration-300 group-hover:scale-100 group-hover:opacity-100"
            />
            <PostCover post={post} index={index} className="relative" />
            <PostMeta post={post} className="relative px-2" />
            <h3 className="relative px-2 text-[19px] leading-snug font-semibold">
                {post.title}
            </h3>
            {post.excerpt && (
                <p className="relative line-clamp-3 px-2 text-[15px] text-[#56665f]">
                    {post.excerpt}
                </p>
            )}
        </Link>
    );
}
