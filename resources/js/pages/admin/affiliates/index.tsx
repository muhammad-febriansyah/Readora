import { Form, Head, Link } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { Eye, Handshake, Pencil, Percent, Save, X } from 'lucide-react';
import { useState } from 'react';
import { index, update, updateCommission } from '@/actions/App/Http/Controllers/Admin/AffiliateController';
import { show as showUser } from '@/actions/App/Http/Controllers/Admin/UserController';
import { ListSearch } from '@/components/admin/list-search';
import { RowActions } from '@/components/admin/row-actions';
import { SelectField, TextField } from '@/components/admin/setting-fields';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Select, SelectContent, SelectGroup, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { useListTable } from '@/hooks/use-list-table';
import { ADMIN_FIELD_STYLES, formatRupiah } from '@/lib/admin';
import { AFFILIATE_STATUS_TONES } from '@/lib/badge-tones';
import { cn } from '@/lib/utils';
import type { AdminAffiliateRow, AdminAffiliatesPageProps, AffiliateStatus } from '@/types';

const ALL = 'all';
const STATUS_LABELS: Record<AffiliateStatus, string> = { pending: 'Menunggu', active: 'Aktif', suspended: 'Ditangguhkan' };
const STATUS_OPTIONS = Object.entries(STATUS_LABELS).map(([value, label]) => ({ value, label }));

function AffiliateDialogContent({ affiliate, onDone }: { affiliate: AdminAffiliateRow; onDone: () => void }) {
    const [status, setStatus] = useState<string>(affiliate.status);

    return (
        <>
            <DialogTitle>Atur afiliasi {affiliate.code}</DialogTitle>
            <DialogDescription>{affiliate.user?.name}. Komisi baru berlaku untuk order berikutnya.</DialogDescription>
            <Form {...update.form(affiliate.id)} options={{ preserveScroll: true }} onSuccess={onDone} className={cn('grid gap-4', ADMIN_FIELD_STYLES)}>
                {({ processing, errors }) => (
                    <>
                        <SelectField name="status" label="Status" value={status} onValueChange={setStatus} options={STATUS_OPTIONS} placeholder="Pilih status" required error={errors.status} />
                        <TextField name="commission_percent" type="number" min={1} max={50} label="Komisi (%)" value={affiliate.commission_percent} error={errors.commission_percent} required placeholder="10" />
                        <DialogFooter className="gap-2">
                            <DialogClose asChild>
                                <Button type="button" variant="secondary">
                                    <X />
                                    Batal
                                </Button>
                            </DialogClose>
                            <Button type="submit" disabled={processing}>
                                {processing ? <Spinner /> : <Save />}
                                Simpan
                            </Button>
                        </DialogFooter>
                    </>
                )}
            </Form>
        </>
    );
}

