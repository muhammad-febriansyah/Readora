import { Head, Link, router, usePage } from '@inertiajs/react';
import { BookOpen, ChevronLeft, ChevronRight, Search, Sparkles, Star, TrendingUp, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { catalog, dashboard, login, register } from '@/routes';
import type { Book, BookCategory, Paginated } from '@/types';

/** Props that change with the search, category, and page. The category list and total stay as loaded. */
const CATALOG_PROPS = ['books', 'filters'];

type CatalogFilters = {
    search: string | null;
    category: string | null;
};

type WelcomeProps = {
    books: Paginated<Book>;
    categories: BookCategory[];
    totalBooks: number;
    filters: CatalogFilters;
};

const TIER_LABELS: Record<string, string> = {
    iconic: 'Ikonik',
    mainstream: 'Arus Utama',
    hidden_gem: 'Permata Tersembunyi',
    underrated: 'Kurang Dikenal',
};

const compactNumber = new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 });
const fullNumber = new Intl.NumberFormat('id-ID');
const longDate = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });

function catalogUrl(filters: Partial<CatalogFilters> & { page?: number }): string {
    const query: Record<string, string | number> = {};

    if (filters.search) {
        query.search = filters.search;
    }

    if (filters.category) {
        query.category = filters.category;
    }

    if (filters.page && filters.page > 1) {
        query.page = filters.page;
    }

    return catalog.url({ query });
}

