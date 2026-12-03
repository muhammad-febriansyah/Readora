import { Head, Link } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { CreditCard, RotateCcw } from 'lucide-react';
import type { ReactNode } from 'react';
import { index, show } from '@/actions/App/Http/Controllers/Admin/OrderController';
import { index as refundsIndex } from '@/actions/App/Http/Controllers/Admin/RefundRequestController';
import { show as showUser } from '@/actions/App/Http/Controllers/Admin/UserController';
import { OrderStatusBadge, RefundStatusBadge } from '@/components/admin/sales-badges';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Separator } from '@/components/ui/separator';
import { formatDateTime, formatRupiah, ORDER_STATUS_LABELS } from '@/lib/admin';
import { ORDER_STATUS_TONES } from '@/lib/badge-tones';
import type { AdminOrderDetail, AdminOrderPayment, AdminOrderRefund } from '@/types';

function DetailRow({ label, children }: { label: string; children: ReactNode }) {
    return (
        <>
            <div className="flex flex-wrap items-center justify-between gap-2 py-3">
                <span className="text-sm text-muted-foreground">{label}</span>
                <span className="text-sm font-medium">{children}</span>
            </div>
            <Separator className="last:hidden" />
        </>
    );
}

const paymentColumns: ColumnDef<AdminOrderPayment>[] = [
    { id: 'provider', header: 'Provider', cell: ({ row: { original } }) => original.provider },
    { id: 'reference', header: 'Referensi', meta: { cellClassName: 'max-w-48 truncate text-muted-foreground' }, cell: ({ row: { original } }) => original.transaction_id ?? original.reference },
    { id: 'amount', header: 'Jumlah', meta: { cellClassName: 'tabular-nums' }, cell: ({ row: { original } }) => formatRupiah(original.amount) },
    {
        id: 'status',
        header: 'Status',
        cell: ({ row: { original } }) => (
            <Badge variant={ORDER_STATUS_TONES[original.status] ?? 'neutral'} className="rounded-full">
                {ORDER_STATUS_LABELS[original.status] ?? original.status}
            </Badge>
        ),
    },
    { id: 'paid_at', header: 'Dibayar', meta: { headerClassName: 'hidden md:table-cell', cellClassName: 'hidden text-muted-foreground md:table-cell' }, cell: ({ row: { original } }) => formatDateTime(original.paid_at) },
];

const refundColumns: ColumnDef<AdminOrderRefund>[] = [
    { id: 'reason', header: 'Alasan', meta: { cellClassName: 'min-w-52 whitespace-normal' }, cell: ({ row: { original } }) => original.reason },
    { id: 'status', header: 'Status', cell: ({ row: { original } }) => <RefundStatusBadge status={original.status} /> },
    { id: 'admin_note', header: 'Catatan', meta: { headerClassName: 'hidden md:table-cell', cellClassName: 'hidden max-w-52 whitespace-normal text-muted-foreground md:table-cell' }, cell: ({ row: { original } }) => original.admin_note ?? '-' },
    { id: 'created_at', header: 'Diajukan', meta: { headerClassName: 'hidden lg:table-cell', cellClassName: 'hidden text-muted-foreground lg:table-cell' }, cell: ({ row: { original } }) => formatDateTime(original.created_at) },
];

export default function ShowOrder({ order }: { order: AdminOrderDetail }) {
    return (
        <>
            <Head title={order.order_number} />

            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title={order.order_number}
                    description={`${order.plan}, ${formatRupiah(order.total)}`}
                    breadcrumbs={[
                        { title: 'Order', href: index() },
                        { title: order.order_number, href: show(order.id) },
                    ]}
                    actions={
                        order.refunds.some((refund) => refund.status === 'pending') ? (
                            <Button asChild variant="outline" className="h-11 rounded-full bg-card shadow-none">
                                <Link href={refundsIndex({ query: { status: 'pending' } })}>
                                    <RotateCcw />
                                    Proses refund
                                </Link>
                            </Button>
                        ) : undefined
                    }
                />

                <div className="grid min-w-0 items-start gap-5 lg:grid-cols-2">
                    <Card className="gap-2 p-5 sm:p-6">
                        <CardHeader className="px-0">
                            <CardTitle className="text-base">Ringkasan order</CardTitle>
                        </CardHeader>
                        <CardContent className="px-0">
                            <DetailRow label="Status">
                                <OrderStatusBadge status={order.status} />
                            </DetailRow>
                            <DetailRow label="Subtotal">{formatRupiah(order.subtotal)}</DetailRow>
                            <DetailRow label={order.coupon ? `Diskon (${order.coupon})` : 'Diskon'}>{formatRupiah(order.discount)}</DetailRow>
                            <DetailRow label="Total">{formatRupiah(order.total)}</DetailRow>
                            <DetailRow label="Dibuat">{formatDateTime(order.created_at)}</DetailRow>
                            <DetailRow label="Dibayar">{formatDateTime(order.paid_at)}</DetailRow>
                        </CardContent>
                    </Card>

                    <Card className="gap-2 p-5 sm:p-6">
                        <CardHeader className="px-0">
                            <CardTitle className="text-base">Pembeli dan akses</CardTitle>
                        </CardHeader>
                        <CardContent className="px-0">
                            <DetailRow label="Pembeli">
                                {order.customer ? (
                                    <Link href={showUser(order.customer.id)} className="hover:text-primary">
                                        {order.customer.name}
                                    </Link>
                                ) : (
                                    'Akun dihapus'
                                )}
                            </DetailRow>
                            <DetailRow label="Email">{order.customer?.email ?? '-'}</DetailRow>
                            {order.is_top_up ? (
                                <DetailRow label="Token AI">{(order.ai_tokens ?? 0).toLocaleString('id-ID')}</DetailRow>
                            ) : (
                                <>
                                    <DetailRow label="Membership">{order.membership ? (order.membership.status === 'active' ? 'Aktif' : 'Dicabut') : 'Belum ada'}</DetailRow>
                                    <DetailRow label="Mulai">{formatDateTime(order.membership?.starts_at)}</DetailRow>
                                    <DetailRow label="Berakhir">{order.membership ? (order.membership.ends_at ? formatDateTime(order.membership.ends_at) : 'Lifetime') : '-'}</DetailRow>
                                </>
                            )}
                        </CardContent>
                    </Card>
                </div>

                <section className="flex min-w-0 flex-col gap-4 rounded-2xl bg-card p-5 sm:p-6">
                    <h2 className="text-base font-semibold">Pembayaran</h2>
                    <DataTable columns={paymentColumns} data={order.payments} getRowId={(payment) => String(payment.id)} label="Riwayat pembayaran" empty={<EmptyState icon={CreditCard} title="Belum ada pembayaran" />} />
                </section>

                <section className="flex min-w-0 flex-col gap-4 rounded-2xl bg-card p-5 sm:p-6">
                    <h2 className="text-base font-semibold">Refund</h2>
                    <DataTable columns={refundColumns} data={order.refunds} getRowId={(refund) => String(refund.id)} label="Riwayat refund" empty={<EmptyState icon={RotateCcw} title="Tidak ada pengajuan refund" />} />
                </section>
            </div>
        </>
    );
}
