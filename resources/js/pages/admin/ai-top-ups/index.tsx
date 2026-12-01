import { Head, Link, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { Coins, Pencil, Plus, Trash2 } from 'lucide-react';
import { create, destroy, edit, index } from '@/actions/App/Http/Controllers/Admin/AiTopUpPackageController';
import { ListSearch } from '@/components/admin/list-search';
import { RowActions } from '@/components/admin/row-actions';
import { ActiveBadge } from '@/components/admin/sales-badges';
import { TokenCostForm } from '@/components/admin/token-cost-form';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { useListTable } from '@/hooks/use-list-table';
import { ADMIN_FIELD_STYLES, formatRupiah } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminAiTopUpPackage, AdminAiTopUpsPageProps } from '@/types';

const columns: ColumnDef<AdminAiTopUpPackage>[] = [
    {
        id: 'name',
        accessorKey: 'name',
        header: 'Paket',
        enableSorting: true,
        meta: { cellClassName: 'min-w-40 whitespace-normal' },
        cell: ({ row: { original } }) => (
            <Link href={edit(original.id)} className="flex flex-col">
                <span className="font-semibold hover:text-primary">{original.name}</span>
                {original.description && <span className="line-clamp-1 text-xs text-muted-foreground">{original.description}</span>}
            </Link>
        ),
    },
    {
        id: 'tokens',
        accessorKey: 'tokens',
        header: 'Token',
        enableSorting: true,
        meta: { cellClassName: 'tabular-nums' },
        cell: ({ row: { original } }) => original.tokens.toLocaleString('id-ID'),
    },
    {
        id: 'price',
        accessorKey: 'price',
        header: 'Harga',
        enableSorting: true,
        meta: { cellClassName: 'tabular-nums' },
        cell: ({ row: { original } }) => (
            <span className="flex flex-col">
                {formatRupiah(original.price)}
                {original.compare_at_price && <span className="text-xs text-muted-foreground line-through">{formatRupiah(original.compare_at_price)}</span>}
            </span>
        ),
    },
    {
        id: 'sort_order',
        accessorKey: 'sort_order',
        header: 'Urutan',
        enableSorting: true,
        meta: { headerClassName: 'hidden md:table-cell', cellClassName: 'hidden text-muted-foreground tabular-nums md:table-cell' },
    },
    {
        id: 'status',
        header: 'Status',
        cell: ({ row: { original } }) => <ActiveBadge isActive={original.is_active} />,
    },
    {
        id: 'actions',
        header: () => <span className="sr-only">Aksi</span>,
        meta: { cellClassName: 'w-px' },
        cell: ({ row: { original } }) => (
            <RowActions
                label={`Aksi ${original.name}`}
                actions={[
                    { label: 'Edit', icon: Pencil, href: edit(original.id) },
                    {
                        label: 'Hapus',
                        icon: Trash2,
                        isDestructive: true,
                        confirm: {
                            title: 'Hapus paket top up ini?',
                            description: `"${original.name}" akan dihapus. Paket yang sudah pernah dibeli tidak bisa dihapus.`,
                            confirmLabel: 'Hapus paket',
                            onConfirm: () => router.delete(destroy.url(original.id), { preserveScroll: true }),
                        },
                    },
                ]}
            />
        ),
    },
];

export default function AiTopUpsIndex({ packages, filters, pageSizes, features }: AdminAiTopUpsPageProps) {
    const table = useListTable(index.url(), filters, { only: ['packages', 'filters'] });

    return (
        <>
            <Head title="Top Up AI" />

            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title="Top Up AI"
                    description="Paket token AI dan potongan token per fitur di aplikasi"
                    breadcrumbs={[{ title: 'Top Up AI', href: index() }]}
                    actions={
                        <Button asChild className="h-11 rounded-full px-5 font-semibold shadow-none">
                            <Link href={create()}>
                                <Plus data-icon="inline-start" />
                                Tambah paket
                            </Link>
                        </Button>
                    }
                />

                <div className={cn('grid min-w-0 grid-cols-1 items-start gap-5 xl:grid-cols-[minmax(0,1fr)_320px]', ADMIN_FIELD_STYLES)}>
                    <section className="flex min-w-0 flex-col gap-4 rounded-2xl bg-card p-4 sm:p-5">
                        <ListSearch value={table.search} onChange={table.handleSearch} label="Cari paket" />
                        <DataTable
                            columns={columns}
                            data={packages.data}
                            getRowId={(topUp) => String(topUp.id)}
                            label="Daftar paket top up AI"
                            isLoading={table.isLoading}
                            sorting={table.sorting}
                            onSortingChange={table.handleSortingChange}
                            pagination={table.pagination(packages, pageSizes)}
                            empty={
                                filters.search ? (
                                    <EmptyState icon={Coins} title="Paket tidak ditemukan" description="Coba kata kunci lain." />
                                ) : (
                                    <EmptyState icon={Coins} title="Belum ada paket top up" description="Buat paket token AI pertama." />
                                )
                            }
                        />
                    </section>

                    <section aria-labelledby="token-cost-title" className="grid gap-5 rounded-2xl bg-card p-5 xl:sticky xl:top-20">
                        <div className="grid gap-1">
                            <h2 id="token-cost-title" className="font-semibold">
                                Potongan token
                            </h2>
                            <p className="text-sm text-muted-foreground">Berlaku langsung untuk pemakaian berikutnya.</p>
                        </div>
                        <TokenCostForm features={features} />
                    </section>
                </div>
            </div>
        </>
    );
}