export default function Welcome({ books, categories, totalBooks, filters }: WelcomeProps) {
    const { auth, name, site } = usePage().props;
    const [search, setSearch] = useState(filters.search ?? '');
    const [selectedBook, setSelectedBook] = useState<Book | null>(null);
    const searchTimeout = useRef<ReturnType<typeof setTimeout> | null>(null);

    useEffect(() => () => {
        if (searchTimeout.current) {
            clearTimeout(searchTimeout.current);
        }
    }, []);

    function handleSearchChange(value: string): void {
        setSearch(value);

        if (searchTimeout.current) {
            clearTimeout(searchTimeout.current);
        }

        searchTimeout.current = setTimeout(() => {
            router.get(
                catalogUrl({ search: value.trim() || null, category: filters.category }),
                {},
                { only: CATALOG_PROPS, preserveState: true, preserveScroll: true, replace: true },
            );
        }, 300);
    }

    const hasFilters = Boolean(filters.search || filters.category);

    return (
        <>
            <Head title="Katalog Buku" />
            <div className="min-h-screen bg-background text-foreground">
                <header className="sticky top-0 z-20 bg-card/90 backdrop-blur">
                    <div className="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                        <Link href={catalog()} className="flex items-center gap-2.5">
                            {site.logo_url ? (
                                <img src={site.logo_url} alt="" className="size-9 rounded-lg object-contain" />
                            ) : (
                                <span className="flex size-9 items-center justify-center rounded-lg bg-primary text-primary-foreground">
                                    <AppLogoIcon className="size-5 fill-current" />
                                </span>
                            )}
                            <span className="text-lg font-semibold tracking-tight">{name}</span>
                        </Link>
                        <nav className="flex items-center gap-2 text-sm">
                            {auth.user ? (
                                <Link
                                    href={dashboard()}
                                    className="rounded-full border border-border px-4 py-1.5 font-medium transition-colors hover:bg-accent"
                                >
                                    Dasbor
                                </Link>
                            ) : (
                                <>
                                    <Link
                                        href={login()}
                                        className="rounded-full px-4 py-1.5 font-medium text-muted-foreground transition-colors hover:text-foreground"
                                    >
                                        Masuk
                                    </Link>
                                    <Link
                                        href={register()}
                                        className="rounded-full bg-primary px-4 py-1.5 font-medium text-primary-foreground transition-opacity hover:opacity-90"
                                    >
                                        Daftar
                                    </Link>
                                </>
                            )}
                        </nav>
                    </div>
                </header>

                <main className="mx-auto max-w-7xl px-4 pb-16 sm:px-6 lg:px-8">
                    <section className="py-10 sm:py-14">
                        <p className="text-sm font-medium text-muted-foreground">
                            {fullNumber.format(totalBooks)} ringkasan buku
                        </p>
                        <h1 className="mt-2 max-w-2xl text-3xl font-semibold tracking-tight text-balance sm:text-4xl">
                            Temukan buku berikutnya yang layak kamu baca.
                        </h1>
                        <div className="relative mt-6 max-w-xl">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                type="search"
                                value={search}
                                onChange={(event) => handleSearchChange(event.target.value)}
                                placeholder="Cari judul atau penulis…"
                                aria-label="Cari judul atau penulis"
                                className="h-11 rounded-full border-0 bg-card pl-9 text-base shadow-none"
                            />
                        </div>
                    </section>

                    <div className="-mx-4 mb-8 overflow-x-auto px-4 sm:mx-0 sm:px-0">
                        <div className="flex gap-2 pb-1 sm:flex-wrap">
                            <CategoryChip
                                label="Semua"
                                href={catalogUrl({ search: filters.search })}
                                active={!filters.category}
                            />
                            {categories.map((category) => (
                                <CategoryChip
                                    key={category.name}
                                    label={category.name}
                                    count={category.count}
                                    href={catalogUrl({ search: filters.search, category: category.name })}
                                    active={filters.category === category.name}
                                />
                            ))}
                        </div>
                    </div>

                    <div className="mb-4 flex items-center justify-between gap-4 text-sm text-muted-foreground">
                        <p>
                            {books.total === 0
                                ? 'Tidak ada buku'
                                : `Menampilkan ${books.from}–${books.to} dari ${fullNumber.format(books.total)} buku`}
                        </p>
                        {hasFilters && (
                            <Link
                                href={catalog()}
                                onClick={() => setSearch('')}
                                className="inline-flex items-center gap-1 font-medium text-foreground hover:underline"
                            >
                                <X className="size-3.5" />
                                Hapus filter
                            </Link>
                        )}
                    </div>

                    {books.data.length === 0 ? (
                        <div className="flex flex-col items-center justify-center rounded-2xl bg-card px-6 py-20 text-center">
                            <BookOpen className="size-8 text-muted-foreground" />
                            <p className="mt-3 font-medium">Buku tidak ditemukan</p>
                            <p className="mt-1 text-sm text-muted-foreground">Coba kata kunci atau kategori lain.</p>
                        </div>
                    ) : (
                        <ul className="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6">
                            {books.data.map((book) => (
                                <li key={book.id}>
                                    <BookCard book={book} onSelect={() => setSelectedBook(book)} />
                                </li>
                            ))}
                        </ul>
                    )}

                    {books.last_page > 1 && (
                        <nav aria-label="Paginasi" className="mt-12 flex items-center justify-center gap-3 text-sm">
                            <PageLink href={books.prev_page_url} label="Sebelumnya">
                                <ChevronLeft className="size-4" />
                                Sebelumnya
                            </PageLink>
                            <span className="px-2 text-muted-foreground tabular-nums">
                                Halaman {books.current_page} dari {books.last_page}
                            </span>
                            <PageLink href={books.next_page_url} label="Berikutnya">
                                Berikutnya
                                <ChevronRight className="size-4" />
                            </PageLink>
                        </nav>
                    )}
                </main>
            </div>

            <BookDetailDialog book={selectedBook} onClose={() => setSelectedBook(null)} />
        </>
    );
}

function CategoryChip({ label, count, href, active }: { label: string; count?: number; href: string; active: boolean }) {
    return (
        <Link
            href={href}
            only={CATALOG_PROPS}
            preserveScroll
            className={cn(
                'inline-flex shrink-0 items-center gap-1.5 rounded-full px-3.5 py-1.5 text-sm whitespace-nowrap transition-colors',
                active
                    ? 'bg-primary text-primary-foreground'
                    : 'bg-card text-muted-foreground hover:bg-accent hover:text-accent-foreground',
            )}
        >
            {label}
            {count !== undefined && <span className={cn('text-xs tabular-nums', active ? 'opacity-80' : 'opacity-60')}>{count}</span>}
        </Link>
    );
}

