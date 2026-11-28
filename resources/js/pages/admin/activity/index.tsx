import { Head } from '@inertiajs/react';
import { HTTP_METHOD_TONES } from '@/lib/badge-tones';
import type { ColumnDef } from '@tanstack/react-table';
import { History } from 'lucide-react';
import { index } from '@/actions/App/Http/Controllers/Admin/AdminActivityController';
import { DatePicker } from '@/components/admin/date-picker';
import { ListSearch } from '@/components/admin/list-search';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useListTable } from '@/hooks/use-list-table';
import { ADMIN_FIELD_STYLES, formatDateTime } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminActivityPageProps, AdminActivityRow } from '@/types';

const ALL = 'all';

const columns: ColumnDef<AdminActivityRow>[] = [
    {
        id: 'created_at',
        accessorKey: 'created_at',
        header: 'Waktu',
        enableSorting: true,
        meta: { cellClassName: 'whitespace-nowrap text-muted-foreground' },
        cell: ({ row: { original } }) => formatDateTime(original.created_at),
    },
    {
        id: 'admin',
        header: 'Admin',
        meta: { cellClassName: 'max-w-44' },
        cell: ({ row: { original } }) =>
            original.admin ? (
                <span className="flex min-w-0 flex-col">
                    <span className="truncate font-medium">
                        {original.admin.name}
                    </span>
                    <span className="truncate text-xs text-muted-foreground">
                        {original.admin.email}
                    </span>
                </span>
            ) : (
                <span className="text-muted-foreground">Akun dihapus</span>
            ),
    },
    {
        id: 'action',
        header: 'Tindakan',
        meta: { cellClassName: 'min-w-56 whitespace-normal' },
        cell: ({ row: { original } }) => (
            <span className="flex flex-col items-start gap-1">
                <span className="font-medium">{original.label}</span>
                <span className="flex flex-wrap items-center gap-1.5 text-xs text-muted-foreground">
                    <Badge
                        variant={
                            HTTP_METHOD_TONES[original.method] ?? 'neutral'
                        }
                        className="rounded-full px-2 py-0 text-[10px]"
                    >
                        {original.method}
                    </Badge>
                    <span className="break-all">{original.path}</span>
                </span>
            </span>
        ),
    },
    {
        id: 'ip_address',
        header: 'IP',
        meta: {
            headerClassName: 'hidden lg:table-cell',
            cellClassName:
                'hidden text-muted-foreground tabular-nums lg:table-cell',
        },
        cell: ({ row: { original } }) => original.ip_address ?? '-',
    },
];

export default function ActivityIndex({
    activities,
    filters,
    pageSizes,
    actions,
    admins,
}: AdminActivityPageProps) {
    const table = useListTable(index.url(), filters, { only: ['activities', 'filters'] });

    return (
        <>
            <Head title="Audit Log" />
            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title="Audit Log"
                    description="Riwayat perubahan yang dilakukan admin. Isi form tidak disimpan."
                    breadcrumbs={[{ title: 'Audit Log', href: index() }]}
                />
                <section
                    className={cn(
                        'flex min-w-0 flex-col gap-4 rounded-2xl bg-card p-4 sm:p-5',
                        ADMIN_FIELD_STYLES,
                    )}
                >
                    <div className="grid gap-3 md:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_180px_220px_150px_150px]">
                        <ListSearch
                            value={table.search}
                            onChange={table.handleSearch}
                            label="Cari alamat halaman"
                        />
                        <Select
                            value={filters.admin ?? ALL}
                            onValueChange={(value) =>
                                table.visit({
                                    ...filters,
                                    admin: value === ALL ? null : value,
                                })
                            }
                        >
                            <SelectTrigger
                                className="w-full"
                                aria-label="Filter admin"
                            >
                                <SelectValue placeholder="Semua admin" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    <SelectItem value={ALL}>
                                        Semua admin
                                    </SelectItem>
                                    {admins.map((admin) => (
                                        <SelectItem
                                            key={admin.value}
                                            value={admin.value}
                                        >
                                            {admin.label}
                                        </SelectItem>
                                    ))}
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                        <Select
                            value={filters.action ?? ALL}
                            onValueChange={(value) =>
                                table.visit({
                                    ...filters,
                                    action: value === ALL ? null : value,
                                })
                            }
                        >
                            <SelectTrigger
                                className="w-full"
                                aria-label="Filter tindakan"
                            >
                                <SelectValue placeholder="Semua tindakan" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    <SelectItem value={ALL}>
                                        Semua tindakan
                                    </SelectItem>
                                    {actions.map((action) => (
                                        <SelectItem
                                            key={action.value}
                                            value={action.value}
                                        >
                                            {action.label}
                                        </SelectItem>
                                    ))}
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                        <DatePicker
                            aria-label="Dari tanggal"
                            placeholder="Dari tanggal"
                            value={filters.from}
                            max={filters.until}
                            onValueChange={(from) =>
                                table.visit({ ...filters, from })
                            }
                        />
                        <DatePicker
                            aria-label="Sampai tanggal"
                            placeholder="Sampai tanggal"
                            value={filters.until}
                            min={filters.from}
                            onValueChange={(until) =>
                                table.visit({ ...filters, until })
                            }
                        />
                    </div>
                    <DataTable
                        columns={columns}
                        data={activities.data}
                        getRowId={(activity) => String(activity.id)}
                        label="Riwayat aktivitas admin"
                        isLoading={table.isLoading}
                        sorting={table.sorting}
                        onSortingChange={table.handleSortingChange}
                        pagination={table.pagination(activities, pageSizes)}
                        empty={
                            <EmptyState
                                icon={History}
                                title="Belum ada aktivitas"
                                description="Perubahan oleh admin akan tercatat di sini."
                            />
                        }
                    />
                </section>
            </div>
        </>
    );
}
