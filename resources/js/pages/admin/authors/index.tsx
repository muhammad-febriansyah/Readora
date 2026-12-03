import { Head, Link, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { Pencil, Plus, Search, Trash2, UserRoundPen } from 'lucide-react';
import { create, destroy, edit, index } from '@/actions/App/Http/Controllers/Admin/AuthorController';
import { LocaleBadge } from '@/components/admin/locale-badge';
import { RowActions } from '@/components/admin/row-actions';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useInitials } from '@/hooks/use-initials';
import { useListTable } from '@/hooks/use-list-table';
import { ADMIN_FIELD_STYLES } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminAuthorRow, AdminAuthorsPageProps } from '@/types';

const dateFormatter = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });

function AuthorIdentity({ author }: { author: AdminAuthorRow }) {
    const getInitials = useInitials();

    return (
        <Link href={edit(author.id)} className="flex min-w-0 items-center gap-3">
            <Avatar className="size-10 shrink-0">
                <AvatarImage src={author.photo_url ?? undefined} alt="" />
                <AvatarFallback className="bg-accent text-sm font-semibold text-accent-foreground">{getInitials(author.name)}</AvatarFallback>
            </Avatar>
            <span className="line-clamp-2 font-semibold hover:text-primary">{author.name}</span>
        </Link>
    );
}

const columns: ColumnDef<AdminAuthorRow>[] = [
    {
        id: 'name',
        accessorKey: 'name',
        header: 'Penulis',
        enableSorting: true,
        meta: { cellClassName: 'min-w-52 whitespace-normal' },
        cell: ({ row: { original } }) => <AuthorIdentity author={original} />,
    },
    {
        id: 'locales',
        header: 'Bio',
        meta: { headerClassName: 'hidden md:table-cell', cellClassName: 'hidden md:table-cell' },
        cell: ({ row: { original } }) =>
            original.locales.length === 0 ? (
                <span className="text-xs text-muted-foreground">Belum ada</span>
            ) : (
                <span className="flex gap-1">
                    {original.locales.map((locale) => (
                        <LocaleBadge key={locale} locale={locale} />
                    ))}
                </span>
            ),
    },
    {
        id: 'books_count',
        accessorKey: 'books_count',
        header: 'Buku',
        enableSorting: true,
        meta: { cellClassName: 'text-muted-foreground tabular-nums' },
    },
    {
        id: 'updated_at',
        accessorKey: 'updated_at',
        header: 'Diubah',
        enableSorting: true,
        meta: { headerClassName: 'hidden lg:table-cell', cellClassName: 'hidden text-muted-foreground lg:table-cell' },
        cell: ({ row: { original } }) => (original.updated_at ? dateFormatter.format(new Date(original.updated_at)) : '-'),
    },
    {
        id: 'actions',
        header: () => <span className="sr-only">Aksi</span>,
        meta: { cellClassName: 'w-px' },
        cell: ({ row: { original } }) => (
            <RowActions
                label={`Aksi ${original.name}`}
                actions={[
                    { label: 'Edit', icon: Pencil, href: edit(original.id) },
                    {
                        label: 'Hapus',
                        icon: Trash2,
                        isDestructive: true,
                        confirm: {
                            title: 'Hapus penulis ini?',
                            description: `"${original.name}" akan dihapus. Penulis yang masih terhubung ke buku tidak bisa dihapus.`,
                            confirmLabel: 'Hapus penulis',
                            onConfirm: () => router.delete(destroy.url(original.id), { preserveScroll: true }),
                        },
                    },
                ]}
            />
        ),
    },
];

export default function AuthorsIndex({ authors, filters, pageSizes }: AdminAuthorsPageProps) {
    const table = useListTable(index.url(), filters, { only: ['authors', 'filters'] });

    return (
        <>
            <Head title="Penulis" />

            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title="Penulis"
                    description={`${authors.total.toLocaleString('id-ID')} penulis di sistem`}
                    breadcrumbs={[{ title: 'Penulis', href: index() }]}
                    actions={
                        <Button asChild className="h-11 rounded-full px-5 font-semibold shadow-none">
                            <Link href={create()}>
                                <Plus />
                                Tambah penulis
                            </Link>
                        </Button>
                    }
                />

                <section className={cn('min-w-0 rounded-2xl bg-card p-4 sm:p-5', ADMIN_FIELD_STYLES)}>
                    <div className="relative mb-4">
                        <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input type="search" value={table.search} onChange={(event) => table.handleSearch(event.target.value)} placeholder="Cari penulis…" aria-label="Cari penulis" className="pl-9" />
                    </div>
                    <DataTable
                        columns={columns}
                        data={authors.data}
                        getRowId={(author) => String(author.id)}
                        label="Daftar penulis"
                        isLoading={table.isLoading}
                        sorting={table.sorting}
                        onSortingChange={table.handleSortingChange}
                        pagination={table.pagination(authors, pageSizes)}
                        empty={<EmptyState icon={UserRoundPen} title="Penulis tidak ditemukan" description="Coba kata kunci lain atau tambah penulis baru." />}
                    />
                </section>
            </div>
        </>
    );
}
