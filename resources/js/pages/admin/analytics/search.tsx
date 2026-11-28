import { Deferred, Head } from '@inertiajs/react';
import type { ApexOptions } from 'apexcharts';
import { Search, SearchX } from 'lucide-react';
import { useMemo } from 'react';
import { search as searchAnalytics } from '@/actions/App/Http/Controllers/Admin/AnalyticsController';
import { AnalyticsSkeleton } from '@/components/admin/analytics-skeleton';
import { PeriodTabs } from '@/components/admin/period-tabs';
import { ApexChart, chartTheme } from '@/components/charts/apex-chart';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { StatCard } from '@/components/stat-card';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { formatDateTime } from '@/lib/admin';
import type { AdminSearchAnalyticsProps, AnalyticsSearches } from '@/types';

const numberFormatter = new Intl.NumberFormat('id-ID');
const CHART_TERMS = 10;

export default function SearchAnalytics({
    period,
    periods,
    searches,
}: AdminSearchAnalyticsProps) {
    return (
        <>
            <Head title="Pencarian" />
            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title="Pencarian"
                    description="Apa yang dicari pembaca di katalog aplikasi"
                    breadcrumbs={[
                        { title: 'Pencarian', href: searchAnalytics() },
                    ]}
                />

                <PeriodTabs
                    url={searchAnalytics.url()}
                    value={period}
                    options={periods}
                />

                <Deferred
                    data="searches"
                    fallback={<AnalyticsSkeleton statCards={2} />}
                >
                    {searches ? (
                        <SearchReport searches={searches} />
                    ) : (
                        <AnalyticsSkeleton statCards={2} />
                    )}
                </Deferred>
            </div>
        </>
    );
}

function SearchReport({ searches }: { searches: AnalyticsSearches }) {
    const theme = chartTheme();
    const chartTerms = searches.top.slice(0, CHART_TERMS);
    const zeroRate =
        searches.total === 0
            ? 0
            : (searches.zero_results / searches.total) * 100;

    const options = useMemo<ApexOptions>(
        () => ({
            chart: {
                type: 'bar',
                toolbar: { show: false },
                fontFamily: theme.font,
                animations: { speed: 300 },
            },
            colors: [theme.primary],
            plotOptions: {
                bar: { horizontal: true, borderRadius: 6, barHeight: '60%' },
            },
            dataLabels: { enabled: true, style: { fontWeight: 600 } },
            grid: { borderColor: theme.border, strokeDashArray: 4 },
            xaxis: {
                categories: chartTerms.map((term) => term.term),
                labels: { style: { colors: theme.muted } },
            },
            yaxis: {
                labels: {
                    style: { colors: theme.muted, fontSize: '13px' },
                    maxWidth: 180,
                },
            },
            tooltip: {
                y: {
                    formatter: (value: number) =>
                        `${numberFormatter.format(value)} pencarian`,
                },
            },
        }),
        [chartTerms, theme.font, theme.primary, theme.border, theme.muted],
    );

    return (
        <>
            <div className="grid gap-4 sm:grid-cols-2">
                <StatCard
                    icon={Search}
                    label="Total pencarian"
                    value={searches.total}
                    detail="Halaman pertama hasil pencarian"
                />
                <StatCard
                    icon={SearchX}
                    label="Tanpa hasil"
                    value={searches.zero_results}
                    detail={`${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(zeroRate)}% dari semua pencarian`}
                />
            </div>

            <div className="grid gap-5 xl:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">
                            Kata kunci terpopuler
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="px-3 sm:px-4">
                        {chartTerms.length === 0 ? (
                            <EmptyState
                                icon={Search}
                                title="Belum ada pencarian"
                                description="Data muncul setelah pembaca mencari buku di aplikasi."
                            />
                        ) : (
                            <ApexChart
                                type="bar"
                                height={Math.max(220, chartTerms.length * 36)}
                                label="Grafik kata kunci terpopuler"
                                series={[
                                    {
                                        name: 'Pencarian',
                                        data: chartTerms.map(
                                            (term) => term.searches,
                                        ),
                                    },
                                ]}
                                options={options}
                            />
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">
                            Dicari tapi tidak ditemukan
                        </CardTitle>
                        <p className="text-sm text-muted-foreground">
                            Kandidat buku yang perlu ditambahkan ke katalog.
                        </p>
                    </CardHeader>
                    <CardContent>
                        {searches.missing.length === 0 ? (
                            <EmptyState
                                icon={SearchX}
                                title="Semua pencarian menemukan buku"
                                description="Kata kunci tanpa hasil akan muncul di sini."
                            />
                        ) : (
                            <ol className="divide-y divide-border">
                                {searches.missing.map((term) => (
                                    <li
                                        key={term.term}
                                        className="flex items-center justify-between gap-3 py-2.5"
                                    >
                                        <span className="min-w-0">
                                            <span className="block truncate font-medium">
                                                {term.term}
                                            </span>
                                            <span className="text-xs text-muted-foreground">
                                                Terakhir{' '}
                                                {formatDateTime(
                                                    term.last_searched_at,
                                                )}
                                            </span>
                                        </span>
                                        <span className="shrink-0 text-sm font-semibold tabular-nums">
                                            {numberFormatter.format(
                                                term.searches,
                                            )}
                                            ×
                                        </span>
                                    </li>
                                ))}
                            </ol>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
