import { Head, Link, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { BadgeCheck, Pencil, Plus, Trash2 } from 'lucide-react';
import { create, destroy, edit, index } from '@/actions/App/Http/Controllers/Admin/MembershipPlanController';
import { ListSearch } from '@/components/admin/list-search';
import { RowActions } from '@/components/admin/row-actions';
import { ActiveBadge } from '@/components/admin/sales-badges';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { useListTable } from '@/hooks/use-list-table';
import { ADMIN_FIELD_STYLES, formatRupiah } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminPlanRow, AdminPlansPageProps } from '@/types';

const columns: ColumnDef<AdminPlanRow>[] = [
    {
        id: 'name',
        accessorKey: 'name',
        header: 'Paket',
        enableSorting: true,
        meta: { cellClassName: 'min-w-40 whitespace-normal' },
        cell: ({ row: { original } }) => (
            <Link href={edit(original.id)} className="font-semibold hover:text-primary">
                {original.name}
            </Link>
        ),
    },
    {
        id: 'price',
        accessorKey: 'price',
        header: 'Harga',
        enableSorting: true,
        meta: { cellClassName: 'tabular-nums' },
        cell: ({ row: { original } }) => formatRupiah(original.price),
    },
    {
        id: 'access',
        header: 'Akses',
        meta: { headerClassName: 'hidden md:table-cell', cellClassName: 'hidden text-muted-foreground md:table-cell' },
        cell: ({ row: { original } }) => `${original.seats} akun, ${original.duration_days ? `${original.duration_days} hari` : 'lifetime'}`,
    },
    {
        id: 'orders_count',
        accessorKey: 'orders_count',
        header: 'Order',
        enableSorting: true,
        meta: { headerClassName: 'hidden sm:table-cell', cellClassName: 'hidden text-muted-foreground tabular-nums sm:table-cell' },
    },
    {
        id: 'status',
        header: 'Status',
        cell: ({ row: { original } }) => <ActiveBadge isActive={original.is_active} />,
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
                            title: 'Hapus paket ini?',
                            description: `"${original.name}" akan dihapus. Paket yang sudah pernah dibeli tidak bisa dihapus.`,
                            confirmLabel: 'Hapus paket',
                            onConfirm: () => router.delete(destroy.url(original.id), { preserveScroll: true }),
                        },
                    },
                ]}
            />
        ),
    },
];

export default function PlansIndex({ plans, filters, pageSizes }: AdminPlansPageProps) {
    const table = useListTable(index.url(), filters, { only: ['plans', 'filters'] });

    return (
        <>
            <Head title="Paket" />

            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title="Paket Membership"
                    description={`${plans.total.toLocaleString('id-ID')} paket`}
                    breadcrumbs={[{ title: 'Paket', href: index() }]}
                    actions={
                        <Button asChild className="h-11 rounded-full px-5 font-semibold shadow-none">
                            <Link href={create()}>
                                <Plus />
                                Tambah paket
                            </Link>
                        </Button>
                    }
                />
                <section className={cn('flex min-w-0 flex-col gap-4 rounded-2xl bg-card p-4 sm:p-5', ADMIN_FIELD_STYLES)}>
                    <ListSearch value={table.search} onChange={table.handleSearch} label="Cari paket" />
                    <DataTable
                        columns={columns}
                        data={plans.data}
                        getRowId={(plan) => String(plan.id)}
                        label="Daftar paket"
                        isLoading={table.isLoading}
                        sorting={table.sorting}
                        onSortingChange={table.handleSortingChange}
                        pagination={table.pagination(plans, pageSizes)}
                        empty={<EmptyState icon={BadgeCheck} title="Belum ada paket" description="Buat paket agar pengguna bisa membeli membership." />}
                    />
                </section>
            </div>
        </>
    );
}
