import { Head, Link, router, usePage } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { Eye, Pencil, Plus, Search, Trash2, Users } from 'lucide-react';
import { create, destroy, edit, index, show } from '@/actions/App/Http/Controllers/Admin/UserController';
import { RowActions } from '@/components/admin/row-actions';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectGroup, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useInitials } from '@/hooks/use-initials';
import { useListTable } from '@/hooks/use-list-table';
import { ADMIN_FIELD_STYLES } from '@/lib/admin';
import { ACCOUNT_STATUS_TONES, MEMBER_TONES, ROLE_TONES } from '@/lib/badge-tones';
import { cn } from '@/lib/utils';
import type { AdminUserRow, AdminUsersPageProps } from '@/types';

const ALL = 'all';
const dateFormatter = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });

function UserIdentity({ user }: { user: AdminUserRow }) {
    const getInitials = useInitials();

    return (
        <Link href={show(user.id)} className="flex min-w-0 items-center gap-3">
            <Avatar className="size-10 shrink-0">
                <AvatarImage src={user.avatar_url ?? undefined} alt={user.name} className="object-cover" />
                <AvatarFallback className="bg-accent text-sm font-semibold text-accent-foreground">{getInitials(user.name)}</AvatarFallback>
            </Avatar>
            <span className="min-w-0">
                <span className="block truncate font-semibold hover:text-primary">{user.name}</span>
                <span className="block truncate text-xs text-muted-foreground md:hidden">{user.email}</span>
            </span>
        </Link>
    );
}

function UserRowActions({ user }: { user: AdminUserRow }) {
    const { auth } = usePage().props;

    return (
        <RowActions
            label={`Aksi ${user.name}`}
            actions={[
                { label: 'Lihat detail', icon: Eye, href: show(user.id) },
                { label: 'Edit', icon: Pencil, href: edit(user.id) },
                auth.user.id !== user.id && {
                    label: 'Hapus',
                    icon: Trash2,
                    isDestructive: true,
                    confirm: {
                        title: 'Hapus pengguna ini?',
                        description: `Akun ${user.name}, membership, dan aktivitas bacanya terhapus permanen. Catatan order dan komisi tetap disimpan.`,
                        confirmLabel: 'Hapus pengguna',
                        onConfirm: () => router.delete(destroy.url(user.id), { preserveScroll: true }),
                    },
                },
            ]}
        />
    );
}

const columns: ColumnDef<AdminUserRow>[] = [
    {
        id: 'name',
        accessorKey: 'name',
        header: 'Nama',
        enableSorting: true,
        meta: { cellClassName: 'max-w-56 min-w-44' },
        cell: ({ row: { original } }) => <UserIdentity user={original} />,
    },
    {
        id: 'email',
        accessorKey: 'email',
        header: 'Email',
        enableSorting: true,
        meta: { headerClassName: 'hidden md:table-cell', cellClassName: 'hidden max-w-60 truncate text-muted-foreground md:table-cell' },
    },
    {
        id: 'role',
        header: 'Role',
        meta: { headerClassName: 'hidden sm:table-cell', cellClassName: 'hidden sm:table-cell' },
        cell: ({ row: { original } }) => (
            <Badge variant={ROLE_TONES[original.role]} className="rounded-full">
                {original.role === 'admin' ? 'Admin' : 'Pengguna'}
            </Badge>
        ),
    },
    {
        id: 'state',
        header: 'Status',
        cell: ({ row: { original } }) => (
            <Badge variant={ACCOUNT_STATUS_TONES[original.is_active ? 'active' : 'inactive']} className="rounded-full">
                {original.is_active ? 'Aktif' : 'Nonaktif'}
            </Badge>
        ),
    },
    {
        id: 'membership',
        header: 'Membership',
        meta: { headerClassName: 'hidden lg:table-cell', cellClassName: 'hidden lg:table-cell' },
        cell: ({ row: { original } }) => (
            <Badge variant={MEMBER_TONES[original.has_active_membership ? 'member' : 'free']} className="rounded-full">
                {original.has_active_membership ? 'Member' : 'Bukan member'}
            </Badge>
        ),
    },
    {
        id: 'created_at',
        accessorKey: 'created_at',
        header: 'Bergabung',
        enableSorting: true,
        meta: { headerClassName: 'hidden xl:table-cell', cellClassName: 'hidden text-muted-foreground xl:table-cell' },
        cell: ({ row: { original } }) => (original.created_at ? dateFormatter.format(new Date(original.created_at)) : '-'),
    },
    {
        id: 'actions',
        header: () => <span className="sr-only">Aksi</span>,
        meta: { cellClassName: 'w-px' },
        cell: ({ row: { original } }) => <UserRowActions user={original} />,
    },
];

