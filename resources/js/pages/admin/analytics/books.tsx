import { Head, Link } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { BookOpen } from 'lucide-react';
import { books as bookStats } from '@/actions/App/Http/Controllers/Admin/AnalyticsController';
import { edit as editBook } from '@/actions/App/Http/Controllers/Admin/BookController';
import { ListSearch } from '@/components/admin/list-search';
import { StatusBadge } from '@/components/admin/status-badge';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { useListTable } from '@/hooks/use-list-table';
import { ADMIN_FIELD_STYLES } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminBookStatRow, AdminBookStatsProps } from '@/types';

const numberFormatter = new Intl.NumberFormat('id-ID');

function countCell(value: number) {
    return <span className={cn('tabular-nums', value === 0 && 'text-muted-foreground')}>{numberFormatter.format(value)}</span>;
}

const columns: ColumnDef<AdminBookStatRow>[] = [
    {
        id: 'title',
        header: 'Buku',
        meta: { cellClassName: 'min-w-56 whitespace-normal' },
        cell: ({ row: { original } }) => (
            <Link href={editBook(original.id)} className="flex min-w-0 items-center gap-3">
                <span className="flex h-12 w-9 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-background">
                    {original.cover_url ? <img src={original.cover_url} alt="" className="size-full object-cover" /> : <BookOpen className="size-4 text-muted-foreground" aria-hidden />}
                </span>
                <span className="flex min-w-0 flex-col">
                    <span className="line-clamp-1 font-semibold hover:text-primary">{original.title}</span>
                    <span className="line-clamp-1 text-xs text-muted-foreground">{original.author ?? 'Tanpa penulis'}</span>
                </span>
            </Link>
        ),
    },
    { id: 'status', header: 'Status', meta: { headerClassName: 'hidden xl:table-cell', cellClassName: 'hidden xl:table-cell' }, cell: ({ row: { original } }) => <StatusBadge status={original.status} /> },
    { id: 'readers_count', accessorKey: 'readers_count', header: 'Pembaca', enableSorting: true, cell: ({ row: { original } }) => countCell(original.readers_count) },
    {
        id: 'completed_count',
        accessorKey: 'completed_count',
        header: 'Selesai',
        enableSorting: true,
        cell: ({ row: { original } }) => (
            <span className="flex flex-col">
                {countCell(original.completed_count)}
                <span className="text-xs text-muted-foreground tabular-nums">{original.completion_rate === null ? '-' : `${numberFormatter.format(original.completion_rate)}%`}</span>
            </span>
        ),
    },
    { id: 'listeners_count', accessorKey: 'listeners_count', header: 'Audio diputar', enableSorting: true, meta: { headerClassName: 'hidden md:table-cell', cellClassName: 'hidden md:table-cell' }, cell: ({ row: { original } }) => countCell(original.listeners_count) },
    { id: 'saves_count', accessorKey: 'saves_count', header: 'Disimpan', enableSorting: true, meta: { headerClassName: 'hidden md:table-cell', cellClassName: 'hidden md:table-cell' }, cell: ({ row: { original } }) => countCell(original.saves_count) },
    { id: 'comments_count', accessorKey: 'comments_count', header: 'Komentar', enableSorting: true, meta: { headerClassName: 'hidden lg:table-cell', cellClassName: 'hidden lg:table-cell' }, cell: ({ row: { original } }) => countCell(original.comments_count) },
];

export default function BookStats({ books, filters, pageSizes }: AdminBookStatsProps) {
    const table = useListTable(bookStats.url(), filters, { only: ['books', 'filters'] });

    return (
        <>
            <Head title="Statistik Buku" />
            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title="Statistik Buku"
                    description="Pembaca unik, yang menyelesaikan, yang memutar audio, serta jumlah simpan dan komentar"
                    breadcrumbs={[{ title: 'Statistik Buku', href: bookStats() }]}
                />
                <section className={cn('flex min-w-0 flex-col gap-4 rounded-2xl bg-card p-4 sm:p-5', ADMIN_FIELD_STYLES)}>
                    <ListSearch value={table.search} onChange={table.handleSearch} label="Cari judul atau penulis" />
                    <DataTable
                        columns={columns}
                        data={books.data}
                        getRowId={(book) => String(book.id)}
                        label="Statistik buku"
                        isLoading={table.isLoading}
                        sorting={table.sorting}
                        onSortingChange={table.handleSortingChange}
                        pagination={table.pagination(books, pageSizes)}
                        empty={<EmptyState icon={BookOpen} title="Tidak ada buku" description="Statistik muncul setelah buku dibaca pengguna." />}
                    />
                    <p className="text-xs text-muted-foreground">Selesai = pembaca yang menamatkan minimal satu versi ringkasan. Audio diputar = pembaca yang pernah memutar voice. Komentar tersembunyi tidak dihitung.</p>
                </section>
            </div>
        </>
    );
}
