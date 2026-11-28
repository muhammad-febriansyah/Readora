import { Head, Link, router } from '@inertiajs/react';
import { BookOpen, Crown, FileText, Pencil, Plus, Search, Sparkles, Trash2 } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { create, destroy, edit, index } from '@/actions/App/Http/Controllers/Admin/BookController';
import { show as setup } from '@/actions/App/Http/Controllers/Admin/BookSetupController';
import { RowActions } from '@/components/admin/row-actions';
import { StatusBadge } from '@/components/admin/status-badge';
import { ContentGuideDialog } from '@/components/admin/content-guide-dialog';
import { COVER_CARD, COVER_GRID, COVER_PILL, CoverCardImage, CoverCardMenu, CoverCardNumber, CoverCardTitle, CoverGridSkeleton, GridSortSelect } from '@/components/admin/cover-card';
import { DataTablePager } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { LocaleFlag } from '@/components/locale-flag';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectGroup, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { ADMIN_FIELD_STYLES } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminBookFilters, AdminBookRow, AdminBooksPageProps } from '@/types';

const ALL = 'all';
const DEFAULT_PAGE_SIZE = 20;
const dateFormatter = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: '2-digit' });

function listUrl(filters: AdminBookFilters, page?: number): string {
    const query: Record<string, string | number> = {};

    if (filters.search) {
        query.search = filters.search;
    }

    if (filters.category) {
        query.category = filters.category;
    }

    if (filters.status) {
        query.status = filters.status;
    }

    if (filters.sort) {
        query.sort = filters.sort;
        query.direction = filters.direction;
    }

    if (filters.per_page !== DEFAULT_PAGE_SIZE) {
        query.per_page = filters.per_page;
    }

    if (page && page > 1) {
        query.page = page;
    }

    return index.url({ query });
}

const SORT_OPTIONS = [
    { value: 'default', label: 'Terbaru dikelola' },
    { value: 'updated_at:desc', label: 'Terbaru diubah' },
    { value: 'updated_at:asc', label: 'Terlama diubah' },
    { value: 'title:asc', label: 'Judul A–Z' },
    { value: 'title:desc', label: 'Judul Z–A' },
    { value: 'author:asc', label: 'Penulis A–Z' },
];

function BookCard({ book, number }: { book: AdminBookRow; number: number }) {
    return (
        <li className={cn(COVER_CARD, 'border-transparent')}>
            <CoverCardImage book={book} href={edit(book.id)}>
                <span className={cn(COVER_PILL, 'absolute top-2 left-2')}>
                    <CoverCardNumber value={number} />
                </span>
                <CoverCardMenu>
                    <RowActions
                        label={`Aksi ${book.title}`}
                        actions={[
                            { label: 'Edit', icon: Pencil, href: edit(book.id) },
                            { label: 'Atur ringkasan', icon: Sparkles, href: setup(book.id) },
                            {
                                label: 'Hapus',
                                icon: Trash2,
                                isDestructive: true,
                                confirm: {
                                    title: 'Hapus buku ini?',
                                    description: `"${book.title}" beserta semua terjemahan, ringkasan, dan voice-nya akan terhapus permanen.`,
                                    confirmLabel: 'Hapus buku',
                                    onConfirm: () => router.delete(destroy.url(book.id), { preserveScroll: true }),
                                },
                            },
                        ]}
                    />
                </CoverCardMenu>
                {book.locales.length > 0 && (
                    <span className={cn(COVER_PILL, 'absolute bottom-2 left-2 h-7 gap-1 px-2')} aria-label={`Bahasa: ${book.locales.join(', ')}`}>
                        {book.locales.map((locale) => (
                            <LocaleFlag key={locale} locale={locale} />
                        ))}
                    </span>
                )}
                {book.access_level === 'premium' && (
                    <span className={cn(COVER_PILL, 'absolute right-2 bottom-2 h-7 text-xs font-semibold text-amber-700')}>
                        <Crown className="size-3.5" aria-hidden />
                        Premium
                    </span>
                )}
            </CoverCardImage>

            <CoverCardTitle href={edit(book.id)} title={book.title} subtitle={book.author ?? 'Penulis belum diisi'} />

            <div className="flex min-w-0 items-center gap-1.5 px-0.5">
                <StatusBadge status={book.status} />
                <span className="min-w-0 truncate text-xs text-muted-foreground" title={book.category}>
                    {book.category}
                </span>
            </div>

            <p className="mt-auto flex items-center justify-between gap-2 border-t border-border px-0.5 pt-2.5 text-xs text-muted-foreground">
                <span className="inline-flex min-w-0 items-center gap-1 truncate tabular-nums">
                    <FileText className="size-3 shrink-0" aria-hidden />
                    {book.summaries_count} durasi
                </span>
                <span className="shrink-0">{book.updated_at ? dateFormatter.format(new Date(book.updated_at)) : '-'}</span>
            </p>
        </li>
    );
}

