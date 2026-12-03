import { Head, Link, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { Image, Pencil, Plus, Trash2 } from 'lucide-react';
import { create, destroy, edit, index } from '@/actions/App/Http/Controllers/Admin/BannerController';
import { ListSearch } from '@/components/admin/list-search';
import { RowActions } from '@/components/admin/row-actions';
import { ActiveBadge } from '@/components/admin/sales-badges';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { useListTable } from '@/hooks/use-list-table';
import { ADMIN_FIELD_STYLES, BANNER_PLACEMENT_LABELS, formatDateTime } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminBanner, AdminBannersPageProps } from '@/types';

const columns: ColumnDef<AdminBanner>[] = [
    {
        id: 'title',
        header: 'Banner',
        meta: { cellClassName: 'min-w-52 whitespace-normal' },
        cell: ({ row: { original } }) => (
            <Link href={edit(original.id)} className="flex items-center gap-3">
                <span className="flex h-11 w-16 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-background">
                    {original.image_url ? <img src={original.image_url} alt="" className="size-full object-cover" /> : <Image className="size-4 text-muted-foreground" aria-hidden="true" />}
                </span>
                <span className="font-semibold hover:text-primary">{original.display_title}</span>
            </Link>
        ),
    },
    {
        id: 'placement',
        accessorKey: 'placement',
        header: 'Posisi',
        enableSorting: true,
        meta: { headerClassName: 'hidden md:table-cell', cellClassName: 'hidden text-muted-foreground md:table-cell' },
        cell: ({ row: { original } }) => BANNER_PLACEMENT_LABELS[original.placement] ?? original.placement,
    },
    {
        id: 'ends_at',
        accessorKey: 'ends_at',
        header: 'Berakhir',
        enableSorting: true,
        meta: { headerClassName: 'hidden lg:table-cell', cellClassName: 'hidden text-muted-foreground lg:table-cell' },
        cell: ({ row: { original } }) => (original.ends_at ? formatDateTime(original.ends_at) : 'Tanpa batas'),
    },
    { id: 'status', header: 'Status', cell: ({ row: { original } }) => <ActiveBadge isActive={original.is_active} /> },
    {
        id: 'actions',
        header: () => <span className="sr-only">Aksi</span>,
        meta: { cellClassName: 'w-px' },
        cell: ({ row: { original } }) => (
            <RowActions
                label={`Aksi ${original.display_title}`}
                actions={[
                    { label: 'Edit', icon: Pencil, href: edit(original.id) },
                    {
                        label: 'Hapus',
                        icon: Trash2,
                        isDestructive: true,
                        confirm: {
                            title: 'Hapus banner ini?',
                            description: `"${original.display_title}" akan terhapus permanen.`,
                            confirmLabel: 'Hapus banner',
                            onConfirm: () => router.delete(destroy.url(original.id), { preserveScroll: true }),
                        },
                    },
                ]}
            />
        ),
    },
];

export default function BannersIndex({ banners, filters, pageSizes }: AdminBannersPageProps) {
    const table = useListTable(index.url(), filters, { only: ['banners', 'filters'] });

    return (
        <>
            <Head title="Banner" />
            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title="Banner"
                    description="Promo di beranda dan popup aplikasi"
                    breadcrumbs={[{ title: 'Banner', href: index() }]}
                    actions={
                        <Button asChild className="h-11 rounded-full px-5 font-semibold shadow-none">
                            <Link href={create()}>
                                <Plus />
                                Tambah banner
                            </Link>
                        </Button>
                    }
                />
                <section className={cn('flex min-w-0 flex-col gap-4 rounded-2xl bg-card p-4 sm:p-5', ADMIN_FIELD_STYLES)}>
                    <ListSearch value={table.search} onChange={table.handleSearch} label="Cari banner" />
                    <DataTable
                        columns={columns}
                        data={banners.data}
                        getRowId={(banner) => String(banner.id)}
                        label="Daftar banner"
                        isLoading={table.isLoading}
                        sorting={table.sorting}
                        onSortingChange={table.handleSortingChange}
                        pagination={table.pagination(banners, pageSizes)}
                        empty={<EmptyState icon={Image} title="Belum ada banner" description="Buat banner untuk promosi di aplikasi." />}
                    />
                </section>
            </div>
        </>
    );
}
