import { Head, Link, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { Eye, EyeOff, MessageSquare, Trash2 } from 'lucide-react';
import { edit as editBook } from '@/actions/App/Http/Controllers/Admin/BookController';
import { destroy, index, toggle } from '@/actions/App/Http/Controllers/Admin/CommentController';
import { show as showUser } from '@/actions/App/Http/Controllers/Admin/UserController';
import { ListSearch } from '@/components/admin/list-search';
import { RowActions } from '@/components/admin/row-actions';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Select, SelectContent, SelectGroup, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useListTable } from '@/hooks/use-list-table';
import { ADMIN_FIELD_STYLES, formatDateTime } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminCommentRow, AdminCommentsPageProps } from '@/types';

const ALL = 'all';

const columns: ColumnDef<AdminCommentRow>[] = [
    {
        id: 'body',
        header: 'Komentar',
        meta: { cellClassName: 'max-w-96 min-w-56 whitespace-normal' },
        cell: ({ row: { original } }) => (
            <span className="flex flex-col gap-0.5">
                <span className="line-clamp-2">{original.body}</span>
                <Link href={editBook(original.book.id)} className="line-clamp-1 text-xs text-muted-foreground hover:text-primary">
                    {original.book.title}
                </Link>
            </span>
        ),
    },
    {
        id: 'author',
        header: 'Penulis',
        meta: { headerClassName: 'hidden md:table-cell', cellClassName: 'hidden max-w-44 truncate md:table-cell' },
        cell: ({ row: { original } }) => (
            <Link href={showUser(original.author.id)} className="hover:text-primary">
                {original.author.name}
            </Link>
        ),
    },
    {
        id: 'reports_count',
        accessorKey: 'reports_count',
        header: 'Laporan',
        enableSorting: true,
        cell: ({ row: { original } }) => (
            <Badge variant={original.reports_count > 0 ? 'danger' : 'neutral'} className="rounded-full">
                {original.reports_count}
            </Badge>
        ),
    },
    {
        id: 'state',
        header: 'Status',
        meta: { headerClassName: 'hidden sm:table-cell', cellClassName: 'hidden sm:table-cell' },
        cell: ({ row: { original } }) => (
            <Badge variant={original.is_hidden ? 'orange' : 'success'} className="rounded-full">
                {original.is_hidden ? 'Disembunyikan' : 'Tampil'}
            </Badge>
        ),
    },
    {
        id: 'created_at',
        accessorKey: 'created_at',
        header: 'Dikirim',
        enableSorting: true,
        meta: { headerClassName: 'hidden xl:table-cell', cellClassName: 'hidden text-muted-foreground xl:table-cell' },
        cell: ({ row: { original } }) => formatDateTime(original.created_at),
    },
    {
        id: 'actions',
        header: () => <span className="sr-only">Aksi</span>,
        meta: { cellClassName: 'w-px' },
        cell: ({ row: { original } }) => (
            <RowActions
                label={`Aksi komentar ${original.author.name}`}
                actions={[
                    {
                        label: original.is_hidden ? 'Tampilkan' : 'Sembunyikan',
                        icon: original.is_hidden ? Eye : EyeOff,
                        onSelect: () => router.post(toggle.url(original.id), {}, { preserveScroll: true }),
                    },
                    {
                        label: 'Hapus',
                        icon: Trash2,
                        isDestructive: true,
                        confirm: {
                            title: 'Hapus komentar ini?',
                            description: 'Komentar dan laporannya akan terhapus permanen.',
                            confirmLabel: 'Hapus',
                            onConfirm: () => router.delete(destroy.url(original.id), { preserveScroll: true }),
                        },
                    },
                ]}
            />
        ),
    },
];

export default function CommentsIndex({ comments, filters, pageSizes }: AdminCommentsPageProps) {
    const table = useListTable(index.url(), filters);

    return (
        <>
            <Head title="Komentar" />
            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader title="Komentar" description="Moderasi komentar dan laporan pengguna" breadcrumbs={[{ title: 'Komentar', href: index() }]} />
                <section className={cn('flex min-w-0 flex-col gap-4 rounded-2xl bg-card p-4 sm:p-5', ADMIN_FIELD_STYLES)}>
                    <div className="grid gap-3 md:grid-cols-[minmax(0,1fr)_190px]">
                        <ListSearch value={table.search} onChange={table.handleSearch} label="Cari isi komentar" />
                        <Select value={filters.state ?? ALL} onValueChange={(value) => table.visit({ ...filters, state: value === ALL ? null : (value as 'reported' | 'visible' | 'hidden') })}>
                            <SelectTrigger className="w-full" aria-label="Filter status">
                                <SelectValue placeholder="Semua komentar" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    <SelectItem value={ALL}>Semua komentar</SelectItem>
                                    <SelectItem value="reported">Dilaporkan</SelectItem>
                                    <SelectItem value="visible">Tampil</SelectItem>
                                    <SelectItem value="hidden">Disembunyikan</SelectItem>
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                    </div>
                    <DataTable
                        columns={columns}
                        data={comments.data}
                        getRowId={(comment) => String(comment.id)}
                        label="Daftar komentar"
                        isLoading={table.isLoading}
                        sorting={table.sorting}
                        onSortingChange={table.handleSortingChange}
                        pagination={table.pagination(comments, pageSizes)}
                        empty={<EmptyState icon={MessageSquare} title="Tidak ada komentar" description="Komentar pengguna akan muncul di sini." />}
                    />
                </section>
            </div>
        </>
    );
}
