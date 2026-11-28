import { Head, Link } from '@inertiajs/react';
import { SUMMARY_REPORT_CATEGORY_TONES, SUMMARY_REPORT_STATUS_TONES } from '@/lib/badge-tones';
import type { ColumnDef } from '@tanstack/react-table';
import { Check, FilePenLine, Flag, ShieldX } from 'lucide-react';
import { index } from '@/actions/App/Http/Controllers/Admin/SummaryReportController';
import { edit as editSummary } from '@/actions/App/Http/Controllers/Admin/SummaryTranslationController';
import { ListSearch } from '@/components/admin/list-search';
import { RowActions } from '@/components/admin/row-actions';
import { SummaryReportDecisionContent } from '@/components/admin/summary-report-decision-dialog';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Select, SelectContent, SelectGroup, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useListTable } from '@/hooks/use-list-table';
import { ADMIN_FIELD_STYLES, formatDateTime } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminSummaryReportRow, AdminSummaryReportsPageProps, SummaryReportStatus } from '@/types';

const ALL = 'all';

const STATUS_LABELS: Record<SummaryReportStatus, string> = {
    open: 'Terbuka',
    resolved: 'Selesai',
    dismissed: 'Diabaikan',
};

function summaryEditHref(report: AdminSummaryReportRow) {
    return editSummary({ book: report.book.id, summary: report.summary.id, locale: report.locale.value });
}

const columns: ColumnDef<AdminSummaryReportRow>[] = [
    {
        id: 'summary',
        header: 'Ringkasan',
        meta: { cellClassName: 'max-w-72 min-w-52 whitespace-normal' },
        cell: ({ row: { original } }) => (
            <span className="flex flex-col gap-0.5">
                <Link href={summaryEditHref(original)} className="line-clamp-1 font-semibold hover:text-primary">
                    {original.book.title}
                </Link>
                <span className="text-xs text-muted-foreground">
                    {original.locale.label} · {original.summary.duration_minutes} menit
                    {original.chapter && ` · Bab ${original.chapter.position}: ${original.chapter.title}`}
                </span>
            </span>
        ),
    },
    {
        id: 'report',
        header: 'Laporan',
        meta: { cellClassName: 'max-w-96 min-w-56 whitespace-normal' },
        cell: ({ row: { original } }) => (
            <span className="flex flex-col items-start gap-1">
                <Badge variant={SUMMARY_REPORT_CATEGORY_TONES[original.category.value] ?? 'neutral'} className="rounded-full">
                    {original.category.label}
                </Badge>
                {original.message && <span className="line-clamp-3 text-sm">{original.message}</span>}
                {original.admin_note && (
                    <span className="line-clamp-2 text-xs text-muted-foreground">
                        Catatan {original.resolver ?? 'admin'}: {original.admin_note}
                    </span>
                )}
            </span>
        ),
    },
    {
        id: 'reporter',
        header: 'Pelapor',
        meta: { headerClassName: 'hidden lg:table-cell', cellClassName: 'hidden max-w-44 truncate text-muted-foreground lg:table-cell' },
        cell: ({ row: { original } }) => original.reporter?.name ?? 'Akun dihapus',
    },
    {
        id: 'status',
        header: 'Status',
        cell: ({ row: { original } }) => (
            <Badge variant={SUMMARY_REPORT_STATUS_TONES[original.status]} className="rounded-full">
                {STATUS_LABELS[original.status]}
            </Badge>
        ),
    },
    {
        id: 'created_at',
        accessorKey: 'created_at',
        header: 'Dikirim',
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
                label={`Aksi laporan ${original.book.title}`}
                actions={[
                    { label: 'Buka ringkasan', icon: FilePenLine, href: summaryEditHref(original) },
                    original.status === 'open' && { label: 'Tandai selesai', icon: Check, dialog: (close) => <SummaryReportDecisionContent report={original} decision="resolve" onDone={close} /> },
                    original.status === 'open' && { label: 'Abaikan', icon: ShieldX, isDestructive: true, dialog: (close) => <SummaryReportDecisionContent report={original} decision="dismiss" onDone={close} /> },
                ]}
            />
        ),
    },
];

export default function SummaryReportsIndex({ reports, filters, pageSizes, categories }: AdminSummaryReportsPageProps) {
    const table = useListTable(index.url(), filters, { only: ['reports', 'filters'] });

    return (
        <>
            <Head title="Laporan Ringkasan" />

            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader title="Laporan Ringkasan" description="Kesalahan ringkasan yang dilaporkan pembaca" breadcrumbs={[{ title: 'Laporan Ringkasan', href: index() }]} />
                <section className={cn('flex min-w-0 flex-col gap-4 rounded-2xl bg-card p-4 sm:p-5', ADMIN_FIELD_STYLES)}>
                    <div className="grid gap-3 md:grid-cols-[minmax(0,1fr)_190px_190px]">
                        <ListSearch value={table.search} onChange={table.handleSearch} label="Cari judul buku atau isi laporan" />
                        <Select value={filters.status ?? ALL} onValueChange={(value) => table.visit({ ...filters, status: value === ALL ? null : (value as SummaryReportStatus) })}>
                            <SelectTrigger className="w-full" aria-label="Filter status">
                                <SelectValue placeholder="Semua status" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    <SelectItem value={ALL}>Semua status</SelectItem>
                                    {Object.entries(STATUS_LABELS).map(([value, label]) => (
                                        <SelectItem key={value} value={value}>
                                            {label}
                                        </SelectItem>
                                    ))}
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                        <Select value={filters.category ?? ALL} onValueChange={(value) => table.visit({ ...filters, category: value === ALL ? null : value })}>
                            <SelectTrigger className="w-full" aria-label="Filter kategori">
                                <SelectValue placeholder="Semua kategori" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    <SelectItem value={ALL}>Semua kategori</SelectItem>
                                    {categories.map((category) => (
                                        <SelectItem key={category.value} value={category.value}>
                                            {category.label}
                                        </SelectItem>
                                    ))}
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                    </div>
                    <DataTable
                        columns={columns}
                        data={reports.data}
                        getRowId={(report) => String(report.id)}
                        label="Daftar laporan ringkasan"
                        isLoading={table.isLoading}
                        sorting={table.sorting}
                        onSortingChange={table.handleSortingChange}
                        pagination={table.pagination(reports, pageSizes)}
                        empty={<EmptyState icon={Flag} title="Tidak ada laporan" description="Laporan kesalahan ringkasan dari pembaca akan muncul di sini." />}
                    />
                </section>
            </div>
        </>
    );
}
