import { Deferred, Head } from '@inertiajs/react';
import type { ApexOptions } from 'apexcharts';
import {
    BadgeCheck,
    ReceiptText,
    TrendingDown,
    TrendingUp,
    UserPlus,
    Wallet,
} from 'lucide-react';
import { useMemo } from 'react';
import { overview } from '@/actions/App/Http/Controllers/Admin/AnalyticsController';
import { AnalyticsSkeleton } from '@/components/admin/analytics-skeleton';
import { PeriodTabs } from '@/components/admin/period-tabs';
import { ApexChart, chartTheme } from '@/components/charts/apex-chart';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { StatCard } from '@/components/stat-card';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { formatRupiah } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type {
    AdminAnalyticsOverviewProps,
    AnalyticsFunnel,
    AnalyticsRevenue,
} from '@/types';

const numberFormatter = new Intl.NumberFormat('id-ID');
const compactRupiah = new Intl.NumberFormat('id-ID', {
    notation: 'compact',
    maximumFractionDigits: 1,
});
const dayFormatter = new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'short',
});
const monthFormatter = new Intl.DateTimeFormat('id-ID', {
    month: 'short',
    year: '2-digit',
});

function percent(part: number, whole: number): string {
    return whole === 0
        ? '0%'
        : `${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format((part / whole) * 100)}%`;
}

function bucketLabel(date: string, granularity: 'day' | 'month'): string {
    return granularity === 'month'
        ? monthFormatter.format(new Date(`${date}-01T00:00:00`))
        : dayFormatter.format(new Date(`${date}T00:00:00`));
}

export default function AnalyticsOverview({
    period,
    granularity,
    periods,
    revenue,
    funnel,
}: AdminAnalyticsOverviewProps) {
    return (
        <>
            <Head title="Analitik" />
            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title="Analitik"
                    description="Pendapatan dan konversi pembaca"
                    breadcrumbs={[{ title: 'Analitik', href: overview() }]}
                />

                <PeriodTabs
                    url={overview.url()}
                    value={period}
                    options={periods}
                />

                <Deferred
                    data={['revenue', 'funnel']}
                    fallback={<AnalyticsSkeleton />}
                >
                    {revenue && funnel ? (
                        <OverviewReport
                            granularity={granularity}
                            revenue={revenue}
                            funnel={funnel}
                        />
                    ) : (
                        <AnalyticsSkeleton />
                    )}
                </Deferred>
            </div>
        </>
    );
}

