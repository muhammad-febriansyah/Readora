import { Form, Link, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { Ban, BadgeCheck, CalendarClock, Eye, Plus, ReceiptText, Save, X } from 'lucide-react';
import { lazy, Suspense, useState } from 'react';
import { create as createPlan } from '@/actions/App/Http/Controllers/Admin/MembershipPlanController';
import { show as showOrder } from '@/actions/App/Http/Controllers/Admin/OrderController';
import { revoke, store, update } from '@/actions/App/Http/Controllers/Admin/UserMembershipController';
import { RowActions } from '@/components/admin/row-actions';
import { OrderStatusBadge } from '@/components/admin/sales-badges';
import { FieldShell, SelectField, TextareaField } from '@/components/admin/setting-fields';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Skeleton } from '@/components/ui/skeleton';
import { Spinner } from '@/components/ui/spinner';
import { ADMIN_FIELD_STYLES, formatDateTime, formatRupiah } from '@/lib/admin';
import { MEMBERSHIP_STATUS_TONES } from '@/lib/badge-tones';
import { cn } from '@/lib/utils';
import type { AdminGrantablePlan, AdminUserMembership, AdminUserMembershipStatus, AdminUserOrder } from '@/types';

const MEMBERSHIP_STATUS_LABELS: Record<AdminUserMembershipStatus, string> = {
    active: 'Aktif',
    scheduled: 'Terjadwal',
    expired: 'Berakhir',
    revoked: 'Dicabut',
};

type FormErrors = Record<string, string | undefined>;

/** The calendar is only needed once an admin picks an end date, so it loads on demand. */
const DateTimeField = lazy(() => import('@/components/admin/date-time-field').then((module) => ({ default: module.DateTimeField })));

function sourceLabel(membership: AdminUserMembership): string {
    if (membership.source === 'order') {
        return membership.order_number ?? 'Order';
    }

    if (membership.source === 'seat') {
        return `Kursi dari ${membership.seat_owner ?? 'pemilik paket'}`;
    }

    return membership.granted_by ? `Manual oleh ${membership.granted_by}` : 'Manual';
}

function AccessFields({ accessType, onAccessTypeChange, options, endsAt, note, errors }: { accessType: string; onAccessTypeChange: (value: string) => void; options: { value: string; label: string }[]; endsAt?: string | null; note?: string | null; errors: FormErrors }) {
    return (
        <>
            <SelectField name="access_type" label="Masa aktif" value={accessType} onValueChange={onAccessTypeChange} options={options} placeholder="Pilih masa aktif" required error={errors.access_type} />
            {accessType === 'until' ? (
                <Suspense
                    fallback={
                        <FieldShell name="ends_at" label="Berakhir pada" error={errors.ends_at} required>
                            <input type="hidden" name="ends_at" value={endsAt ?? ''} />
                            <Skeleton className="h-11 w-full rounded-full" />
                        </FieldShell>
                    }
                >
                    <DateTimeField name="ends_at" label="Berakhir pada" value={endsAt} error={errors.ends_at} required placeholder="Pilih tanggal berakhir" defaultTime="23:59" disablePast />
                </Suspense>
            ) : (
                <InputError message={errors.ends_at} />
            )}
            <TextareaField name="note" label="Catatan" value={note} error={errors.note} maxLength={255} rows={2} placeholder="Contoh: kompensasi gangguan pembayaran" />
        </>
    );
}

function DialogActions({ processing, label }: { processing: boolean; label: string }) {
    return (
        <DialogFooter className="gap-2">
            <DialogClose asChild>
                <Button type="button" variant="secondary">
                    <X />
                    Batal
                </Button>
            </DialogClose>
            <Button type="submit" disabled={processing}>
                {processing ? <Spinner /> : <Save />}
                {label}
            </Button>
        </DialogFooter>
    );
}

