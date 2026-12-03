import { Head, Link, router } from '@inertiajs/react';
import { FAQ_CATEGORY_TONES } from '@/lib/badge-tones';
import type { ColumnDef } from '@tanstack/react-table';
import { CircleHelp, Pencil, Plus, Trash2 } from 'lucide-react';
import { create, destroy, edit, index } from '@/actions/App/Http/Controllers/Admin/FaqController';
import { ListSearch } from '@/components/admin/list-search';
import { RowActions } from '@/components/admin/row-actions';
import { ActiveBadge } from '@/components/admin/sales-badges';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Select, SelectContent, SelectGroup, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useListTable } from '@/hooks/use-list-table';
import { ADMIN_FIELD_STYLES } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminFaq, AdminFaqsPageProps } from '@/types';

const ALL = 'all';

const columns: ColumnDef<AdminFaq>[] = [
    {
        id: 'question',
        header: 'Pertanyaan',
        meta: { cellClassName: 'min-w-64 whitespace-normal' },
        cell: ({ row: { original } }) => (
            <Link href={edit(original.id)} className="line-clamp-2 font-semibold hover:text-primary">
                {original.display_question}
            </Link>
        ),
    },
    {
        id: 'category',
        header: 'Kategori',
        cell: ({ row: { original } }) => (
            <Badge variant={FAQ_CATEGORY_TONES[original.category.value] ?? 'neutral'} className="rounded-full">
                {original.category.label}
            </Badge>
        ),
    },
    { id: 'sort_order', accessorKey: 'sort_order', header: 'Urutan', enableSorting: true, meta: { headerClassName: 'hidden sm:table-cell', cellClassName: 'hidden tabular-nums sm:table-cell' } },
    { id: 'status', header: 'Status', cell: ({ row: { original } }) => <ActiveBadge isActive={original.is_active} /> },
    {
        id: 'actions',
        header: () => <span className="sr-only">Aksi</span>,
        meta: { cellClassName: 'w-px' },
        cell: ({ row: { original } }) => (
            <RowActions
                label={`Aksi FAQ ${original.display_question}`}
                actions={[
                    { label: 'Edit', icon: Pencil, href: edit(original.id) },
                    {
                        label: 'Hapus',
                        icon: Trash2,
                        isDestructive: true,
                        confirm: {
                            title: 'Hapus FAQ ini?',
                            description: `"${original.display_question}" akan terhapus permanen.`,
                            confirmLabel: 'Hapus FAQ',
                            onConfirm: () => router.delete(destroy.url(original.id), { preserveScroll: true }),
                        },
                    },
                ]}
            />
        ),
    },
];

export default function FaqsIndex({ faqs, filters, pageSizes, categories }: AdminFaqsPageProps) {
    const table = useListTable(index.url(), filters, { only: ['faqs', 'filters'] });

    return (
        <>
            <Head title="FAQ" />
            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title="FAQ"
                    description="Pertanyaan umum dan seputar membership di aplikasi"
                    breadcrumbs={[{ title: 'FAQ', href: index() }]}
                    actions={
                        <Button asChild className="h-11 rounded-full px-5 font-semibold shadow-none">
                            <Link href={create()}>
                                <Plus />
                                Tambah FAQ
                            </Link>
                        </Button>
                    }
                />
                <section className={cn('flex min-w-0 flex-col gap-4 rounded-2xl bg-card p-4 sm:p-5', ADMIN_FIELD_STYLES)}>
                    <div className="grid gap-3 md:grid-cols-[minmax(0,1fr)_190px]">
                        <ListSearch value={table.search} onChange={table.handleSearch} label="Cari pertanyaan atau jawaban" />
                        <Select value={filters.category ?? ALL} onValueChange={(value) => table.visit({ ...filters, category: value === ALL ? null : value })}>
                            <SelectTrigger className="w-full" aria-label="Filter kategori">
                                <SelectValue placeholder="Semua kategori" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    <SelectItem value={ALL}>Semua kategori</SelectItem>
                                    {categories.map((category) => (
                                        <SelectItem key={category.value} value={category.value}>
                                            {category.label}
                                        </SelectItem>
                                    ))}
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                    </div>
                    <DataTable
                        columns={columns}
                        data={faqs.data}
                        getRowId={(faq) => String(faq.id)}
                        label="Daftar FAQ"
                        isLoading={table.isLoading}
                        sorting={table.sorting}
                        onSortingChange={table.handleSortingChange}
                        pagination={table.pagination(faqs, pageSizes)}
                        empty={<EmptyState icon={CircleHelp} title="Belum ada FAQ" description="Tambahkan pertanyaan yang sering ditanyakan pembaca." />}
                    />
                </section>
            </div>
        </>
    );
}
