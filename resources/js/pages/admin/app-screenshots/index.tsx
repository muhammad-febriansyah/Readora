import { Head, Link, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { Pencil, Plus, Smartphone, Trash2 } from 'lucide-react';
import { create, destroy, edit, index } from '@/actions/App/Http/Controllers/Admin/AppScreenshotController';
import { ListSearch } from '@/components/admin/list-search';
import { RowActions } from '@/components/admin/row-actions';
import { ActiveBadge } from '@/components/admin/sales-badges';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { useListTable } from '@/hooks/use-list-table';
import { ADMIN_FIELD_STYLES } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminAppScreenshot, AdminAppScreenshotsPageProps } from '@/types';

const columns: ColumnDef<AdminAppScreenshot>[] = [
    {
        id: 'title',
        accessorKey: 'title',
        header: 'Screenshot',
        enableSorting: true,
        meta: { cellClassName: 'min-w-56' },
        cell: ({ row: { original } }) => (
            <Link href={edit(original.id)} className="flex items-center gap-3">
                <img src={original.image_url} alt="" loading="lazy" className="h-16 w-8 shrink-0 rounded-md bg-background object-cover object-top" />
                <span className="flex min-w-0 flex-col">
                    <span className="truncate font-semibold hover:text-primary">{original.display_title}</span>
                    {original.display_caption && <span className="line-clamp-1 text-xs text-muted-foreground">{original.display_caption}</span>}
                </span>
            </Link>
        ),
    },
    { id: 'sort_order', accessorKey: 'sort_order', header: 'Urutan', enableSorting: true, meta: { headerClassName: 'hidden sm:table-cell', cellClassName: 'hidden tabular-nums sm:table-cell' } },
    { id: 'status', header: 'Status', cell: ({ row: { original } }) => <ActiveBadge isActive={original.is_active} /> },
    {
        id: 'actions',
        header: () => <span className="sr-only">Aksi</span>,
        meta: { cellClassName: 'w-px' },
        cell: ({ row: { original } }) => (
            <RowActions
                label={`Aksi screenshot ${original.display_title}`}
                actions={[
                    { label: 'Edit', icon: Pencil, href: edit(original.id) },
                    {
                        label: 'Hapus',
                        icon: Trash2,
                        isDestructive: true,
                        confirm: {
                            title: 'Hapus screenshot ini?',
                            description: `Screenshot "${original.display_title}" dan gambarnya akan terhapus permanen.`,
                            confirmLabel: 'Hapus screenshot',
                            onConfirm: () => router.delete(destroy.url(original.id), { preserveScroll: true }),
                        },
                    },
                ]}
            />
        ),
    },
];

export default function AppScreenshotsIndex({ screenshots, filters, pageSizes }: AdminAppScreenshotsPageProps) {
    const table = useListTable(index.url(), filters, { only: ['screenshots', 'filters'] });

    return (
        <>
            <Head title="Screenshot Aplikasi" />
            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title="Screenshot Aplikasi"
                    description="Tampilan aplikasi yang muncul di bagian Lihat aplikasinya di website. Bagian itu tersembunyi selama belum ada screenshot aktif."
                    breadcrumbs={[{ title: 'Screenshot Aplikasi', href: index() }]}
                    actions={
                        <Button asChild className="h-11 rounded-full px-5 font-semibold shadow-none">
                            <Link href={create()}>
                                <Plus />
                                Tambah screenshot
                            </Link>
                        </Button>
                    }
                />
                <section className={cn('flex min-w-0 flex-col gap-4 rounded-2xl bg-card p-4 sm:p-5', ADMIN_FIELD_STYLES)}>
                    <ListSearch value={table.search} onChange={table.handleSearch} label="Cari judul atau keterangan" />
                    <DataTable
                        columns={columns}
                        data={screenshots.data}
                        getRowId={(screenshot) => String(screenshot.id)}
                        label="Daftar screenshot aplikasi"
                        isLoading={table.isLoading}
                        sorting={table.sorting}
                        onSortingChange={table.handleSortingChange}
                        pagination={table.pagination(screenshots, pageSizes)}
                        empty={<EmptyState icon={Smartphone} title="Belum ada screenshot" description="Unggah tampilan asli aplikasi, misalnya beranda, pemutar audio, dan chat Libbi." />}
                    />
                </section>
            </div>
        </>
    );
}