export default function UsersIndex({ users, filters, pageSizes }: AdminUsersPageProps) {
    const table = useListTable(index.url(), filters, { only: ['users', 'filters'] });

    return (
        <>
            <Head title="Pengguna" />

            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title="Pengguna"
                    description={`${users.total.toLocaleString('id-ID')} akun di sistem`}
                    breadcrumbs={[{ title: 'Pengguna', href: index() }]}
                    actions={
                        <Button asChild className="h-11 rounded-full px-5 font-semibold shadow-none">
                            <Link href={create()}>
                                <Plus />
                                Tambah pengguna
                            </Link>
                        </Button>
                    }
                />

                <section className={cn('min-w-0 rounded-2xl bg-card p-4 sm:p-5', ADMIN_FIELD_STYLES)}>
                    <div className="mb-4 grid gap-3 sm:grid-cols-3 xl:grid-cols-[minmax(0,1fr)_160px_160px_180px]">
                        <div className="relative sm:col-span-3 xl:col-span-1">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input type="search" value={table.search} onChange={(event) => table.handleSearch(event.target.value)} placeholder="Cari nama atau email…" aria-label="Cari nama atau email" className="pl-9" />
                        </div>
                        <Select value={filters.role ?? ALL} onValueChange={(value) => table.visit({ ...filters, role: value === ALL ? null : (value as 'admin' | 'user') })}>
                            <SelectTrigger className="w-full" aria-label="Filter role">
                                <SelectValue placeholder="Semua role" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    <SelectItem value={ALL}>Semua role</SelectItem>
                                    <SelectItem value="admin">Admin</SelectItem>
                                    <SelectItem value="user">Pengguna</SelectItem>
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                        <Select value={filters.state ?? ALL} onValueChange={(value) => table.visit({ ...filters, state: value === ALL ? null : (value as 'active' | 'inactive') })}>
                            <SelectTrigger className="w-full" aria-label="Filter status">
                                <SelectValue placeholder="Semua status" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    <SelectItem value={ALL}>Semua status</SelectItem>
                                    <SelectItem value="active">Aktif</SelectItem>
                                    <SelectItem value="inactive">Nonaktif</SelectItem>
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                        <Select value={filters.membership ?? ALL} onValueChange={(value) => table.visit({ ...filters, membership: value === ALL ? null : (value as 'active' | 'none') })}>
                            <SelectTrigger className="w-full" aria-label="Filter membership">
                                <SelectValue placeholder="Semua membership" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    <SelectItem value={ALL}>Semua membership</SelectItem>
                                    <SelectItem value="active">Member aktif</SelectItem>
                                    <SelectItem value="none">Bukan member</SelectItem>
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                    </div>
                    <DataTable
                        columns={columns}
                        data={users.data}
                        getRowId={(user) => String(user.id)}
                        label="Daftar pengguna"
                        isLoading={table.isLoading}
                        sorting={table.sorting}
                        onSortingChange={table.handleSortingChange}
                        pagination={table.pagination(users, pageSizes)}
                        empty={<EmptyState icon={Users} title="Pengguna tidak ditemukan" description="Coba kata kunci atau filter lain." />}
                    />
                </section>
            </div>
        </>
    );
}
