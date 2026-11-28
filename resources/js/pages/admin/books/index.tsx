import { Head, Link, router } from '@inertiajs/react';
import type { ColumnDef, SortingState } from '@tanstack/react-table';
import { BookOpen, Pencil, Plus, Search, Trash2 } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { create, destroy, edit, index } from '@/actions/App/Http/Controllers/Admin/BookController';
import { LocaleBadge } from '@/components/admin/locale-badge';
import { RowActions } from '@/components/admin/row-actions';
import { StatusBadge } from '@/components/admin/status-badge';
import { ContentGuideDialog } from '@/components/admin/content-guide-dialog';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectGroup, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { ACCESS_LEVEL_LABELS, ADMIN_FIELD_STYLES } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminBookFilters, AdminBookRow, AdminBooksPageProps } from '@/types';

const ALL = 'all';
const DEFAULT_PAGE_SIZE = 20;
const dateFormatter = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });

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

const bookColumns: ColumnDef<AdminBookRow>[] = [
    {
        id: 'title',
        accessorKey: 'title',
        header: 'Buku',
        enableSorting: true,
        meta: { cellClassName: 'min-w-56 whitespace-normal' },
        cell: ({ row: { original: book } }) => (
            <Link href={edit(book.id)} className="flex min-w-0 items-center gap-3">
                <span className="flex h-16 w-11 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-background">
                    {book.cover_url ? (
                        <img src={book.cover_url} alt="" loading="lazy" decoding="async" className="size-full object-cover" />
                    ) : (
                        <BookOpen className="size-4 text-muted-foreground" aria-hidden="true" />
                    )}
                </span>
                <span className="min-w-0">
                    <span className="line-clamp-2 font-semibold">{book.title}</span>
                    <span className="line-clamp-1 text-xs text-muted-foreground lg:hidden">{book.author ?? 'Penulis belum diisi'}</span>
                </span>
            </Link>
        ),
    },
    {
        id: 'author',
        accessorKey: 'author',
        header: 'Penulis',
        enableSorting: true,
        meta: { headerClassName: 'hidden lg:table-cell', cellClassName: 'hidden max-w-44 truncate text-muted-foreground lg:table-cell' },
        cell: ({ row: { original: book } }) => book.author ?? 'Belum diisi',
    },
    {
        id: 'category',
        accessorKey: 'category',
        header: 'Kategori',
        meta: { headerClassName: 'hidden md:table-cell', cellClassName: 'hidden max-w-44 truncate text-muted-foreground md:table-cell' },
    },
    {
        id: 'locales',
        header: 'Bahasa',
        meta: { headerClassName: 'hidden xl:table-cell', cellClassName: 'hidden xl:table-cell' },
        cell: ({ row: { original: book } }) =>
            book.locales.length === 0 ? (
                <span className="text-xs text-muted-foreground">Belum ada</span>
            ) : (
                <span className="flex gap-1">
                    {book.locales.map((locale) => (
                        <LocaleBadge key={locale} locale={locale} />
                    ))}
                </span>
            ),
    },
    {
        id: 'summaries_count',
        accessorKey: 'summaries_count',
        header: 'Durasi',
        meta: { headerClassName: 'hidden xl:table-cell', cellClassName: 'hidden text-muted-foreground tabular-nums xl:table-cell' },
    },
    {
        id: 'status',
        accessorKey: 'status',
        header: 'Status',
        enableSorting: true,
        cell: ({ row: { original: book } }) => (
            <span className="flex flex-col items-start gap-1">
                <StatusBadge status={book.status} />
                <span className="text-xs text-muted-foreground">{ACCESS_LEVEL_LABELS[book.access_level]}</span>
            </span>
        ),
    },
    {
        id: 'updated_at',
        accessorKey: 'updated_at',
        header: 'Diubah',
        enableSorting: true,
        meta: { headerClassName: 'hidden lg:table-cell', cellClassName: 'hidden text-muted-foreground lg:table-cell' },
        cell: ({ row: { original: book } }) => (book.updated_at ? dateFormatter.format(new Date(book.updated_at)) : '-'),
    },
    {
        id: 'actions',
        header: () => <span className="sr-only">Aksi</span>,
        meta: { cellClassName: 'w-px' },
        cell: ({ row: { original: book } }) => (
            <RowActions
                label={`Aksi ${book.title}`}
                actions={[
                    { label: 'Edit', icon: Pencil, href: edit(book.id) },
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
        ),
    },
];

export default function BooksIndex({ books, categories, filters, pageSizes }: AdminBooksPageProps) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [isLoading, setIsLoading] = useState(false);
    const searchTimeout = useRef<ReturnType<typeof setTimeout> | null>(null);
    const latestVisit = useRef(0);
    const sorting: SortingState = filters.sort ? [{ id: filters.sort, desc: filters.direction === 'desc' }] : [];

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

    function handleSortingChange(nextSorting: SortingState): void {
        const [nextSort] = nextSorting;

        visit({
            ...filters,
            sort: (nextSort?.id as AdminBookFilters['sort']) ?? null,
            direction: nextSort?.desc ? 'desc' : 'asc',
        });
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

                    <DataTable
                        columns={bookColumns}
                        data={books.data}
                        getRowId={(book) => String(book.id)}
                        label="Daftar buku"
                        isLoading={isLoading}
                        skeletonRows={Math.min(filters.per_page, 10)}
                        sorting={sorting}
                        onSortingChange={handleSortingChange}
                        empty={<EmptyState icon={BookOpen} title="Buku tidak ditemukan" description="Coba kata kunci atau filter lain." />}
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
                </section>
            </div>
        </>
    );
}
