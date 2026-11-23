import { router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { KeyRound, Trash2 } from 'lucide-react';
import { toast } from 'sonner';
import { destroy } from '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyRegistrationController';
import { RowActions } from '@/components/admin/row-actions';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import Heading from '@/components/heading';
import PasskeyRegistration from '@/components/passkey-register';
import { Badge } from '@/components/ui/badge';
import type { Passkey } from '@/types/auth';

export type Props = {
    canManagePasskeys?: boolean;
    passkeys?: Passkey[];
};

const passkeyColumns: ColumnDef<Passkey>[] = [
    {
        id: 'name',
        header: 'Passkey',
        meta: { cellClassName: 'min-w-44 whitespace-normal' },
        cell: ({ row: { original: passkey } }) => (
            <span className="flex items-center gap-3">
                <span className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-accent text-accent-foreground">
                    <KeyRound className="size-4" aria-hidden="true" />
                </span>
                <span className="flex min-w-0 flex-col items-start gap-1">
                    <span className="font-medium">{passkey.name}</span>
                    {passkey.authenticator && (
                        <Badge variant="info" className="rounded-full">
                            {passkey.authenticator}
                        </Badge>
                    )}
                </span>
            </span>
        ),
    },
    {
        id: 'created_at',
        header: 'Ditambahkan',
        meta: { headerClassName: 'hidden sm:table-cell', cellClassName: 'hidden text-muted-foreground sm:table-cell' },
        cell: ({ row: { original: passkey } }) => passkey.created_at_diff,
    },
    {
        id: 'last_used_at',
        header: 'Terakhir dipakai',
        meta: { headerClassName: 'hidden md:table-cell', cellClassName: 'hidden text-muted-foreground md:table-cell' },
        cell: ({ row: { original: passkey } }) => passkey.last_used_at_diff ?? 'Belum pernah',
    },
    {
        id: 'actions',
        header: () => <span className="sr-only">Aksi</span>,
        meta: { cellClassName: 'w-px text-right' },
        cell: ({ row: { original: passkey } }) => (
            <RowActions
                label={`Aksi passkey ${passkey.name}`}
                actions={[
                    {
                        label: 'Hapus passkey',
                        icon: Trash2,
                        isDestructive: true,
                        confirm: {
                            title: 'Hapus passkey',
                            description: `Yakin ingin menghapus passkey "${passkey.name}"? Kamu tidak bisa lagi memakainya untuk masuk.`,
                            confirmLabel: 'Hapus passkey',
                            onConfirm: () => router.delete(destroy.url(passkey.id), { preserveScroll: true, onSuccess: () => toast.success('Passkey dihapus.') }),
                        },
                    },
                ]}
            />
        ),
    },
];

export default function ManagePasskeys(props: Props) {
    const passkeys = props.passkeys ?? [];

    const handleRegisterSuccess = () => {
        toast.success('Passkey ditambahkan.');
        router.reload();
    };

    if (!(props.canManagePasskeys ?? false)) {
        return null;
    }

    return (
        <div className="flex flex-col gap-6">
            <Heading
                variant="small"
                title="Passkey"
                description="Kelola passkey untuk masuk tanpa kata sandi"
            />

            <DataTable
                columns={passkeyColumns}
                data={passkeys}
                getRowId={(passkey) => String(passkey.id)}
                label="Daftar passkey"
                empty={
                    <EmptyState
                        icon={KeyRound}
                        title="Belum ada passkey"
                        description="Tambahkan passkey agar bisa masuk tanpa kata sandi"
                    />
                }
            />

            <PasskeyRegistration onSuccess={handleRegisterSuccess} />
        </div>
    );
}