function CommissionForAllDialog({ defaultCommission, affiliateCount }: { defaultCommission: number; affiliateCount: number }) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button>
                    <Percent />
                    Atur komisi semua
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Atur komisi semua afiliasi</DialogTitle>
                    <DialogDescription>
                        Berlaku untuk {affiliateCount} afiliasi yang ada dan afiliasi yang bergabung nanti. Komisi dari order yang sudah lunas tidak berubah.
                    </DialogDescription>
                </DialogHeader>
                <Form {...updateCommission.form()} options={{ preserveScroll: true }} onSuccess={() => setOpen(false)} className={cn('grid gap-4', ADMIN_FIELD_STYLES)}>
                    {({ processing, errors }) => (
                        <>
                            <TextField name="commission_percent" type="number" min={1} max={50} label="Komisi (%)" value={defaultCommission} error={errors.commission_percent} required placeholder="10" />
                            <DialogFooter className="gap-2">
                                <DialogClose asChild>
                                    <Button type="button" variant="secondary">
                                        <X />
                                        Batal
                                    </Button>
                                </DialogClose>
                                <Button type="submit" disabled={processing}>
                                    {processing ? <Spinner /> : <Save />}
                                    Terapkan ke semua
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

const columns: ColumnDef<AdminAffiliateRow>[] = [
    { id: 'code', accessorKey: 'code', header: 'Kode', enableSorting: true, meta: { cellClassName: 'font-semibold' } },
    {
        id: 'user',
        header: 'Pengguna',
        meta: { headerClassName: 'hidden md:table-cell', cellClassName: 'hidden max-w-56 md:table-cell' },
        cell: ({ row: { original } }) =>
            original.user ? (
                <Link href={showUser(original.user.id)} className="block min-w-0 hover:text-primary">
                    <span className="block truncate font-medium">{original.user.name}</span>
                    <span className="block truncate text-xs text-muted-foreground">{original.user.email}</span>
                </Link>
            ) : (
                <span className="text-muted-foreground">Akun dihapus</span>
            ),
    },
    { id: 'commission_percent', header: 'Komisi', meta: { headerClassName: 'hidden sm:table-cell', cellClassName: 'hidden text-muted-foreground tabular-nums sm:table-cell' }, cell: ({ row: { original } }) => `${original.commission_percent}%` },
    { id: 'conversions_count', header: 'Konversi', meta: { headerClassName: 'hidden lg:table-cell', cellClassName: 'hidden text-muted-foreground tabular-nums lg:table-cell' }, cell: ({ row: { original } }) => original.conversions_count },
    { id: 'earned_total', accessorKey: 'earned_total', header: 'Komisi total', enableSorting: true, meta: { cellClassName: 'tabular-nums' }, cell: ({ row: { original } }) => formatRupiah(original.earned_total) },
    {
        id: 'status',
        header: 'Status',
        cell: ({ row: { original } }) => (
            <Badge variant={AFFILIATE_STATUS_TONES[original.status]} className="rounded-full">
                {STATUS_LABELS[original.status]}
            </Badge>
        ),
    },
    {
        id: 'actions',
        header: () => <span className="sr-only">Aksi</span>,
        meta: { cellClassName: 'w-px' },
        cell: ({ row: { original } }) => (
            <RowActions
                label={`Aksi afiliasi ${original.code}`}
                actions={[
                    original.user !== null && { label: 'Lihat pengguna', icon: Eye, href: showUser(original.user.id) },
                    original.user !== null && { label: 'Atur afiliasi', icon: Pencil, dialog: (close) => <AffiliateDialogContent affiliate={original} onDone={close} /> },
                ]}
            />
        ),
    },
];

export default function AffiliatesIndex({ affiliates, filters, pageSizes, defaultCommission, affiliateCount }: AdminAffiliatesPageProps) {
    const table = useListTable(index.url(), filters, { only: ['affiliates', 'filters'] });

    return (
        <>
            <Head title="Afiliasi" />
            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title="Afiliasi"
                    description={`Setujui mitra dan atur komisi. Afiliasi baru mendapat ${defaultCommission}%.`}
                    breadcrumbs={[{ title: 'Afiliasi', href: index() }]}
                    actions={<CommissionForAllDialog defaultCommission={defaultCommission} affiliateCount={affiliateCount} />}
                />
                <section className={cn('flex min-w-0 flex-col gap-4 rounded-2xl bg-card p-4 sm:p-5', ADMIN_FIELD_STYLES)}>
                    <div className="grid gap-3 md:grid-cols-[minmax(0,1fr)_190px]">
                        <ListSearch value={table.search} onChange={table.handleSearch} label="Cari kode, nama, atau email" />
                        <Select value={filters.status ?? ALL} onValueChange={(value) => table.visit({ ...filters, status: value === ALL ? null : (value as AffiliateStatus) })}>
                            <SelectTrigger className="w-full" aria-label="Filter status">
                                <SelectValue placeholder="Semua status" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    <SelectItem value={ALL}>Semua status</SelectItem>
                                    {STATUS_OPTIONS.map((option) => (
                                        <SelectItem key={option.value} value={option.value}>
                                            {option.label}
                                        </SelectItem>
                                    ))}
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                    </div>
                    <DataTable
                        columns={columns}
                        data={affiliates.data}
                        getRowId={(affiliate) => String(affiliate.id)}
                        label="Daftar afiliasi"
                        isLoading={table.isLoading}
                        sorting={table.sorting}
                        onSortingChange={table.handleSortingChange}
                        pagination={table.pagination(affiliates, pageSizes)}
                        empty={<EmptyState icon={Handshake} title="Belum ada afiliasi" description="Pengajuan dari aplikasi akan muncul di sini." />}
                    />
                </section>
            </div>
        </>
    );
}
