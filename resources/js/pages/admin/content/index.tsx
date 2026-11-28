import { Head, Link, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { FileText, Pencil, Plus, Trash2 } from 'lucide-react';
import { create, destroy, edit, index } from '@/actions/App/Http/Controllers/Admin/ContentPageController';
import { ListSearch } from '@/components/admin/list-search';
import { LocaleBadge } from '@/components/admin/locale-badge';
import { RowActions } from '@/components/admin/row-actions';
import { StatusBadge } from '@/components/admin/status-badge';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { useListTable } from '@/hooks/use-list-table';
import { ADMIN_FIELD_STYLES, formatDateTime } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminContentPageRow, AdminContentPagesProps } from '@/types';

export default function ContentIndex({ type, pages, filters, pageSizes }: AdminContentPagesProps) {
    const table = useListTable(index.url(type.value), filters, { only: ['pages', 'filters'] });

    const columns: ColumnDef<AdminContentPageRow>[] = [
        {
            id: 'slug',
            accessorKey: 'slug',
            header: 'Judul',
            enableSorting: true,
            meta: { cellClassName: 'min-w-52 whitespace-normal' },
            cell: ({ row: { original } }) => (
                <Link href={edit({ type: type.value, contentPage: original.id })} className="flex flex-col">
                    <span className="font-semibold hover:text-primary">{original.title}</span>
                    <span className="text-xs text-muted-foreground">/{original.slug}</span>
                </Link>
            ),
        },
        {
            id: 'locales',
            header: 'Bahasa',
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
            id: 'status',
            header: 'Status',
            cell: ({ row: { original } }) => <StatusBadge status={original.is_published ? 'published' : 'draft'} />,
        },
        {
            id: 'updated_at',
            accessorKey: 'updated_at',
            header: 'Diubah',
            enableSorting: true,
            meta: { headerClassName: 'hidden lg:table-cell', cellClassName: 'hidden text-muted-foreground lg:table-cell' },
            cell: ({ row: { original } }) => formatDateTime(original.updated_at),
        },
        {
            id: 'actions',
            header: () => <span className="sr-only">Aksi</span>,
            meta: { cellClassName: 'w-px' },
            cell: ({ row: { original } }) => (
                <RowActions
                    label={`Aksi ${original.title}`}
                    actions={[
                        { label: 'Edit', icon: Pencil, href: edit({ type: type.value, contentPage: original.id }) },
                        !original.is_required && {
                            label: 'Hapus',
                            icon: Trash2,
                            isDestructive: true,
                            confirm: {
                                title: `Hapus ${type.label.toLowerCase()} ini?`,
                                description: `"${original.title}" akan terhapus permanen.`,
                                confirmLabel: 'Hapus',
                                onConfirm: () => router.delete(destroy.url({ type: type.value, contentPage: original.id }), { preserveScroll: true }),
                            },
                        },
                    ]}
                />
            ),
        },
    ];

    return (
        <>
            <Head title={type.label} />

            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title={type.label}
                    description={type.value === 'blog' ? 'Artikel untuk aplikasi' : 'Kebijakan privasi, syarat, refund, dan halaman lain'}
                    breadcrumbs={[{ title: type.label, href: index(type.value) }]}
                    actions={
                        <Button asChild className="h-11 rounded-full px-5 font-semibold shadow-none">
                            <Link href={create(type.value)}>
                                <Plus />
                                Tambah
                            </Link>
                        </Button>
                    }
                />
                <section className={cn('flex min-w-0 flex-col gap-4 rounded-2xl bg-card p-4 sm:p-5', ADMIN_FIELD_STYLES)}>
                    <ListSearch value={table.search} onChange={table.handleSearch} label="Cari judul atau slug" />
                    <DataTable
                        columns={columns}
                        data={pages.data}
                        getRowId={(page) => String(page.id)}
                        label={`Daftar ${type.label}`}
                        isLoading={table.isLoading}
                        sorting={table.sorting}
                        onSortingChange={table.handleSortingChange}
                        pagination={table.pagination(pages, pageSizes)}
                        empty={<EmptyState icon={FileText} title="Belum ada konten" description="Tambahkan konten pertama." />}
                    />
                </section>
            </div>
        </>
    );
}
