import { Head, Link, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import type { ApexOptions } from 'apexcharts';
import { BadgePercent, Download, ReceiptText, RotateCcw, ShoppingBag, TrendingUp, Wallet, XCircle } from 'lucide-react';
import { useMemo, useRef, useState } from 'react';
import { show as showOrder } from '@/actions/App/Http/Controllers/Admin/OrderController';
import { exportMethod as exportReport, index } from '@/actions/App/Http/Controllers/Admin/TransactionReportController';
import { ListSearch } from '@/components/admin/list-search';
import { OrderStatusBadge } from '@/components/admin/sales-badges';
import { ApexChart, chartTheme } from '@/components/charts/apex-chart';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
import { StatCard } from '@/components/stat-card';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectGroup, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { ADMIN_FIELD_STYLES, formatDateTime, formatRupiah, ORDER_STATUS_LABELS } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { TransactionReportFilters, TransactionReportPageProps, TransactionReportRow } from '@/types';

const ALL = 'all';
const numberFormatter = new Intl.NumberFormat('id-ID');
const compactRupiah = new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 });
const dayFormatter = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short' });
const monthFormatter = new Intl.DateTimeFormat('id-ID', { month: 'short', year: '2-digit' });
const rangeFormatter = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });

/** A local calendar date as YYYY-MM-DD. */
function isoDate(date: Date): string {
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
}

function presets(): { value: string; label: string; from: string; to: string }[] {
    const today = new Date();
    const daysAgo = (days: number) => new Date(today.getFullYear(), today.getMonth(), today.getDate() - days);

    return [
        { value: 'today', label: 'Hari ini', from: isoDate(today), to: isoDate(today) },
        { value: '7d', label: '7 hari', from: isoDate(daysAgo(6)), to: isoDate(today) },
        { value: '30d', label: '30 hari', from: isoDate(daysAgo(29)), to: isoDate(today) },
        { value: 'month', label: 'Bulan ini', from: isoDate(new Date(today.getFullYear(), today.getMonth(), 1)), to: isoDate(today) },
        { value: 'last-month', label: 'Bulan lalu', from: isoDate(new Date(today.getFullYear(), today.getMonth() - 1, 1)), to: isoDate(new Date(today.getFullYear(), today.getMonth(), 0)) },
        { value: 'year', label: 'Tahun ini', from: isoDate(new Date(today.getFullYear(), 0, 1)), to: isoDate(today) },
    ];
}

function reportQuery(filters: TransactionReportFilters, page?: number): Record<string, string | number> {
    return Object.fromEntries(
        Object.entries({
            from: filters.from,
            to: filters.to,
            status: filters.status,
            plan: filters.plan,
            search: filters.search,
            per_page: filters.per_page === 20 ? null : filters.per_page,
            page: page && page > 1 ? page : null,
        }).filter((entry): entry is [string, string | number] => entry[1] !== null && entry[1] !== ''),
    );
}

const columns: ColumnDef<TransactionReportRow>[] = [
    {
        id: 'order_number',
        header: 'Order',
        cell: ({ row: { original } }) => (
            <Link href={showOrder(original.id)} className="font-semibold hover:text-primary">
                {original.order_number}
            </Link>
        ),
    },
    {
        id: 'created_at',
        header: 'Dibuat',
        meta: { cellClassName: 'whitespace-nowrap text-muted-foreground' },
        cell: ({ row: { original } }) => formatDateTime(original.created_at),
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
        header: 'Paket',
        meta: { headerClassName: 'hidden lg:table-cell', cellClassName: 'hidden text-muted-foreground lg:table-cell' },
        cell: ({ row: { original } }) => (
            <span className="flex flex-col">
                <span>{original.plan ?? '-'}</span>
                {original.coupon && <span className="text-xs text-primary">Kupon {original.coupon}</span>}
            </span>
        ),
    },
    {
        id: 'discount',
        header: 'Diskon',
        meta: { headerClassName: 'hidden xl:table-cell', cellClassName: 'hidden tabular-nums text-muted-foreground xl:table-cell' },
        cell: ({ row: { original } }) => (original.discount > 0 ? `- ${formatRupiah(original.discount)}` : '-'),
    },
    {
        id: 'total',
        header: 'Total',
        meta: { cellClassName: 'tabular-nums font-medium whitespace-nowrap' },
        cell: ({ row: { original } }) => formatRupiah(original.total),
    },
    {
        id: 'status',
        header: 'Status',
        cell: ({ row: { original } }) => <OrderStatusBadge status={original.status} />,
    },
    {
        id: 'provider',
        header: 'Metode',
        meta: { headerClassName: 'hidden 2xl:table-cell', cellClassName: 'hidden text-muted-foreground capitalize 2xl:table-cell' },
        cell: ({ row: { original } }) => original.provider ?? '-',
    },
];