function OverviewReport({
    granularity,
    revenue,
    funnel,
}: {
    granularity: AdminAnalyticsOverviewProps['granularity'];
    revenue: AnalyticsRevenue;
    funnel: AnalyticsFunnel;
}) {
    const theme = chartTheme();

    const revenueOptions = useMemo<ApexOptions>(
        () => ({
            chart: {
                type: 'area',
                toolbar: { show: false },
                zoom: { enabled: false },
                fontFamily: theme.font,
                animations: { speed: 300 },
            },
            colors: [theme.primary],
            dataLabels: { enabled: false },
            stroke: { curve: 'monotoneCubic', width: 2.5 },
            fill: {
                type: 'gradient',
                gradient: {
                    shadeIntensity: 1,
                    opacityFrom: 0.35,
                    opacityTo: 0.02,
                    stops: [0, 100],
                },
            },
            grid: { borderColor: theme.border, strokeDashArray: 4 },
            xaxis: {
                categories: revenue.series.map((point) =>
                    bucketLabel(point.date, granularity),
                ),
                labels: {
                    style: { colors: theme.muted },
                    hideOverlappingLabels: true,
                    rotate: 0,
                },
                tickAmount: Math.min(revenue.series.length, 8),
                axisBorder: { show: false },
                axisTicks: { show: false },
            },
            yaxis: {
                min: 0,
                forceNiceScale: true,
                labels: {
                    style: { colors: theme.muted },
                    formatter: (value: number) =>
                        `Rp ${compactRupiah.format(value)}`,
                },
            },
            tooltip: {
                y: {
                    formatter: (
                        value: number,
                        options?: { dataPointIndex: number },
                    ) => {
                        const orders =
                            options === undefined
                                ? 0
                                : (revenue.series[options.dataPointIndex]
                                      ?.orders ?? 0);

                        return `${formatRupiah(value)} · ${numberFormatter.format(orders)} order`;
                    },
                },
            },
        }),
        [
            revenue.series,
            granularity,
            theme.font,
            theme.primary,
            theme.border,
            theme.muted,
        ],
    );

    const funnelSteps = useMemo(
        () => [
            { label: 'Daftar', value: funnel.registered },
            { label: 'Buat order', value: funnel.ordered },
            { label: 'Bayar', value: funnel.paid },
        ],
        [funnel],
    );

    const funnelOptions = useMemo<ApexOptions>(
        () => ({
            chart: {
                type: 'bar',
                toolbar: { show: false },
                fontFamily: theme.font,
                animations: { speed: 300 },
            },
            colors: [theme.primary, '#3d8c6b', '#86bfa3'],
            plotOptions: {
                bar: {
                    horizontal: true,
                    distributed: true,
                    borderRadius: 8,
                    barHeight: '62%',
                },
            },
            legend: { show: false },
            grid: { borderColor: theme.border, strokeDashArray: 4 },
            dataLabels: { enabled: false },
            xaxis: {
                categories: funnelSteps.map((step) => step.label),
                labels: {
                    style: { colors: theme.muted },
                    formatter: (value: string) =>
                        numberFormatter.format(Math.round(Number(value))),
                },
            },
            yaxis: {
                labels: { style: { colors: theme.muted, fontSize: '13px' } },
            },
            tooltip: {
                y: {
                    formatter: (value: number) =>
                        `${numberFormatter.format(value)} orang`,
                },
            },
        }),
        [
            funnel.registered,
            funnelSteps,
            theme.font,
            theme.primary,
            theme.border,
            theme.muted,
        ],
    );

    const change = revenue.change_percent;
    const ChangeIcon =
        change !== null && change < 0 ? TrendingDown : TrendingUp;

    return (
        <>
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    icon={Wallet}
                    label="Pendapatan"
                    value={revenue.total}
                    displayValue={formatRupiah(revenue.total)}
                    detail={
                        change === null ? (
                            'Belum ada pembanding periode lalu'
                        ) : (
                            <span
                                className={cn(
                                    'inline-flex items-center gap-1 font-medium',
                                    change < 0
                                        ? 'text-destructive'
                                        : 'text-primary',
                                )}
                            >
                                <ChangeIcon className="size-3.5" aria-hidden />
                                {change > 0 ? '+' : ''}
                                {new Intl.NumberFormat('id-ID').format(change)}%
                                dari periode lalu
                            </span>
                        )
                    }
                />
                <StatCard
                    icon={ReceiptText}
                    label="Order dibayar"
                    value={revenue.orders}
                    detail="Status lunas pada periode ini"
                />
                <StatCard
                    icon={BadgeCheck}
                    label="Rata-rata order"
                    value={revenue.average_order}
                    displayValue={formatRupiah(revenue.average_order)}
                    detail="Pendapatan dibagi order dibayar"
                />
                <StatCard
                    icon={UserPlus}
                    label="Pendaftar baru"
                    value={funnel.registered}
                    detail={`${percent(funnel.paid, funnel.registered)} jadi pembeli`}
                />
            </div>

            <div className="grid gap-5 xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">
                            Pendapatan per{' '}
                            {granularity === 'month' ? 'bulan' : 'hari'}
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="px-3 sm:px-4">
                        {revenue.orders === 0 ? (
                            <EmptyState
                                icon={Wallet}
                                title="Belum ada order dibayar"
                                description="Grafik muncul setelah ada pembayaran pada periode ini."
                            />
                        ) : (
                            <ApexChart
                                type="area"
                                height={320}
                                label={`Grafik pendapatan, total ${formatRupiah(revenue.total)}`}
                                series={[
                                    {
                                        name: 'Pendapatan',
                                        data: revenue.series.map(
                                            (point) => point.revenue,
                                        ),
                                    },
                                ]}
                                options={revenueOptions}
                            />
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">
                            Konversi pendaftar
                        </CardTitle>
                        <p className="text-sm text-muted-foreground">
                            Pendaftar pada periode ini yang lanjut membuat dan
                            membayar order.
                        </p>
                    </CardHeader>
                    <CardContent className="px-3 sm:px-4">
                        {funnel.registered === 0 ? (
                            <EmptyState
                                icon={UserPlus}
                                title="Belum ada pendaftar"
                                description="Funnel muncul setelah ada pengguna baru pada periode ini."
                            />
                        ) : (
                            <ApexChart
                                type="bar"
                                height={260}
                                label={`Funnel konversi: ${funnel.registered} daftar, ${funnel.ordered} buat order, ${funnel.paid} bayar`}
                                series={[
                                    {
                                        name: 'Pembaca',
                                        data: funnelSteps.map(
                                            (step) => step.value,
                                        ),
                                    },
                                ]}
                                options={funnelOptions}
                            />
                        )}
                        <dl className="mt-2 divide-y divide-border rounded-xl bg-background px-3.5 text-sm">
                            {funnelSteps.map((step, index) => (
                                <div
                                    key={step.label}
                                    className="flex items-baseline justify-between gap-3 py-2.5"
                                >
                                    <dt className="text-muted-foreground">
                                        {step.label}
                                    </dt>
                                    <dd className="text-right tabular-nums">
                                        <span className="font-semibold">
                                            {numberFormatter.format(step.value)}
                                        </span>
                                        {index > 0 && (
                                            <span className="ml-1.5 text-xs text-muted-foreground">
                                                {percent(
                                                    step.value,
                                                    funnelSteps[index - 1]
                                                        .value,
                                                )}{' '}
                                                dari{' '}
                                                {funnelSteps[
                                                    index - 1
                                                ].label.toLowerCase()}
                                            </span>
                                        )}
                                    </dd>
                                </div>
                            ))}
                        </dl>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
