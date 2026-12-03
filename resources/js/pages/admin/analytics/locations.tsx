import { Deferred, Head, router } from '@inertiajs/react';
import type { ApexOptions } from 'apexcharts';
import { Building2, Globe2, MapPin, MapPinned } from 'lucide-react';
import { useMemo } from 'react';
import { locations as locationAnalytics } from '@/actions/App/Http/Controllers/Admin/AnalyticsController';
import { AnalyticsSkeleton } from '@/components/admin/analytics-skeleton';
import { ApexChart, chartTheme } from '@/components/charts/apex-chart';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { StatCard } from '@/components/stat-card';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { formatDateTime } from '@/lib/admin';
import type { AdminLocationAnalyticsProps, AnalyticsLocations } from '@/types';

const numberFormatter = new Intl.NumberFormat('id-ID');
const percentFormatter = new Intl.NumberFormat('id-ID', {
    maximumFractionDigits: 1,
});
const CHART_PROVINCES = 12;

export default function LocationAnalytics({
    locations,
}: AdminLocationAnalyticsProps) {
    return (
        <>
            <Head title="Lokasi Pengguna" />
            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title="Lokasi Pengguna"
                    description="Dari mana pembaca memakai aplikasi, menurut HP mereka setelah mengizinkan lokasi"
                    breadcrumbs={[
                        {
                            title: 'Lokasi Pengguna',
                            href: locationAnalytics(),
                        },
                    ]}
                />

                <Deferred
                    data="locations"
                    fallback={<AnalyticsSkeleton statCards={4} />}
                >
                    {locations ? (
                        <LocationReport locations={locations} />
                    ) : (
                        <AnalyticsSkeleton statCards={4} />
                    )}
                </Deferred>
            </div>
        </>
    );
}

function LocationReport({ locations }: { locations: AnalyticsLocations }) {
    const theme = chartTheme();
    const chartProvinces = locations.provinces.slice(0, CHART_PROVINCES);
    const countryName =
        locations.countries.find((country) => country.code === locations.country)
            ?.name ?? 'Tidak diketahui';
    const share =
        locations.readers === 0
            ? 0
            : (locations.located / locations.readers) * 100;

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
                categories: chartProvinces.map((province) => province.name),
                labels: { style: { colors: theme.muted } },
            },
            yaxis: {
                labels: {
                    style: { colors: theme.muted, fontSize: '13px' },
                    maxWidth: 200,
                },
            },
            tooltip: {
                y: {
                    formatter: (value: number) =>
                        `${numberFormatter.format(value)} pembaca`,
                },
            },
        }),
        [chartProvinces, theme.font, theme.primary, theme.border, theme.muted],
    );

    if (locations.located === 0) {
        return (
            <Card>
                <CardContent className="py-10">
                    <EmptyState
                        icon={MapPin}
                        title="Belum ada lokasi"
                        description="Data muncul setelah pembaca mengizinkan lokasi di aplikasi. Yang disimpan hanya kabupaten/kota, provinsi, dan negara."
                    />
                </CardContent>
            </Card>
        );
    }

    return (
        <>
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    icon={MapPin}
                    label="Pembaca dengan lokasi"
                    value={locations.located}
                    detail={`${percentFormatter.format(share)}% dari ${numberFormatter.format(locations.readers)} pembaca`}
                />
                <StatCard
                    icon={Globe2}
                    label="Negara"
                    value={locations.countries.length}
                    detail="Negara asal pembaca"
                />
                <StatCard
                    icon={MapPinned}
                    label="Provinsi"
                    value={locations.provinces.length}
                    detail={`Di ${countryName}`}
                />
                <StatCard
                    icon={Building2}
                    label="Kabupaten/kota"
                    value={locations.cities.length}
                    detail={`Di ${countryName}`}
                />
            </div>

            {locations.countries.length > 1 && (
                <ToggleGroup
                    type="single"
                    value={locations.country ?? ''}
                    onValueChange={(country) => {
                        if (country && country !== locations.country) {
                            router.get(
                                locationAnalytics.url(),
                                { country },
                                {
                                    preserveScroll: true,
                                    preserveState: true,
                                    replace: true,
                                },
                            );
                        }
                    }}
                    aria-label="Negara"
                    className="flex-wrap justify-start gap-2"
                >
                    {locations.countries
                        .filter((country) => country.code !== null)
                        .map((country) => (
                            <ToggleGroupItem
                                key={country.code}
                                value={country.code ?? ''}
                                className="h-9 flex-none rounded-full! bg-card px-4 font-medium text-muted-foreground hover:bg-accent hover:text-accent-foreground data-[state=on]:bg-primary data-[state=on]:text-primary-foreground"
                            >
                                {country.name}
                                <span className="ml-1.5 tabular-nums opacity-70">
                                    {numberFormatter.format(country.readers)}
                                </span>
                            </ToggleGroupItem>
                        ))}
                </ToggleGroup>
            )}

            <div className="grid gap-5 xl:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">
                            Provinsi terbanyak di {countryName}
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="px-3 sm:px-4">
                        <ApexChart
                            type="bar"
                            height={Math.max(220, chartProvinces.length * 36)}
                            label={`Grafik provinsi pembaca di ${countryName}`}
                            series={[
                                {
                                    name: 'Pembaca',
                                    data: chartProvinces.map(
                                        (province) => province.readers,
                                    ),
                                },
                            ]}
                            options={options}
                        />
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">
                            Kabupaten/kota di {countryName}
                        </CardTitle>
                        <p className="text-sm text-muted-foreground">
                            {locations.cities.length >= 50
                                ? '50 teratas menurut jumlah pembaca.'
                                : 'Menurut jumlah pembaca.'}
                        </p>
                    </CardHeader>
                    <CardContent>
                        {locations.cities.length === 0 ? (
                            <EmptyState
                                icon={Building2}
                                title="Belum ada kabupaten/kota"
                                description="HP pembaca di negara ini belum mengirim nama kabupaten atau kota."
                            />
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Kabupaten/kota</TableHead>
                                        <TableHead className="text-right">
                                            Pembaca
                                        </TableHead>
                                        <TableHead className="hidden text-right sm:table-cell">
                                            Terakhir diperbarui
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {locations.cities.map((city) => (
                                        <TableRow
                                            key={`${city.province}-${city.city}`}
                                        >
                                            <TableCell>
                                                <span className="block font-medium">
                                                    {city.city}
                                                </span>
                                                {city.province && (
                                                    <span className="text-xs text-muted-foreground">
                                                        {city.province}
                                                    </span>
                                                )}
                                            </TableCell>
                                            <TableCell className="text-right font-semibold tabular-nums">
                                                {numberFormatter.format(
                                                    city.readers,
                                                )}
                                            </TableCell>
                                            <TableCell className="hidden text-right text-sm text-muted-foreground sm:table-cell">
                                                {city.updated_at
                                                    ? formatDateTime(
                                                          city.updated_at,
                                                      )
                                                    : '-'}
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