export default function TransactionReport({ filters, summary, trend, byPlan, byCoupon, transactions, plans, pageSizes }: TransactionReportPageProps) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [isLoading, setIsLoading] = useState(false);
    const [dateError, setDateError] = useState<string | undefined>();
    const searchTimeout = useRef<ReturnType<typeof setTimeout> | null>(null);
    const theme = chartTheme();
    const presetOptions = useMemo(() => presets(), []);
    const activePreset = presetOptions.find((preset) => preset.from === filters.from && preset.to === filters.to)?.value ?? '';

    function visit(next: TransactionReportFilters, page?: number): void {
        router.get(index.url({ query: reportQuery(next, page) }), {}, {
            preserveScroll: true,
            preserveState: true,
            replace: true,
            onStart: () => setIsLoading(true),
            onFinish: () => setIsLoading(false),
            onError: (errors) => setDateError(errors.from ?? errors.to),
            onSuccess: () => setDateError(undefined),
        });
    }

    function handleSearch(value: string): void {
        setSearch(value);

        if (searchTimeout.current) {
            clearTimeout(searchTimeout.current);
        }

        searchTimeout.current = setTimeout(() => visit({ ...filters, search: value.trim() || null }), 300);
    }

    const chartOptions = useMemo<ApexOptions>(
        () => ({
            chart: { type: 'area', toolbar: { show: false }, zoom: { enabled: false }, fontFamily: theme.font, animations: { speed: 300 } },
            colors: [theme.primary, '#e11d48'],
            dataLabels: { enabled: false },
            stroke: { curve: 'monotoneCubic', width: [2.5, 2] },
            fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.3, opacityTo: 0.02, stops: [0, 100] } },
            grid: { borderColor: theme.border, strokeDashArray: 4 },
            legend: { position: 'top', horizontalAlign: 'left', labels: { colors: theme.muted } },
            xaxis: {
                categories: trend.series.map((point) =>
                    trend.granularity === 'month' ? monthFormatter.format(new Date(`${point.date}-01T00:00:00`)) : dayFormatter.format(new Date(`${point.date}T00:00:00`)),
                ),
                labels: { style: { colors: theme.muted }, hideOverlappingLabels: true, rotate: 0 },
                tickAmount: Math.min(trend.series.length, 8),
                axisBorder: { show: false },
                axisTicks: { show: false },
            },
            yaxis: { min: 0, forceNiceScale: true, labels: { style: { colors: theme.muted }, formatter: (value: number) => `Rp ${compactRupiah.format(value)}` } },
            tooltip: {
                y: {
                    formatter: (value: number, options?: { seriesIndex: number; dataPointIndex: number }) => {
                        const orders = options && options.seriesIndex === 0 ? (trend.series[options.dataPointIndex]?.orders ?? 0) : null;

                        return orders === null ? formatRupiah(value) : `${formatRupiah(value)} · ${numberFormatter.format(orders)} order`;
                    },
                },
            },
        }),
        [trend, theme.font, theme.primary, theme.border, theme.muted],
    );

    const rangeLabel = `${rangeFormatter.format(new Date(`${filters.from}T00:00:00`))} – ${rangeFormatter.format(new Date(`${filters.to}T00:00:00`))}`;
    const exportUrl = exportReport.url({ query: reportQuery({ ...filters, per_page: 20 }) });

    return (
        <>
            <Head title="Laporan Transaksi" />
            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title="Laporan Transaksi"
                    description={`Order yang dibuat ${rangeLabel}`}
                    breadcrumbs={[{ title: 'Laporan Transaksi', href: index() }]}
                    actions={
                        <Button asChild className="h-11 rounded-full px-5 font-semibold shadow-none">
                            <a href={exportUrl} download>
                                <Download />
                                Ekspor CSV
                            </a>
                        </Button>
                    }
                />

                <section className={cn('grid gap-4 rounded-2xl bg-card p-4 sm:p-5', ADMIN_FIELD_STYLES)} aria-label="Filter laporan">
                    <ToggleGroup
                        type="single"
                        value={activePreset}
                        onValueChange={(value) => {
                            const preset = presetOptions.find((option) => option.value === value);

                            if (preset) {
                                visit({ ...filters, from: preset.from, to: preset.to });
                            }
                        }}
                        aria-label="Rentang cepat"
                        className="flex-wrap justify-start gap-2"
                    >
                        {presetOptions.map((preset) => (
                            <ToggleGroupItem
                                key={preset.value}
                                value={preset.value}
                                className="h-9 flex-none rounded-full! bg-background px-4 font-medium text-muted-foreground hover:bg-accent hover:text-accent-foreground data-[state=on]:bg-primary data-[state=on]:text-primary-foreground"
                            >
                                {preset.label}
                            </ToggleGroupItem>
                        ))}
                    </ToggleGroup>

                    <div className="grid gap-3 md:grid-cols-2 xl:grid-cols-[160px_160px_minmax(0,1fr)_180px_200px]">
                        <label className="grid gap-1.5 text-xs font-medium text-muted-foreground">
                            Dari tanggal
                            <Input type="date" value={filters.from} max={filters.to} onChange={(event) => event.target.value && visit({ ...filters, from: event.target.value })} />
                        </label>
                        <label className="grid gap-1.5 text-xs font-medium text-muted-foreground">
                            Sampai tanggal
                            <Input type="date" value={filters.to} min={filters.from} onChange={(event) => event.target.value && visit({ ...filters, to: event.target.value })} />
                        </label>
                        <div className="grid gap-1.5 self-end">
                            <ListSearch value={search} onChange={handleSearch} label="Cari no. order, nama, atau email" />
                        </div>
                        <div className="self-end">
                            <Select value={filters.status ?? ALL} onValueChange={(value) => visit({ ...filters, status: value === ALL ? null : (value as TransactionReportFilters['status']) })}>
                                <SelectTrigger className="w-full" aria-label="Filter status">
                                    <SelectValue />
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
                        <div className="self-end">
                            <Select value={filters.plan ? String(filters.plan) : ALL} onValueChange={(value) => visit({ ...filters, plan: value === ALL ? null : Number(value) })}>
                                <SelectTrigger className="w-full" aria-label="Filter paket">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectGroup>
                                        <SelectItem value={ALL}>Semua paket</SelectItem>
                                        {plans.map((plan) => (
                                            <SelectItem key={plan.value} value={plan.value}>
                                                {plan.label}
                                            </SelectItem>
                                        ))}
                                    </SelectGroup>
                                </SelectContent>
                            </Select>
                        </div>
                    </div>
                    <InputError message={dateError} />
                </section>

                <div className={cn('grid gap-3 transition-opacity sm:grid-cols-2 xl:grid-cols-4', isLoading && 'opacity-60')}>
                    <StatCard icon={Wallet} label="Pendapatan bersih" value={summary.net} displayValue={formatRupiah(summary.net)} detail="Total order lunas setelah diskon" />
                    <StatCard icon={ShoppingBag} label="Order lunas" value={summary.paid} detail={`dari ${numberFormatter.format(summary.orders)} order dibuat`} />
                    <StatCard icon={TrendingUp} label="Rata-rata per order" value={summary.average} displayValue={formatRupiah(summary.average)} detail="Pendapatan bersih ÷ order lunas" />
                    <StatCard
                        icon={ReceiptText}
                        label="Konversi pembayaran"
                        value={summary.conversion ?? 0}
                        displayValue={summary.conversion === null ? '-' : `${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(summary.conversion)}%`}
                        detail="Order yang dibayar (termasuk yang direfund)"
                    />
                    <StatCard icon={Wallet} label="Pendapatan kotor" value={summary.gross} displayValue={formatRupiah(summary.gross)} detail="Harga paket sebelum diskon" />
                    <StatCard icon={BadgePercent} label="Diskon kupon" value={summary.discount} displayValue={formatRupiah(summary.discount)} detail="Potongan pada order yang dibayar" />
                    <StatCard icon={RotateCcw} label="Refund" value={summary.refunded_amount} displayValue={formatRupiah(summary.refunded_amount)} detail={`${numberFormatter.format(summary.refunded)} order direfund`} />
                    <StatCard icon={XCircle} label="Belum dibayar" value={summary.pending + summary.unpaid} detail={`${numberFormatter.format(summary.pending)} menunggu · ${numberFormatter.format(summary.unpaid)} gagal/kedaluwarsa`} />
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Pendapatan per {trend.granularity === 'month' ? 'bulan' : 'hari'}</CardTitle>
                    </CardHeader>
                    <CardContent className="px-3 sm:px-4">
                        {summary.paid === 0 && summary.refunded === 0 ? (
                            <EmptyState icon={Wallet} title="Belum ada order dibayar" description="Grafik muncul setelah ada pembayaran pada rentang ini." />
                        ) : (
                            <ApexChart
                                type="area"
                                height={300}
                                label={`Grafik pendapatan, total ${formatRupiah(summary.net)}`}
                                series={[
                                    { name: 'Pendapatan', data: trend.series.map((point) => point.revenue) },
                                    { name: 'Refund', data: trend.series.map((point) => point.refunded) },
                                ]}
                                options={chartOptions}
                            />
                        )}
                    </CardContent>
                </Card>

                <div className="grid gap-5 xl:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">Per paket</CardTitle>
                        </CardHeader>
                        <CardContent>
                            {byPlan.length === 0 ? (
                                <p className="text-sm text-muted-foreground">Belum ada order lunas.</p>
                            ) : (
                                <ul className="grid gap-3">
                                    {byPlan.map((plan) => (
                                        <li key={plan.name} className="grid gap-1.5">
                                            <div className="flex items-baseline justify-between gap-3 text-sm">
                                                <span className="font-medium">{plan.name}</span>
                                                <span className="tabular-nums">
                                                    {formatRupiah(plan.revenue)} <span className="text-xs text-muted-foreground">· {numberFormatter.format(plan.orders)} order</span>
                                                </span>
                                            </div>
                                            <div className="h-2 overflow-hidden rounded-full bg-background">
                                                <div className="h-full rounded-full bg-primary" style={{ width: `${summary.net > 0 ? Math.max(2, Math.round((plan.revenue / summary.net) * 100)) : 0}%` }} />
                                            </div>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">Kupon terpakai</CardTitle>
                        </CardHeader>
                        <CardContent>
                            {byCoupon.length === 0 ? (
                                <p className="text-sm text-muted-foreground">Belum ada kupon dipakai pada order lunas.</p>
                            ) : (
                                <table className="w-full text-sm">
                                    <thead>
                                        <tr className="text-left text-xs text-muted-foreground">
                                            <th className="pb-2 font-medium">Kode</th>
                                            <th className="pb-2 text-right font-medium">Order</th>
                                            <th className="pb-2 text-right font-medium">Diskon</th>
                                            <th className="pb-2 text-right font-medium">Pendapatan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {byCoupon.map((coupon) => (
                                            <tr key={coupon.code} className="border-t border-border">
                                                <td className="py-2 font-medium">{coupon.code}</td>
                                                <td className="py-2 text-right tabular-nums">{numberFormatter.format(coupon.orders)}</td>
                                                <td className="py-2 text-right tabular-nums">{formatRupiah(coupon.discount)}</td>
                                                <td className="py-2 text-right tabular-nums">{formatRupiah(coupon.revenue)}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            )}
                        </CardContent>
                    </Card>
                </div>

                <section className={cn('grid min-w-0 gap-4 rounded-2xl bg-card p-4 sm:p-5', ADMIN_FIELD_STYLES)}>
                    <h2 className="text-base font-semibold">Daftar transaksi</h2>
                    <DataTable
                        columns={columns}
                        data={transactions.data}
                        getRowId={(row) => String(row.id)}
                        label="Daftar transaksi"
                        isLoading={isLoading}
                        empty={<EmptyState icon={ReceiptText} title="Tidak ada transaksi" description="Ubah rentang tanggal atau filter." />}
                        pagination={{
                            currentPage: transactions.current_page,
                            lastPage: transactions.last_page,
                            perPage: transactions.per_page,
                            total: transactions.total,
                            from: transactions.from,
                            to: transactions.to,
                            pageSizes,
                            pageUrl: (page) => index.url({ query: reportQuery(filters, page) }),
                            onPageChange: (page) => visit(filters, page),
                            onPageSizeChange: (pageSize) => visit({ ...filters, per_page: pageSize }),
                        }}
                    />
                </section>
            </div>
        </>
    );
}
