import { Head, Link, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { CircleCheck, MessageCircleQuestion } from 'lucide-react';
import { destroy, index } from '@/actions/App/Http/Controllers/Admin/AiMessageReportController';
import { edit as editBook } from '@/actions/App/Http/Controllers/Admin/BookController';
import { show as showUser } from '@/actions/App/Http/Controllers/Admin/UserController';
import { ListSearch } from '@/components/admin/list-search';
import { RowActions } from '@/components/admin/row-actions';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Select, SelectContent, SelectGroup, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useListTable } from '@/hooks/use-list-table';
import { ADMIN_FIELD_STYLES, formatDateTime } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminAiReportReason, AdminAiReportRow, AdminAiReportsPageProps } from '@/types';

const ALL = 'all';

const REASON_LABELS: Record<AdminAiReportReason, string> = {
    wrong: 'Isi salah',
    inappropriate: 'Tidak pantas',
    unhelpful: 'Tidak membantu',
    other: 'Lainnya',
};

const columns: ColumnDef<AdminAiReportRow>[] = [
    {
        id: 'answer',
        header: 'Jawaban Libbi',
        meta: { cellClassName: 'max-w-[32rem] min-w-64 whitespace-normal' },
        cell: ({ row: { original } }) => (
            <span className="flex flex-col gap-1">
                {original.question && <span className="line-clamp-2 text-xs text-muted-foreground">Pertanyaan: {original.question}</span>}
                <span className="line-clamp-4">{original.answer}</span>
                {original.book ? (
                    <Link href={editBook(original.book.id)} className="line-clamp-1 text-xs text-muted-foreground hover:text-primary">
                        {original.book.title}
                    </Link>
                ) : (
                    <span className="text-xs text-muted-foreground">Obrolan bebas</span>
                )}
                {original.note && <span className="mt-1 rounded-xl bg-destructive/5 px-2.5 py-2 text-xs">{original.note}</span>}
            </span>
        ),
    },
    {
        id: 'reason',
        header: 'Alasan',
        cell: ({ row: { original } }) => (
            <Badge variant="warning" className="rounded-full">
                {REASON_LABELS[original.reason]}
            </Badge>
        ),
    },
    {
        id: 'reporter',
        header: 'Pelapor',
        meta: { headerClassName: 'hidden md:table-cell', cellClassName: 'hidden max-w-44 truncate md:table-cell' },
        cell: ({ row: { original } }) => (
            <Link href={showUser(original.reporter.id)} className="hover:text-primary">
                {original.reporter.name}
            </Link>
        ),
    },
    {
        id: 'created_at',
        accessorKey: 'created_at',
        header: 'Dilaporkan',
        enableSorting: true,
        meta: { headerClassName: 'hidden lg:table-cell', cellClassName: 'hidden text-muted-foreground lg:table-cell' },
        cell: ({ row: { original } }) => formatDateTime(original.created_at),
    },
    {
        id: 'actions',
        header: () => <span className="sr-only">Aksi</span>,
        meta: { cellClassName: 'w-px' },
        cell: ({ row: { original } }) => (
            <RowActions
                label={`Aksi laporan ${original.reporter.name}`}
                actions={[
                    {
                        label: 'Tutup laporan',
                        icon: CircleCheck,
                        confirm: {
                            title: 'Tutup laporan ini?',
                            description: 'Laporan hilang dari daftar. Jawaban Libbi di ruang pengguna tidak berubah.',
                            confirmLabel: 'Tutup laporan',
                            onConfirm: () => router.delete(destroy.url(original.id), { preserveScroll: true }),
                        },
                    },
                ]}
            />
        ),
    },
];

export default function AiReportsIndex({ reports, filters, pageSizes }: AdminAiReportsPageProps) {
    const table = useListTable(index.url(), filters, { only: ['reports', 'filters'] });

    return (
        <>
            <Head title="Laporan Libbi" />
            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader title="Laporan Libbi" description="Jawaban Libbi yang dilaporkan pengguna" breadcrumbs={[{ title: 'Laporan Libbi', href: index() }]} />
                <section className={cn('flex min-w-0 flex-col gap-4 rounded-2xl bg-card p-4 sm:p-5', ADMIN_FIELD_STYLES)}>
                    <div className="grid gap-3 md:grid-cols-[minmax(0,1fr)_190px]">
                        <ListSearch value={table.search} onChange={table.handleSearch} label="Cari isi jawaban" />
                        <Select value={filters.reason ?? ALL} onValueChange={(value) => table.visit({ ...filters, reason: value === ALL ? null : (value as AdminAiReportReason) })}>
                            <SelectTrigger className="w-full" aria-label="Filter alasan">
                                <SelectValue placeholder="Semua alasan" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    <SelectItem value={ALL}>Semua alasan</SelectItem>
                                    {Object.entries(REASON_LABELS).map(([value, label]) => (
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
                        data={reports.data}
                        getRowId={(report) => String(report.id)}
                        label="Daftar laporan Libbi"
                        isLoading={table.isLoading}
                        sorting={table.sorting}
                        onSortingChange={table.handleSortingChange}
                        pagination={table.pagination(reports, pageSizes)}
                        empty={<EmptyState icon={MessageCircleQuestion} title="Tidak ada laporan" description="Jawaban yang dilaporkan pengguna akan muncul di sini." />}
                    />
                </section>
            </div>
        </>
    );
}