export default function BooksIndex({ books, categories, filters, pageSizes }: AdminBooksPageProps) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [isLoading, setIsLoading] = useState(false);
    const searchTimeout = useRef<ReturnType<typeof setTimeout> | null>(null);
    const latestVisit = useRef(0);

    useEffect(() => {
        return () => {
            if (searchTimeout.current) {
                clearTimeout(searchTimeout.current);
            }
        };
    }, []);

    function visit(nextFilters: AdminBookFilters, page?: number): void {
        latestVisit.current += 1;
        const visitId = latestVisit.current;

        router.get(listUrl(nextFilters, page), {}, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onStart: () => setIsLoading(true),
            onFinish: () => {
                if (visitId === latestVisit.current) {
                    setIsLoading(false);
                }
            },
        });
    }

    function handleSearch(value: string): void {
        setSearch(value);

        if (searchTimeout.current) {
            clearTimeout(searchTimeout.current);
        }

        searchTimeout.current = setTimeout(() => visit({ ...filters, search: value.trim() || null }), 300);
    }

    function handleSortChange(value: string): void {
        if (value === 'default') {
            visit({ ...filters, sort: null, direction: 'asc' });

            return;
        }

        const [sort, direction] = value.split(':');
        visit({ ...filters, sort: sort as AdminBookFilters['sort'], direction: direction as AdminBookFilters['direction'] });
    }

    return (
        <>
            <Head title="Buku" />

            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title="Buku"
                    description={`${books.total.toLocaleString('id-ID')} buku di sistem`}
                    breadcrumbs={[{ title: 'Buku', href: index() }]}
                    actions={
                        <div className="flex flex-wrap gap-2">
                            <ContentGuideDialog />
                            <Button asChild className="h-11 rounded-full px-5 font-semibold shadow-none">
                                <Link href={create()}>
                                    <Plus />
                                    Tambah buku
                                </Link>
                            </Button>
                        </div>
                    }
                />

                <section className={cn('min-w-0 rounded-2xl bg-card p-4 sm:p-5', ADMIN_FIELD_STYLES)}>
                    <div className="mb-4 grid gap-3 md:grid-cols-[minmax(0,1fr)_220px_160px]">
                        <div className="relative">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input type="search" value={search} onChange={(event) => handleSearch(event.target.value)} placeholder="Cari judul atau penulis…" aria-label="Cari judul atau penulis" className="pl-9" />
                        </div>
                        <Select value={filters.category ? String(filters.category) : ALL} onValueChange={(value) => visit({ ...filters, category: value === ALL ? null : Number(value) })}>
                            <SelectTrigger className="w-full" aria-label="Filter kategori">
                                <SelectValue placeholder="Semua kategori" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    <SelectItem value={ALL}>Semua kategori</SelectItem>
                                    {categories.map((category) => (
                                        <SelectItem key={category.id} value={String(category.id)}>
                                            {category.name}
                                        </SelectItem>
                                    ))}
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                        <Select value={filters.status ?? ALL} onValueChange={(value) => visit({ ...filters, status: value === ALL ? null : (value as AdminBookFilters['status']) })}>
                            <SelectTrigger className="w-full" aria-label="Filter status">
                                <SelectValue placeholder="Semua status" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    <SelectItem value={ALL}>Semua status</SelectItem>
                                    <SelectItem value="draft">Draft</SelectItem>
                                    <SelectItem value="published">Terbit</SelectItem>
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                    </div>

                    <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <p className="text-sm text-muted-foreground">
                            {books.total === 0 ? 'Tidak ada buku' : `Menampilkan ${(books.from ?? 0).toLocaleString('id-ID')}–${(books.to ?? 0).toLocaleString('id-ID')} dari ${books.total.toLocaleString('id-ID')} buku`}
                        </p>
                        <GridSortSelect value={filters.sort ? `${filters.sort}:${filters.direction}` : 'default'} options={SORT_OPTIONS} onChange={handleSortChange} className="sm:w-52" />
                    </div>

                    {isLoading && books.data.length === 0 ? (
                        <CoverGridSkeleton />
                    ) : books.data.length === 0 ? (
                        <EmptyState icon={BookOpen} title="Buku tidak ditemukan" description="Coba kata kunci atau filter lain." />
                    ) : (
                        <ul className={cn(COVER_GRID, isLoading && 'pointer-events-none opacity-60')} aria-label="Daftar buku" aria-busy={isLoading}>
                            {books.data.map((book, position) => (
                                <BookCard key={book.id} book={book} number={(books.from ?? 1) + position} />
                            ))}
                        </ul>
                    )}

                    <div className="mt-5">
                        <DataTablePager
                            pagination={{
                                currentPage: books.current_page,
                                lastPage: books.last_page,
                                perPage: books.per_page,
                                total: books.total,
                                from: books.from,
                                to: books.to,
                                pageSizes,
                                pageUrl: (page) => listUrl(filters, page),
                                onPageChange: (page) => visit(filters, page),
                                onPageSizeChange: (pageSize) => visit({ ...filters, per_page: pageSize }),
                            }}
                        />
                    </div>
                </section>
            </div>
        </>
    );
}
