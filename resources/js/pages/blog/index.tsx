import { Head, InfiniteScroll, Link, router } from '@inertiajs/react';
import { Loader2, Search } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import {
    LocaleTabs,
    MarketingShell,
} from '@/components/marketing/marketing-shell';
import {
    PostCard,
    PostCover,
    PostMeta,
} from '@/components/marketing/post-card';
import { Reveal } from '@/components/marketing/reveal';
import { LocaleFlag } from '@/components/locale-flag';
import blog from '@/routes/blog';
import type { LocaleOption, PostCard as PostCardData } from '@/types';

type BlogIndexProps = {
    posts: { data: PostCardData[] };
    filters: { search: string | null; locale: string };
    locales: LocaleOption[];
};

function indexUrl(search: string | null, locale: string): string {
    return blog.index.url({ query: { ...(search ? { search } : {}), locale } });
}

export default function BlogIndex({ posts, filters, locales }: BlogIndexProps) {
    const [search, setSearch] = useState(filters.search ?? '');
    const searchTimeout = useRef<ReturnType<typeof setTimeout> | null>(null);
    const [featured, ...rest] = posts.data;
    const showFeatured = featured !== undefined && !filters.search;
    const gridPosts = showFeatured ? rest : posts.data;

    useEffect(
        () => () => {
            if (searchTimeout.current) {
                clearTimeout(searchTimeout.current);
            }
        },
        [],
    );

    function handleSearchChange(value: string): void {
        setSearch(value);

        if (searchTimeout.current) {
            clearTimeout(searchTimeout.current);
        }

        searchTimeout.current = setTimeout(() => {
            router.get(
                indexUrl(value.trim() || null, filters.locale),
                {},
                {
                    preserveState: true,
                    preserveScroll: true,
                    replace: true,
                    reset: ['posts'],
                },
            );
        }, 300);
    }

    return (
        <MarketingShell active="blog">
            <Head title="Blog">
                <meta
                    name="description"
                    content="Tips membangun kebiasaan membaca, cara memilih buku, dan kabar fitur terbaru Readora."
                />
            </Head>

            <section className="grid items-end gap-6 pt-11 pb-7 lg:grid-cols-[minmax(0,1fr)_420px] lg:gap-10 lg:pt-[72px] lg:pb-10">
                <div>
                    <span className="text-[13px] font-semibold tracking-[0.08em] text-primary uppercase">
                        Blog Readora
                    </span>
                    <h1 className="mt-3 text-[38px] leading-[1.06] font-bold tracking-[-0.03em] text-balance sm:text-[56px]">
                        Catatan pendek untuk pembaca yang sibuk
                    </h1>
                    <p className="mt-4 max-w-[540px] text-[17px] text-[#56665f] sm:text-lg">
                        Tips membangun kebiasaan, cara memilih buku, dan kabar
                        fitur terbaru Readora.
                    </p>
                </div>
                <div className="flex flex-col gap-3">
                    <label
                        htmlFor="blog-search"
                        className="flex h-[52px] items-center gap-2.5 rounded-full bg-white px-[18px] focus-within:shadow-[inset_0_0_0_2px_#016040]"
                    >
                        <Search className="size-[18px] text-[#56665f]" />
                        <span className="sr-only">Cari artikel</span>
                        <input
                            id="blog-search"
                            type="search"
                            value={search}
                            onChange={(event) =>
                                handleSearchChange(event.target.value)
                            }
                            placeholder="Cari artikel"
                            className="min-w-0 flex-1 bg-transparent text-[15px] font-medium outline-none placeholder:text-[#56665f]"
                        />
                    </label>
                    <LocaleTabs
                        locales={locales}
                        current={filters.locale}
                        hrefFor={(locale) => indexUrl(filters.search, locale)}
                        reset={['posts']}
                        className="self-start"
                    />
                </div>
            </section>

            {posts.data.length === 0 ? (
                <div className="rounded-[32px] bg-white px-6 py-20 text-center">
                    <h2 className="text-2xl font-bold">
                        {filters.search
                            ? 'Artikel tidak ditemukan'
                            : 'Belum ada artikel'}
                    </h2>
                    <p className="mt-2 text-[#56665f]">
                        {filters.search
                            ? 'Coba kata kunci lain atau bahasa lain.'
                            : 'Artikel dalam bahasa ini akan muncul di sini setelah terbit.'}
                    </p>
                </div>
            ) : (
                <>
                    {showFeatured && (
                        <FeaturedPost post={featured} locale={filters.locale} />
                    )}
                    <InfiniteScroll
                        data="posts"
                        manual
                        className="mt-5 grid gap-5 md:grid-cols-2 lg:grid-cols-3"
                        next={({ loading, fetch, hasMore }) =>
                            hasMore && (
                                <div className="mt-10 flex justify-center">
                                    <button
                                        type="button"
                                        onClick={fetch}
                                        disabled={loading}
                                        className="inline-flex h-12 items-center gap-2 rounded-full bg-white px-6 text-[15px] font-semibold transition-colors hover:text-primary disabled:opacity-60"
                                    >
                                        {loading && (
                                            <Loader2 className="size-4 animate-spin" />
                                        )}
                                        Muat artikel lain
                                    </button>
                                </div>
                            )
                        }
                    >
                        {gridPosts.map((post, index) => (
                            <Reveal key={post.slug} delay={(index % 3) * 0.08}>
                                <PostCard
                                    post={post}
                                    index={index + 1}
                                    locale={filters.locale}
                                />
                            </Reveal>
                        ))}
                    </InfiniteScroll>
                </>
            )}
        </MarketingShell>
    );
}

function FeaturedPost({
    post,
    locale,
}: {
    post: PostCardData;
    locale: string;
}) {
    return (
        <Reveal>
            <Link
                href={blog.show(post.slug, { query: { locale } })}
                className="group grid overflow-hidden rounded-[32px] bg-white transition-shadow [perspective:1200px] hover:shadow-[inset_0_0_0_2px_#016040] lg:grid-cols-[1.15fr_0.85fr]"
            >
                <PostCover
                    post={post}
                    index={0}
                    className="m-4 rounded-[22px] transition-transform duration-500 group-hover:[transform:rotateY(-6deg)_rotateX(3deg)_scale(1.02)]"
                />
                <div className="flex flex-col justify-center gap-4 px-6 pb-7 lg:py-10 lg:pr-12 lg:pl-6">
                    <span className="self-start rounded-full bg-[#e6f2ed] px-3 py-1 text-xs font-semibold text-primary">
                        Artikel terbaru
                    </span>
                    <h2 className="text-[26px] leading-tight font-bold tracking-tight text-balance sm:text-[34px]">
                        {post.title}
                    </h2>
                    {post.excerpt && (
                        <p className="text-[17px] text-[#56665f]">
                            {post.excerpt}
                        </p>
                    )}
                    <div className="flex flex-wrap items-center gap-2.5">
                        <PostMeta post={post} className="text-sm" />
                        {post.locales.length > 1 && (
                            <span
                                className="flex gap-1"
                                aria-label={`Tersedia dalam ${post.locales.length} bahasa`}
                            >
                                {post.locales.map((code) => (
                                    <LocaleFlag key={code} locale={code} />
                                ))}
                            </span>
                        )}
                    </div>
                </div>
            </Link>
        </Reveal>
    );
}