function PageLink({ href, label, children }: { href: string | null; label: string; children: React.ReactNode }) {
    const className = 'inline-flex items-center gap-1 rounded-full bg-card px-3.5 py-1.5 font-medium';

    if (!href) {
        return (
            <span aria-disabled="true" aria-label={label} className={cn(className, 'cursor-not-allowed opacity-40')}>
                {children}
            </span>
        );
    }

    return (
        <Link href={href} only={CATALOG_PROPS} aria-label={label} className={cn(className, 'transition-colors hover:bg-accent hover:text-accent-foreground')}>
            {children}
        </Link>
    );
}

function BookCover({ book, className, eager = false }: { book: Book; className?: string; eager?: boolean }) {
    const [coverFailed, setCoverFailed] = useState(false);

    if (!book.cover_url || coverFailed) {
        return (
            <div className={cn('flex flex-col justify-end bg-gradient-to-br from-muted to-accent p-3', className)}>
                <p className="line-clamp-4 text-sm leading-snug font-semibold">{book.title}</p>
            </div>
        );
    }

    return (
        <img
            src={book.cover_url}
            alt={`Sampul ${book.title}`}
            loading={eager ? 'eager' : 'lazy'}
            decoding="async"
            onError={() => setCoverFailed(true)}
            className={cn('object-cover', className)}
        />
    );
}

function HighlightBadge({ book }: { book: Book }) {
    if (book.is_featured) {
        return (
            <span className="inline-flex items-center gap-1 rounded-full bg-card px-2 py-0.5 text-[11px] font-medium">
                <Sparkles className="size-3" /> Pilihan
            </span>
        );
    }

    if (book.is_popular) {
        return (
            <span className="inline-flex items-center gap-1 rounded-full bg-card px-2 py-0.5 text-[11px] font-medium">
                <TrendingUp className="size-3" /> Populer
            </span>
        );
    }

    return null;
}

function BookCard({ book, onSelect }: { book: Book; onSelect: () => void }) {
    return (
        <button
            type="button"
            onClick={onSelect}
            className="group card-clean flex h-full w-full cursor-pointer flex-col p-3 text-left"
        >
            <div className="relative aspect-[2/3] w-full overflow-hidden rounded-xl bg-muted">
                <BookCover book={book} className="size-full transition-transform duration-300 group-hover:scale-[1.03]" />
                <div className="absolute top-2 left-2">
                    <HighlightBadge book={book} />
                </div>
            </div>

            <div className="mt-3 flex flex-1 flex-col">
                <h2 className="line-clamp-2 text-sm leading-snug font-semibold">{book.title}</h2>
                {book.author && <p className="mt-0.5 line-clamp-1 text-sm text-muted-foreground">{book.author}</p>}
                <div className="mt-2 mb-2 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs text-muted-foreground">
                    {book.rating && (
                        <span className="inline-flex items-center gap-1">
                            <Star className="size-3.5 fill-amber-400 text-amber-400" />
                            <span className="font-medium text-foreground tabular-nums">{Number(book.rating).toFixed(1)}</span>
                            {book.rating_count > 0 && <span className="tabular-nums">({compactNumber.format(book.rating_count)})</span>}
                        </span>
                    )}
                </div>
                {book.tier && (
                    <span className="mt-auto w-fit rounded-full bg-accent px-2 py-0.5 text-[11px] font-medium text-accent-foreground">
                        {TIER_LABELS[book.tier] ?? book.tier}
                    </span>
                )}
            </div>
        </button>
    );
}

function DetailRow({ label, children }: { label: string; children: React.ReactNode }) {
    return (
        <div className="flex flex-col gap-0.5">
            <dt className="text-xs text-muted-foreground">{label}</dt>
            <dd className="text-sm font-medium">{children}</dd>
        </div>
    );
}