function GrantMembershipDialog({ userId, plans }: { userId: number; plans: AdminGrantablePlan[] }) {
    const [isOpen, setIsOpen] = useState(false);
    const [planId, setPlanId] = useState('');
    const [accessType, setAccessType] = useState('plan');
    const selectedPlan = plans.find((plan) => String(plan.id) === planId);
    const planDuration = selectedPlan ? (selectedPlan.duration_days ? `${selectedPlan.duration_days} hari` : 'selamanya') : 'sesuai paket';

    if (plans.length === 0) {
        return (
            <Button asChild variant="secondary" className="h-10 rounded-full shadow-none">
                <Link href={createPlan()}>
                    <Plus />
                    Buat paket dulu
                </Link>
            </Button>
        );
    }

    return (
        <Dialog open={isOpen} onOpenChange={setIsOpen}>
            <DialogTrigger asChild>
                <Button type="button" className="h-10 rounded-full shadow-none">
                    <Plus />
                    Beri membership
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogTitle>Beri membership</DialogTitle>
                <DialogDescription>Akses langsung aktif tanpa pembayaran dan tanpa order.</DialogDescription>
                <Form {...store.form(userId)} options={{ preserveScroll: true }} onSuccess={() => setIsOpen(false)} className={cn('grid gap-4', ADMIN_FIELD_STYLES)}>
                    {({ processing, errors }) => (
                        <>
                            <SelectField name="membership_plan_id" label="Paket" value={planId} onValueChange={setPlanId} options={plans.map((plan) => ({ value: String(plan.id), label: plan.name }))} placeholder="Pilih paket" required error={errors.membership_plan_id} />
                            <AccessFields
                                accessType={accessType}
                                onAccessTypeChange={setAccessType}
                                options={[
                                    { value: 'plan', label: `Ikuti paket (${planDuration})` },
                                    { value: 'until', label: 'Sampai tanggal' },
                                    { value: 'lifetime', label: 'Selamanya' },
                                ]}
                                errors={errors}
                            />
                            <DialogActions processing={processing} label="Beri akses" />
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

function ExtendMembershipContent({ userId, membership, onDone }: { userId: number; membership: AdminUserMembership; onDone: () => void }) {
    const [accessType, setAccessType] = useState(membership.ends_at ? 'until' : 'lifetime');

    return (
        <>
            <DialogTitle>Ubah masa aktif</DialogTitle>
            <DialogDescription>{membership.plan}. Kursi yang dibagikan ikut berubah.</DialogDescription>
            <Form {...update.form({ user: userId, membership: membership.id })} options={{ preserveScroll: true }} onSuccess={onDone} className={cn('grid gap-4', ADMIN_FIELD_STYLES)}>
                {({ processing, errors }) => (
                    <>
                        <AccessFields
                            accessType={accessType}
                            onAccessTypeChange={setAccessType}
                            options={[
                                { value: 'until', label: 'Sampai tanggal' },
                                { value: 'lifetime', label: 'Selamanya' },
                            ]}
                            endsAt={membership.status === 'expired' ? null : membership.ends_at_input}
                            note={membership.note}
                            errors={errors}
                        />
                        <DialogActions processing={processing} label="Simpan" />
                    </>
                )}
            </Form>
        </>
    );
}

export function UserMemberships({ userId, memberships, plans, hasActiveMembership }: { userId: number; memberships: AdminUserMembership[]; plans: AdminGrantablePlan[]; hasActiveMembership: boolean }) {
    const columns: ColumnDef<AdminUserMembership>[] = [
        {
            id: 'plan',
            header: 'Paket',
            meta: { cellClassName: 'min-w-40 max-w-64 whitespace-normal' },
            cell: ({ row: { original } }) => (
                <span className="flex flex-col gap-0.5">
                    <span className="font-semibold">{original.plan}</span>
                    {original.note && <span className="line-clamp-2 text-xs text-muted-foreground">{original.note}</span>}
                </span>
            ),
        },
        {
            id: 'source',
            header: 'Sumber',
            meta: { headerClassName: 'hidden md:table-cell', cellClassName: 'hidden max-w-48 truncate text-muted-foreground md:table-cell' },
            cell: ({ row: { original } }) => sourceLabel(original),
        },
        {
            id: 'status',
            header: 'Status',
            cell: ({ row: { original } }) => (
                <Badge variant={MEMBERSHIP_STATUS_TONES[original.status]} className="rounded-full">
                    {MEMBERSHIP_STATUS_LABELS[original.status]}
                </Badge>
            ),
        },
        {
            id: 'ends_at',
            header: 'Berakhir',
            meta: { headerClassName: 'hidden sm:table-cell', cellClassName: 'hidden text-muted-foreground sm:table-cell' },
            cell: ({ row: { original } }) => (original.ends_at ? formatDateTime(original.ends_at) : 'Selamanya'),
        },
        {
            id: 'actions',
            header: () => <span className="sr-only">Aksi</span>,
            meta: { cellClassName: 'w-px' },
            cell: ({ row: { original } }) => (
                <RowActions
                    label={`Aksi membership ${original.plan}`}
                    actions={[
                        original.order_id !== null && { label: 'Lihat order', icon: Eye, href: showOrder(original.order_id) },
                        original.status !== 'revoked' && original.source !== 'seat' && {
                            label: 'Ubah masa aktif',
                            icon: CalendarClock,
                            dialog: (close) => <ExtendMembershipContent userId={userId} membership={original} onDone={close} />,
                        },
                        original.status !== 'revoked' && {
                            label: 'Cabut',
                            icon: Ban,
                            isDestructive: true,
                            confirm: {
                                title: 'Cabut membership ini?',
                                description: original.source === 'seat' ? 'Pengguna ini langsung kehilangan akses dari kursi tersebut.' : 'Akses langsung berakhir, termasuk kursi yang dibagikan. Order dan pembayaran tidak berubah.',
                                confirmLabel: 'Cabut',
                                confirmIcon: Ban,
                                onConfirm: () => router.post(revoke.url({ user: userId, membership: original.id }), {}, { preserveScroll: true }),
                            },
                        },
                    ]}
                />
            ),
        },
    ];

    return (
        <section className="flex min-w-0 flex-col gap-4 rounded-2xl bg-card p-5 sm:p-6">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 className="text-base font-semibold">Membership</h2>
                    <p className="text-sm text-muted-foreground">{hasActiveMembership ? 'Sedang punya akses premium' : 'Tidak punya akses premium'}</p>
                </div>
                {!hasActiveMembership && <GrantMembershipDialog userId={userId} plans={plans} />}
            </div>
            <DataTable columns={columns} data={memberships} getRowId={(membership) => String(membership.id)} label="Riwayat membership" empty={<EmptyState icon={BadgeCheck} title="Belum ada membership" description="Membership dari pembelian atau pemberian manual akan muncul di sini." />} />
        </section>
    );
}

const orderColumns: ColumnDef<AdminUserOrder>[] = [
    {
        id: 'order_number',
        header: 'Order',
        cell: ({ row: { original } }) => (
            <Link href={showOrder(original.id)} className="font-semibold hover:text-primary">
                {original.order_number}
            </Link>
        ),
    },
    { id: 'plan', accessorKey: 'plan', header: 'Paket', meta: { headerClassName: 'hidden lg:table-cell', cellClassName: 'hidden text-muted-foreground lg:table-cell' } },
    { id: 'total', header: 'Total', meta: { headerClassName: 'hidden sm:table-cell', cellClassName: 'hidden tabular-nums sm:table-cell' }, cell: ({ row: { original } }) => formatRupiah(original.total) },
    { id: 'status', header: 'Status', cell: ({ row: { original } }) => <OrderStatusBadge status={original.status} /> },
    { id: 'created_at', header: 'Dibuat', meta: { headerClassName: 'hidden xl:table-cell', cellClassName: 'hidden text-muted-foreground xl:table-cell' }, cell: ({ row: { original } }) => formatDateTime(original.created_at) },
    {
        id: 'actions',
        header: () => <span className="sr-only">Aksi</span>,
        meta: { cellClassName: 'w-px' },
        cell: ({ row: { original } }) => <RowActions label={`Aksi ${original.order_number}`} actions={[{ label: 'Lihat detail', icon: Eye, href: showOrder(original.id) }]} />,
    },
];

export function UserOrders({ orders }: { orders: AdminUserOrder[] }) {
    return (
        <section className="flex min-w-0 flex-col gap-4 rounded-2xl bg-card p-5 sm:p-6">
            <div>
                <h2 className="text-base font-semibold">Riwayat order</h2>
                <p className="text-sm text-muted-foreground">20 order terakhir</p>
            </div>
            <DataTable columns={orderColumns} data={orders} getRowId={(order) => String(order.id)} label="Riwayat order" empty={<EmptyState icon={ReceiptText} title="Belum ada order" description="Pembelian pengguna ini akan muncul di sini." />} />
        </section>
    );
}
