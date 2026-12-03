import { Head, Link, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { FolderTree, Pencil, Plus, Search, Trash2 } from 'lucide-react';
import { create, destroy, edit, index } from '@/actions/App/Http/Controllers/Admin/CategoryController';
import { LocaleBadge } from '@/components/admin/locale-badge';
import { RowActions } from '@/components/admin/row-actions';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useListTable } from '@/hooks/use-list-table';
import { ADMIN_FIELD_STYLES } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminCategoriesPageProps, AdminCategoryRow } from '@/types';

const columns: ColumnDef<AdminCategoryRow>[] = [
    {
        id: 'name',
        accessorKey: 'name',
        header: 'Kategori',
        enableSorting: true,
        meta: { cellClassName: 'min-w-44 whitespace-normal' },
        cell: ({ row: { original } }) => (
            <Link href={edit(original.id)} className="font-semibold hover:text-primary">
                {original.name}
            </Link>
        ),
    },
    {
        id: 'locales',
        header: 'Terjemahan',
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
        id: 'sub_categories_count',
        accessorKey: 'sub_categories_count',
        header: 'Subkategori',
        enableSorting: true,
        meta: { headerClassName: 'hidden sm:table-cell', cellClassName: 'hidden text-muted-foreground tabular-nums sm:table-cell' },
    },
    {
        id: 'books_count',
        accessorKey: 'books_count',
        header: 'Buku',
        enableSorting: true,
        meta: { cellClassName: 'text-muted-foreground tabular-nums' },
        cell: ({ row: { original } }) => original.books_count.toLocaleString('id-ID'),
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
                            title: 'Hapus kategori ini?',
                            description: `"${original.name}" dan subkategorinya akan dihapus. Kategori yang masih dipakai buku tidak bisa dihapus.`,
                            confirmLabel: 'Hapus kategori',
                            onConfirm: () => router.delete(destroy.url(original.id), { preserveScroll: true }),
                        },
                    },
                ]}
            />
        ),
    },
];

export default function CategoriesIndex({ categories, filters, pageSizes }: AdminCategoriesPageProps) {
    const table = useListTable(index.url(), filters, { only: ['categories', 'filters'] });

    return (
        <>
            <Head title="Kategori" />

            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title="Kategori"
                    description={`${categories.total.toLocaleString('id-ID')} kategori di sistem`}
                    breadcrumbs={[{ title: 'Kategori', href: index() }]}
                    actions={
                        <Button asChild className="h-11 rounded-full px-5 font-semibold shadow-none">
                            <Link href={create()}>
                                <Plus />
                                Tambah kategori
                            </Link>
                        </Button>
                    }
                />

                <section className={cn('min-w-0 rounded-2xl bg-card p-4 sm:p-5', ADMIN_FIELD_STYLES)}>
                    <div className="relative mb-4">
                        <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input type="search" value={table.search} onChange={(event) => table.handleSearch(event.target.value)} placeholder="Cari kategori…" aria-label="Cari kategori" className="pl-9" />
                    </div>
                    <DataTable
                        columns={columns}
                        data={categories.data}
                        getRowId={(category) => String(category.id)}
                        label="Daftar kategori"
                        isLoading={table.isLoading}
                        sorting={table.sorting}
                        onSortingChange={table.handleSortingChange}
                        pagination={table.pagination(categories, pageSizes)}
                        empty={<EmptyState icon={FolderTree} title="Kategori tidak ditemukan" description="Coba kata kunci lain atau tambah kategori baru." />}
                    />
                </section>
            </div>
        </>
    );
}
