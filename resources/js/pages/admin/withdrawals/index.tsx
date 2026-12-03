import { Form, Head } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { Ban, Banknote, Check, X } from 'lucide-react';
import { resolveWithdrawal, withdrawals as withdrawalsRoute } from '@/actions/App/Http/Controllers/Admin/AffiliateController';
import { ListSearch } from '@/components/admin/list-search';
import { RowActions } from '@/components/admin/row-actions';
import { TextareaField } from '@/components/admin/setting-fields';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { DialogClose, DialogDescription, DialogFooter, DialogTitle } from '@/components/ui/dialog';
import { Select, SelectContent, SelectGroup, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { useListTable } from '@/hooks/use-list-table';
import { ADMIN_FIELD_STYLES, formatDateTime, formatRupiah } from '@/lib/admin';
import { WITHDRAWAL_STATUS_TONES } from '@/lib/badge-tones';
import { cn } from '@/lib/utils';
import type { AdminWithdrawalRow, AdminWithdrawalsPageProps, WithdrawalStatus } from '@/types';

const ALL = 'all';
const STATUS_LABELS: Record<WithdrawalStatus, string> = { pending: 'Menunggu', paid: 'Dibayar', rejected: 'Ditolak' };

function WithdrawalDialogContent({ withdrawal, decision, onDone }: { withdrawal: AdminWithdrawalRow; decision: 'paid' | 'rejected'; onDone: () => void }) {
    const isPaid = decision === 'paid';

    return (
        <>
            <DialogTitle>{isPaid ? 'Tandai sudah dibayar?' : 'Tolak penarikan?'}</DialogTitle>
            <DialogDescription>
                {isPaid
                    ? `Transfer ${formatRupiah(withdrawal.amount)} ke ${withdrawal.bank_name} ${withdrawal.account_number} a.n. ${withdrawal.account_holder} secara manual dulu.`
                    : 'Saldo akan kembali ke akun afiliasi.'}
            </DialogDescription>
            <Form {...resolveWithdrawal.form(withdrawal.id)} options={{ preserveScroll: true }} onSuccess={onDone} className={cn('grid gap-4', ADMIN_FIELD_STYLES)}>
                {({ processing, errors }) => (
                    <>
                        <input type="hidden" name="status" value={decision} />
                        <TextareaField name="admin_note" label="Catatan" error={errors.admin_note ?? errors.status} required={!isPaid} maxLength={500} rows={3} placeholder={isPaid ? 'Contoh: nomor referensi transfer' : 'Alasan penolakan'} />
                        <DialogFooter className="gap-2">
                            <DialogClose asChild>
                                <Button type="button" variant="secondary">
                                    <X />
                                    Batal
                                </Button>
                            </DialogClose>
                            <Button type="submit" variant={isPaid ? 'default' : 'destructive'} disabled={processing}>
                                {processing ? <Spinner /> : isPaid ? <Check /> : <Ban />}
                                {isPaid ? 'Sudah ditransfer' : 'Tolak'}
                            </Button>
                        </DialogFooter>
                    </>
                )}
            </Form>
        </>
    );
}

const columns: ColumnDef<AdminWithdrawalRow>[] = [
    {
        id: 'affiliate',
        header: 'Afiliasi',
        meta: { cellClassName: 'max-w-52' },
        cell: ({ row: { original } }) => (
            <span className="block min-w-0">
                <span className="block truncate font-semibold">{original.affiliate.name}</span>
                <span className="block truncate text-xs text-muted-foreground">{original.affiliate.code}</span>
            </span>
        ),
    },
    { id: 'amount', accessorKey: 'amount', header: 'Jumlah', enableSorting: true, meta: { cellClassName: 'tabular-nums' }, cell: ({ row: { original } }) => formatRupiah(original.amount) },
    {
        id: 'bank',
        header: 'Rekening',
        meta: { headerClassName: 'hidden md:table-cell', cellClassName: 'hidden md:table-cell' },
        cell: ({ row: { original } }) => (
            <span className="flex flex-col">
                <span>
                    {original.bank_name} {original.account_number}
                </span>
                <span className="text-xs text-muted-foreground">{original.account_holder}</span>
            </span>
        ),
    },
    {
        id: 'status',
        header: 'Status',
        cell: ({ row: { original } }) => (
            <Badge variant={WITHDRAWAL_STATUS_TONES[original.status]} className="rounded-full">
                {STATUS_LABELS[original.status]}
            </Badge>
        ),
    },
    { id: 'created_at', accessorKey: 'created_at', header: 'Diajukan', enableSorting: true, meta: { headerClassName: 'hidden lg:table-cell', cellClassName: 'hidden text-muted-foreground lg:table-cell' }, cell: ({ row: { original } }) => formatDateTime(original.created_at) },
    {
        id: 'actions',
        header: () => <span className="sr-only">Aksi</span>,
        meta: { cellClassName: 'w-px' },
        cell: ({ row: { original } }) =>
            original.status === 'pending' ? (
                <RowActions
                    label={`Aksi penarikan ${original.affiliate.code}`}
                    actions={[
                        { label: 'Tandai dibayar', icon: Check, dialog: (close) => <WithdrawalDialogContent withdrawal={original} decision="paid" onDone={close} /> },
                        { label: 'Tolak', icon: Ban, isDestructive: true, dialog: (close) => <WithdrawalDialogContent withdrawal={original} decision="rejected" onDone={close} /> },
                    ]}
                />
            ) : null,
    },
];

export default function WithdrawalsIndex({ withdrawals, filters, pageSizes }: AdminWithdrawalsPageProps) {
    const table = useListTable(withdrawalsRoute.url(), filters, { only: ['withdrawals', 'filters'] });

    return (
        <>
            <Head title="Penarikan" />
            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader title="Penarikan Komisi" description="Transfer manual dulu, lalu tandai sudah dibayar" breadcrumbs={[{ title: 'Penarikan', href: withdrawalsRoute() }]} />
                <section className={cn('flex min-w-0 flex-col gap-4 rounded-2xl bg-card p-4 sm:p-5', ADMIN_FIELD_STYLES)}>
                    <div className="grid gap-3 md:grid-cols-[minmax(0,1fr)_190px]">
                        <ListSearch value={table.search} onChange={table.handleSearch} label="Cari kode atau email" />
                        <Select value={filters.status ?? ALL} onValueChange={(value) => table.visit({ ...filters, status: value === ALL ? null : (value as WithdrawalStatus) })}>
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
                    </div>
                    <DataTable
                        columns={columns}
                        data={withdrawals.data}
                        getRowId={(withdrawal) => String(withdrawal.id)}
                        label="Daftar penarikan"
                        isLoading={table.isLoading}
                        sorting={table.sorting}
                        onSortingChange={table.handleSortingChange}
                        pagination={table.pagination(withdrawals, pageSizes)}
                        empty={<EmptyState icon={Banknote} title="Belum ada penarikan" description="Pengajuan komisi akan muncul di sini." />}
                    />
                </section>
            </div>
        </>
    );
}
