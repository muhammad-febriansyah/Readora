import { Head, Link } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { Eye, ReceiptText } from 'lucide-react';
import { index, show } from '@/actions/App/Http/Controllers/Admin/OrderController';
import { ListSearch } from '@/components/admin/list-search';
import { RowActions } from '@/components/admin/row-actions';
import { OrderStatusBadge } from '@/components/admin/sales-badges';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Select, SelectContent, SelectGroup, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useListTable } from '@/hooks/use-list-table';
import { ADMIN_FIELD_STYLES, formatDateTime, formatRupiah, ORDER_STATUS_LABELS } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminOrderRow, AdminOrdersPageProps, OrderStatus } from '@/types';

const ALL = 'all';

const columns: ColumnDef<AdminOrderRow>[] = [
    {
        id: 'order_number',
        accessorKey: 'order_number',
        header: 'Order',
        enableSorting: true,
        cell: ({ row: { original } }) => (
            <Link href={show(original.id)} className="font-semibold hover:text-primary">
                {original.order_number}
            </Link>
        ),
    },
    {
        id: 'customer',
        header: 'Pembeli',
        meta: { headerClassName: 'hidden md:table-cell', cellClassName: 'hidden max-w-56 md:table-cell' },
        cell: ({ row: { original } }) =>
            original.customer ? (
                <span className="block min-w-0">
                    <span className="block truncate font-medium">{original.customer.name}</span>
                    <span className="block truncate text-xs text-muted-foreground">{original.customer.email}</span>
                </span>
            ) : (
                <span className="text-muted-foreground">Akun dihapus</span>
            ),
    },
    {
        id: 'plan',
        accessorKey: 'plan',
        header: 'Paket',
        meta: { headerClassName: 'hidden xl:table-cell', cellClassName: 'hidden text-muted-foreground xl:table-cell' },
    },
    {
        id: 'total',
        accessorKey: 'total',
        header: 'Total',
        enableSorting: true,
        meta: { cellClassName: 'tabular-nums' },
        cell: ({ row: { original } }) => formatRupiah(original.total),
    },
    {
        id: 'status',
        header: 'Status',
        cell: ({ row: { original } }) => <OrderStatusBadge status={original.status} />,
    },
    {
        id: 'created_at',
        accessorKey: 'created_at',
        header: 'Dibuat',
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
                label={`Aksi ${original.order_number}`}
                actions={[
                    { label: 'Lihat detail', icon: Eye, href: show(original.id) },
                ]}
            />
        ),
    },
];

export default function OrdersIndex({ orders, filters, pageSizes }: AdminOrdersPageProps) {
    const table = useListTable(index.url(), filters, { only: ['orders', 'filters'] });

    return (
        <>
            <Head title="Order" />

            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader title="Order" description={`${orders.total.toLocaleString('id-ID')} order`} breadcrumbs={[{ title: 'Order', href: index() }]} />
                <section className={cn('flex min-w-0 flex-col gap-4 rounded-2xl bg-card p-4 sm:p-5', ADMIN_FIELD_STYLES)}>
                    <div className="grid gap-3 md:grid-cols-[minmax(0,1fr)_190px]">
                        <ListSearch value={table.search} onChange={table.handleSearch} label="Cari nomor order, nama, atau email" />
                        <Select value={filters.status ?? ALL} onValueChange={(value) => table.visit({ ...filters, status: value === ALL ? null : (value as OrderStatus) })}>
                            <SelectTrigger className="w-full" aria-label="Filter status">
                                <SelectValue placeholder="Semua status" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    <SelectItem value={ALL}>Semua status</SelectItem>
                                    {Object.entries(ORDER_STATUS_LABELS).map(([value, label]) => (
                                        <SelectItem key={value} value={value}>
                                            {label}
                                        </SelectItem>
                                    ))}
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                    </div>
                    <DataTable
                        columns={columns}
                        data={orders.data}
                        getRowId={(order) => String(order.id)}
                        label="Daftar order"
                        isLoading={table.isLoading}
                        sorting={table.sorting}
                        onSortingChange={table.handleSortingChange}
                        pagination={table.pagination(orders, pageSizes)}
                        empty={<EmptyState icon={ReceiptText} title="Order tidak ditemukan" description="Order akan muncul setelah pengguna checkout." />}
                    />
                </section>
            </div>
        </>
    );
}
