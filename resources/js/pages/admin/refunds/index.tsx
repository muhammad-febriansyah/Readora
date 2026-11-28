import { Head, Link } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { Ban, Check, Eye, RotateCcw } from 'lucide-react';
import { show as showOrder } from '@/actions/App/Http/Controllers/Admin/OrderController';
import { index } from '@/actions/App/Http/Controllers/Admin/RefundRequestController';
import { ListSearch } from '@/components/admin/list-search';
import { RefundDecisionContent } from '@/components/admin/refund-decision-dialog';
import { RowActions } from '@/components/admin/row-actions';
import { RefundStatusBadge } from '@/components/admin/sales-badges';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Select, SelectContent, SelectGroup, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useListTable } from '@/hooks/use-list-table';
import { ADMIN_FIELD_STYLES, formatDateTime, formatRupiah, REFUND_STATUS_LABELS } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminRefundRow, AdminRefundsPageProps, RefundStatus } from '@/types';

const ALL = 'all';

const columns: ColumnDef<AdminRefundRow>[] = [
    {
        id: 'order_number',
        header: 'Order',
        cell: ({ row: { original } }) => (
            <span className="flex flex-col">
                <Link href={showOrder(original.order_id)} className="font-semibold hover:text-primary">
                    {original.order_number}
                </Link>
                <span className="text-xs text-muted-foreground">{formatRupiah(original.total)}</span>
            </span>
        ),
    },
    {
        id: 'customer',
        header: 'Pembeli',
        meta: { headerClassName: 'hidden lg:table-cell', cellClassName: 'hidden max-w-48 truncate text-muted-foreground lg:table-cell' },
        cell: ({ row: { original } }) => original.customer?.email ?? 'Akun dihapus',
    },
    {
        id: 'reason',
        header: 'Alasan',
        meta: { headerClassName: 'hidden md:table-cell', cellClassName: 'hidden max-w-64 min-w-48 whitespace-normal md:table-cell' },
        cell: ({ row: { original } }) => <span className="line-clamp-2">{original.reason}</span>,
    },
    {
        id: 'status',
        header: 'Status',
        cell: ({ row: { original } }) => <RefundStatusBadge status={original.status} />,
    },
    {
        id: 'created_at',
        accessorKey: 'created_at',
        header: 'Diajukan',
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
                label={`Aksi refund ${original.order_number}`}
                actions={[
                    { label: 'Lihat order', icon: Eye, href: showOrder(original.order_id) },
                    original.status === 'pending' && { label: 'Setujui', icon: Check, dialog: (close) => <RefundDecisionContent refund={original} decision="approve" onDone={close} /> },
                    original.status === 'pending' && { label: 'Tolak', icon: Ban, isDestructive: true, dialog: (close) => <RefundDecisionContent refund={original} decision="reject" onDone={close} /> },
                ]}
            />
        ),
    },
];

export default function RefundsIndex({ refunds, filters, pageSizes }: AdminRefundsPageProps) {
    const table = useListTable(index.url(), filters, { only: ['refunds', 'filters'] });

    return (
        <>
            <Head title="Refund" />

            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader title="Refund" description="Transfer dana manual dulu, lalu setujui agar akses dicabut" breadcrumbs={[{ title: 'Refund', href: index() }]} />
                <section className={cn('flex min-w-0 flex-col gap-4 rounded-2xl bg-card p-4 sm:p-5', ADMIN_FIELD_STYLES)}>
                    <div className="grid gap-3 md:grid-cols-[minmax(0,1fr)_190px]">
                        <ListSearch value={table.search} onChange={table.handleSearch} label="Cari nomor order atau email" />
                        <Select value={filters.status ?? ALL} onValueChange={(value) => table.visit({ ...filters, status: value === ALL ? null : (value as RefundStatus) })}>
                            <SelectTrigger className="w-full" aria-label="Filter status">
                                <SelectValue placeholder="Semua status" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    <SelectItem value={ALL}>Semua status</SelectItem>
                                    {Object.entries(REFUND_STATUS_LABELS).map(([value, label]) => (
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
                        data={refunds.data}
                        getRowId={(refund) => String(refund.id)}
                        label="Daftar refund"
                        isLoading={table.isLoading}
                        sorting={table.sorting}
                        onSortingChange={table.handleSortingChange}
                        pagination={table.pagination(refunds, pageSizes)}
                        empty={<EmptyState icon={RotateCcw} title="Tidak ada pengajuan refund" description="Pengajuan dari pengguna akan muncul di sini." />}
                    />
                </section>
            </div>
        </>
    );
}
