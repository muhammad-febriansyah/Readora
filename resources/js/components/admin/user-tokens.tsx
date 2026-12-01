import { Link } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { Coins } from 'lucide-react';
import { show as showOrder } from '@/actions/App/Http/Controllers/Admin/OrderController';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { Badge } from '@/components/ui/badge';
import { formatDateTime } from '@/lib/admin';
import { AI_TOKEN_TRANSACTION_TONES } from '@/lib/badge-tones';
import type { AdminAiTokenTransaction, AdminUserAiTokens } from '@/types';

const amountFormatter = new Intl.NumberFormat('id-ID', { signDisplay: 'always' });

const columns: ColumnDef<AdminAiTokenTransaction>[] = [
    {
        id: 'type',
        header: 'Jenis',
        cell: ({ row: { original } }) => (
            <Badge variant={AI_TOKEN_TRANSACTION_TONES[original.type] ?? 'neutral'} className="rounded-full">
                {original.label}
            </Badge>
        ),
    },
    {
        id: 'detail',
        header: 'Keterangan',
        meta: { headerClassName: 'hidden md:table-cell', cellClassName: 'hidden text-muted-foreground md:table-cell' },
        cell: ({ row: { original } }) =>
            original.order ? (
                <Link href={showOrder(original.order.id)} className="hover:text-primary">
                    {original.order.order_number}
                </Link>
            ) : (
                (original.feature ?? '-')
            ),
    },
    { id: 'amount', header: 'Token', meta: { cellClassName: 'font-semibold tabular-nums' }, cell: ({ row: { original } }) => amountFormatter.format(original.amount) },
    { id: 'balance_after', header: 'Saldo', meta: { cellClassName: 'text-muted-foreground tabular-nums' }, cell: ({ row: { original } }) => original.balance_after.toLocaleString('id-ID') },
    { id: 'created_at', header: 'Waktu', meta: { headerClassName: 'hidden sm:table-cell', cellClassName: 'hidden text-muted-foreground sm:table-cell' }, cell: ({ row: { original } }) => formatDateTime(original.created_at) },
];

export function UserTokens({ tokens }: { tokens: AdminUserAiTokens }) {
    return (
        <section className="flex min-w-0 flex-col gap-4 rounded-2xl bg-card p-5 sm:p-6">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 className="text-base font-semibold">Token AI</h2>
                    <p className="text-sm text-muted-foreground">20 perubahan terakhir</p>
                </div>
                <p className="text-right">
                    <span className="block text-xl font-bold tabular-nums">{tokens.balance.toLocaleString('id-ID')}</span>
                    <span className="text-xs text-muted-foreground">Saldo token</span>
                </p>
            </div>
            <DataTable columns={columns} data={tokens.transactions} getRowId={(transaction) => String(transaction.id)} label="Riwayat token AI" empty={<EmptyState icon={Coins} title="Belum ada token" description="Top up dan pemakaian token akan muncul di sini." />} />
        </section>
    );
}