type BookContent = {
    overview: string | null;
    youll_learn: string[];
    author_bio: string | null;
};

const INLINE_MARKDOWN = /(\*\*[^*\n]+\*\*|\*[^*\s](?:[^*\n]*[^*\s])?\*|(?<![\p{L}\p{N}_])_[^_\s](?:[^_\n]*[^_\s])?_(?![\p{L}\p{N}_]))/gu;

function InlineMarkdown({ text }: { text: string }) {
    return (
        <>
            {text.split(INLINE_MARKDOWN).map((part, index) => {
                if (index % 2 === 0) {
                    return part;
                }

                return part.startsWith('**') ? (
                    <strong key={index} className="font-semibold">
                        {part.slice(2, -2)}
                    </strong>
                ) : (
                    <em key={index}>{part.slice(1, -1)}</em>
                );
            })}
        </>
    );
}

function BookDetailDialog({ book, onClose }: { book: Book | null; onClose: () => void }) {
    // Keep the last book rendered while the close animation plays.
    const [visibleBook, setVisibleBook] = useState<Book | null>(book);
    const [content, setContent] = useState<BookContent | null>(null);
    const [contentLoading, setContentLoading] = useState(false);
    const [contentError, setContentError] = useState<string | null>(null);

    if (book && book !== visibleBook) {
        setVisibleBook(book);
    }

    useEffect(() => {
        if (!book) {
            return;
        }

        const controller = new AbortController();
        setContent(null);
        setContentError(null);
        setContentLoading(true);

        fetch(`/books/${encodeURIComponent(book.slug)}/content`, {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        })
            .then((response) => {
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }
                return response.json() as Promise<BookContent>;
            })
            .then((data) => {
                setContent(data);
                setContentLoading(false);
            })
            .catch((error: unknown) => {
                if (error instanceof DOMException && error.name === 'AbortError') {
                    return;
                }
                setContentError('Gagal memuat ringkasan.');
                setContentLoading(false);
            });

        return () => controller.abort();
    }, [book]);

    const addedAt = visibleBook?.source_created_at ? new Date(visibleBook.source_created_at) : null;
    const hasContent = content !== null && (content.overview !== null || content.youll_learn.length > 0 || content.author_bio !== null);

    return (
        <Dialog open={book !== null} onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="max-h-[90vh] overflow-y-auto p-0 sm:max-w-4xl">
                {visibleBook && (
                    <div className="grid gap-0 md:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
                        <div className="relative bg-background p-6 sm:p-8">
                            <div className="relative mx-auto aspect-[2/3] w-44 overflow-hidden rounded-xl sm:w-56 md:w-full">
                                <BookCover key={visibleBook.id} book={visibleBook} eager className="size-full" />
                                <div className="absolute top-2 left-2">
                                    <HighlightBadge book={visibleBook} />
                                </div>
                            </div>
                        </div>

                        <div className="flex flex-col p-6 sm:p-8">
                            <DialogHeader className="text-left">
                                <p className="text-xs font-medium tracking-wide text-muted-foreground uppercase">{visibleBook.category.name}</p>
                                <DialogTitle className="text-2xl leading-tight font-semibold tracking-tight text-balance sm:text-3xl">
                                    {visibleBook.title}
                                </DialogTitle>
                                <DialogDescription className="text-base">
                                    {visibleBook.author ? `oleh ${visibleBook.author}` : 'Penulis tidak diketahui'}
                                </DialogDescription>
                            </DialogHeader>

                            {visibleBook.rating && (
                                <div className="mt-5 flex items-center gap-3">
                                    <div className="flex items-center gap-0.5" aria-hidden="true">
                                        {[1, 2, 3, 4, 5].map((position) => (
                                            <Star
                                                key={position}
                                                className={cn(
                                                    'size-5',
                                                    Number(visibleBook.rating) >= position - 0.25
                                                        ? 'fill-amber-400 text-amber-400'
                                                        : 'fill-muted text-muted-foreground/30',
                                                )}
                                            />
                                        ))}
                                    </div>
                                    <p className="text-sm">
                                        <span className="font-semibold tabular-nums">{Number(visibleBook.rating).toFixed(2)}</span>
                                        <span className="text-muted-foreground"> dari 5</span>
                                        {visibleBook.rating_count > 0 && (
                                            <span className="text-muted-foreground"> · {fullNumber.format(visibleBook.rating_count)} rating</span>
                                        )}
                                    </p>
                                </div>
                            )}

                            <dl className="mt-6 grid grid-cols-2 gap-x-6 gap-y-4 border-t border-border pt-6">
                                <DetailRow label="Kategori">{visibleBook.category.name}</DetailRow>
                                <DetailRow label="Subkategori">{visibleBook.sub_category?.name ?? '—'}</DetailRow>
                                <DetailRow label="Tier">{visibleBook.tier ? (TIER_LABELS[visibleBook.tier] ?? visibleBook.tier) : '—'}</DetailRow>
                                {addedAt && !Number.isNaN(addedAt.getTime()) ? (
                                    <DetailRow label="Ditambahkan">{longDate.format(addedAt)}</DetailRow>
                                ) : null}
                            </dl>

                            {visibleBook.tags && visibleBook.tags.length > 0 && (
                                <div className="mt-6 flex flex-wrap gap-1.5">
                                    {visibleBook.tags.map((tag) => (
                                        <span key={tag} className="rounded-full bg-muted px-2.5 py-1 text-xs text-muted-foreground">
                                            #{tag}
                                        </span>
                                    ))}
                                </div>
                            )}

                            <div className="mt-8 space-y-6 border-t border-border pt-6">
                                {contentLoading && (
                                    <div className="space-y-3">
                                        <div className="h-3 w-24 animate-pulse rounded bg-muted" />
                                        <div className="h-4 w-full animate-pulse rounded bg-muted" />
                                        <div className="h-4 w-11/12 animate-pulse rounded bg-muted" />
                                        <div className="h-4 w-9/12 animate-pulse rounded bg-muted" />
                                    </div>
                                )}

                                {!contentLoading && contentError && (
                                    <p className="text-sm text-muted-foreground">{contentError}</p>
                                )}

                                {!contentLoading && !contentError && !hasContent && (
                                    <p className="text-xs text-muted-foreground">Ringkasan lengkap belum tersedia di Readora.</p>
                                )}

                                {!contentLoading && content?.overview && (
                                    <section>
                                        <h3 className="text-xs font-medium tracking-wide text-muted-foreground uppercase">Ringkasan</h3>
                                        <p className="mt-2 text-sm leading-relaxed whitespace-pre-line">
                                            <InlineMarkdown text={content.overview} />
                                        </p>
                                    </section>
                                )}

                                {!contentLoading && content && content.youll_learn.length > 0 && (
                                    <section>
                                        <h3 className="text-xs font-medium tracking-wide text-muted-foreground uppercase">Yang akan kamu pelajari</h3>
                                        <ul className="mt-2 space-y-1.5 text-sm leading-relaxed">
                                            {content.youll_learn.map((point, index) => (
                                                <li key={index} className="flex gap-2">
                                                    <span aria-hidden="true" className="mt-1 size-1.5 shrink-0 rounded-full bg-foreground/60" />
                                                    <span>
                                                        <InlineMarkdown text={point} />
                                                    </span>
                                                </li>
                                            ))}
                                        </ul>
                                    </section>
                                )}

                                {!contentLoading && content?.author_bio && (
                                    <section>
                                        <h3 className="text-xs font-medium tracking-wide text-muted-foreground uppercase">Tentang Penulis</h3>
                                        <p className="mt-2 text-sm leading-relaxed whitespace-pre-line">
                                            <InlineMarkdown text={content.author_bio} />
                                        </p>
                                    </section>
                                )}
                            </div>
                        </div>
                    </div>
                )}
            </DialogContent>
        </Dialog>
    );
}
