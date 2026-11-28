import { Head, Link, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { Pencil, Plus, TicketPercent, Trash2 } from 'lucide-react';
import { create, destroy, edit, index } from '@/actions/App/Http/Controllers/Admin/CouponController';
import { ListSearch } from '@/components/admin/list-search';
import { RowActions } from '@/components/admin/row-actions';
import { ActiveBadge } from '@/components/admin/sales-badges';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { useListTable } from '@/hooks/use-list-table';
import { ADMIN_FIELD_STYLES, formatDateTime, formatRupiah } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminCoupon, AdminCouponsPageProps } from '@/types';

const columns: ColumnDef<AdminCoupon>[] = [
    {
        id: 'code',
        accessorKey: 'code',
        header: 'Kode',
        enableSorting: true,
        cell: ({ row: { original } }) => (
            <Link href={edit(original.id)} className="font-semibold hover:text-primary">
                {original.code}
            </Link>
        ),
    },
    {
        id: 'value',
        accessorKey: 'value',
        header: 'Diskon',
        enableSorting: true,
        meta: { cellClassName: 'tabular-nums' },
        cell: ({ row: { original } }) => (original.type === 'percent' ? `${original.value}%` : formatRupiah(original.value)),
    },
    {
        id: 'redeemed_count',
        accessorKey: 'redeemed_count',
        header: 'Dipakai',
        enableSorting: true,
        meta: { headerClassName: 'hidden sm:table-cell', cellClassName: 'hidden text-muted-foreground tabular-nums sm:table-cell' },
        cell: ({ row: { original } }) => `${original.redeemed_count}${original.max_redemptions ? ` / ${original.max_redemptions}` : ''}`,
    },
    {
        id: 'expires_at',
        accessorKey: 'expires_at',
        header: 'Berakhir',
        enableSorting: true,
        meta: { headerClassName: 'hidden lg:table-cell', cellClassName: 'hidden text-muted-foreground lg:table-cell' },
        cell: ({ row: { original } }) => (original.expires_at ? formatDateTime(original.expires_at) : 'Tanpa batas'),
    },
    {
        id: 'status',
        header: 'Status',
        cell: ({ row: { original } }) => <ActiveBadge isActive={original.is_redeemable} />,
    },
    {
        id: 'actions',
        header: () => <span className="sr-only">Aksi</span>,
        meta: { cellClassName: 'w-px' },
        cell: ({ row: { original } }) => (
            <RowActions
                label={`Aksi ${original.code}`}
                actions={[
                    { label: 'Edit', icon: Pencil, href: edit(original.id) },
                    {
                        label: 'Hapus',
                        icon: Trash2,
                        isDestructive: true,
                        confirm: {
                            title: 'Hapus kupon ini?',
                            description: `"${original.code}" akan dihapus. Kupon yang sudah dipakai order tidak bisa dihapus.`,
                            confirmLabel: 'Hapus kupon',
                            onConfirm: () => router.delete(destroy.url(original.id), { preserveScroll: true }),
                        },
                    },
                ]}
            />
        ),
    },
];

export default function CouponsIndex({ coupons, filters, pageSizes }: AdminCouponsPageProps) {
    const table = useListTable(index.url(), filters, { only: ['coupons', 'filters'] });

    return (
        <>
            <Head title="Kupon" />

            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title="Kupon"
                    description={`${coupons.total.toLocaleString('id-ID')} kupon`}
                    breadcrumbs={[{ title: 'Kupon', href: index() }]}
                    actions={
                        <Button asChild className="h-11 rounded-full px-5 font-semibold shadow-none">
                            <Link href={create()}>
                                <Plus />
                                Tambah kupon
                            </Link>
                        </Button>
                    }
                />
                <section className={cn('flex min-w-0 flex-col gap-4 rounded-2xl bg-card p-4 sm:p-5', ADMIN_FIELD_STYLES)}>
                    <ListSearch value={table.search} onChange={table.handleSearch} label="Cari kode kupon" />
                    <DataTable
                        columns={columns}
                        data={coupons.data}
                        getRowId={(coupon) => String(coupon.id)}
                        label="Daftar kupon"
                        isLoading={table.isLoading}
                        sorting={table.sorting}
                        onSortingChange={table.handleSortingChange}
                        pagination={table.pagination(coupons, pageSizes)}
                        empty={<EmptyState icon={TicketPercent} title="Belum ada kupon" description="Buat kupon untuk promosi." />}
                    />
                </section>
            </div>
        </>
    );
}
