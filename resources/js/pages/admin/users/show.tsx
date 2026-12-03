import { Head, Link, router } from '@inertiajs/react';
import { Ban, Pencil, RotateCcw, Trash2, TriangleAlert } from 'lucide-react';
import type { ReactNode } from 'react';
import { activate, deactivate, destroy, edit, index, show } from '@/actions/App/Http/Controllers/Admin/UserController';
import { ConfirmDialog } from '@/components/admin/confirm-dialog';
import { UserMemberships, UserOrders } from '@/components/admin/user-history';
import { UserTokens } from '@/components/admin/user-tokens';
import { PageHeader } from '@/components/page-header';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Separator } from '@/components/ui/separator';
import { useInitials } from '@/hooks/use-initials';
import { ACCOUNT_STATUS_TONES, ROLE_TONES } from '@/lib/badge-tones';
import type { AdminUserDetailProps } from '@/types';

const dateFormatter = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' });

function formatDate(value: string | null): string {
    return value ? dateFormatter.format(new Date(value)) : '-';
}

function DetailRow({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="flex flex-wrap items-center justify-between gap-2 py-3">
            <span className="text-sm text-muted-foreground">{label}</span>
            <span className="max-w-md min-w-0 text-right text-sm font-medium wrap-break-word whitespace-pre-line">{children}</span>
        </div>
    );
}

export default function ShowUser({ managedUser: user, memberships, orders, aiTokens, plans, canChangeStatus, statusBlockedReason, canDelete, deleteBlockedReason }: AdminUserDetailProps) {
    const getInitials = useInitials();

    return (
        <>
            <Head title={user.name} />

            <div className="flex max-w-5xl min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title={user.name}
                    description={user.email}
                    breadcrumbs={[
                        { title: 'Pengguna', href: index() },
                        { title: user.name, href: show(user.id) },
                    ]}
                    actions={
                        <>
                            <Button asChild variant="secondary" className="h-11 rounded-full px-5 shadow-none">
                                <Link href={edit(user.id)}>
                                    <Pencil />
                                    Edit
                                </Link>
                            </Button>
                            {user.is_active ? (
                                canChangeStatus && (
                                    <ConfirmDialog
                                        trigger={
                                            <Button type="button" variant="secondary" className="h-11 rounded-full px-5 shadow-none">
                                                <Ban />
                                                Nonaktifkan
                                            </Button>
                                        }
                                        title="Nonaktifkan akun ini?"
                                        description={`${user.name} akan langsung keluar dan tidak bisa masuk sampai diaktifkan lagi.`}
                                        confirmLabel="Nonaktifkan"
                                        confirmIcon={Ban}
                                        onConfirm={() => router.post(deactivate.url(user.id), {}, { preserveScroll: true })}
                                    />
                                )
                            ) : (
                                <Button type="button" className="h-11 rounded-full px-5 shadow-none" onClick={() => router.post(activate.url(user.id), {}, { preserveScroll: true })}>
                                    <RotateCcw />
                                    Aktifkan kembali
                                </Button>
                            )}
                            {canDelete && (
                                <ConfirmDialog
                                    trigger={
                                        <Button type="button" variant="destructive" className="h-11 rounded-full px-5 shadow-none">
                                            <Trash2 />
                                            Hapus
                                        </Button>
                                    }
                                    title="Hapus pengguna ini?"
                                    description={`Akun ${user.name}, membership, dan aktivitas bacanya terhapus permanen. Catatan order dan komisi tetap disimpan.`}
                                    confirmLabel="Hapus pengguna"
                                    onConfirm={() => router.delete(destroy.url(user.id))}
                                />
                            )}
                        </>
                    }
                />

                {!user.is_active && (
                    <Alert variant="destructive" className="rounded-2xl border-0 bg-destructive/5">
                        <TriangleAlert />
                        <AlertTitle>Akun nonaktif</AlertTitle>
                        <AlertDescription>Dinonaktifkan pada {formatDate(user.deactivated_at)}.</AlertDescription>
                    </Alert>
                )}

                {user.is_active && statusBlockedReason && <p className="text-sm text-muted-foreground">{statusBlockedReason}</p>}
                {!canDelete && deleteBlockedReason && deleteBlockedReason !== statusBlockedReason && <p className="text-sm text-muted-foreground">{deleteBlockedReason}</p>}

                <Card className="gap-4 p-5 sm:p-6">
                    <CardHeader className="flex-row items-center gap-3 px-0">
                        <Avatar className="size-12">
                            <AvatarImage src={user.avatar_url ?? undefined} alt={user.name} className="object-cover" />
                            <AvatarFallback className="bg-accent font-semibold text-accent-foreground">{getInitials(user.name)}</AvatarFallback>
                        </Avatar>
                        <CardTitle className="text-base">Detail akun</CardTitle>
                    </CardHeader>
                    <CardContent className="px-0">
                        <DetailRow label="Telepon">{user.phone ?? '-'}</DetailRow>
                        <Separator />
                        <DetailRow label="Alamat">{user.address ?? '-'}</DetailRow>
                        <Separator />
                        <DetailRow label="Lokasi">
                            {user.location ? [user.location.city, user.location.province, user.location.country].filter(Boolean).join(', ') : '-'}
                        </DetailRow>
                        <Separator />
                        <DetailRow label="Role">
                            <Badge variant={ROLE_TONES[user.role]} className="rounded-full">
                                {user.role === 'admin' ? 'Admin' : 'Pengguna'}
                            </Badge>
                        </DetailRow>
                        <Separator />
                        <DetailRow label="Status">
                            <Badge variant={ACCOUNT_STATUS_TONES[user.is_active ? 'active' : 'inactive']} className="rounded-full">
                                {user.is_active ? 'Aktif' : 'Nonaktif'}
                            </Badge>
                        </DetailRow>
                        <Separator />
                        <DetailRow label="Email terverifikasi">{user.is_verified ? 'Ya' : 'Belum'}</DetailRow>
                        <Separator />
                        <DetailRow label="Autentikasi dua faktor">{user.two_factor_enabled ? 'Aktif' : 'Tidak aktif'}</DetailRow>
                        <Separator />
                        <DetailRow label="Passkey">{user.passkeys_count}</DetailRow>
                        <Separator />
                        <DetailRow label="Bergabung">{formatDate(user.created_at)}</DetailRow>
                        <Separator />
                        <DetailRow label="Terakhir diubah">{formatDate(user.updated_at)}</DetailRow>
                    </CardContent>
                </Card>

                <UserMemberships userId={user.id} memberships={memberships} plans={plans} hasActiveMembership={user.has_active_membership} />
                <UserTokens tokens={aiTokens} />
                <UserOrders orders={orders} />
            </div>
        </>
    );
}
