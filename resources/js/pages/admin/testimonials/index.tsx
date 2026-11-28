import { Head, Link, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { MessageSquareQuote, Pencil, Plus, Star, Trash2, UserRound } from 'lucide-react';
import { create, destroy, edit, index } from '@/actions/App/Http/Controllers/Admin/TestimonialController';
import { ListSearch } from '@/components/admin/list-search';
import { RowActions } from '@/components/admin/row-actions';
import { ActiveBadge } from '@/components/admin/sales-badges';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { useListTable } from '@/hooks/use-list-table';
import { ADMIN_FIELD_STYLES } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminTestimonial, AdminTestimonialsPageProps } from '@/types';

const columns: ColumnDef<AdminTestimonial>[] = [
    {
        id: 'name',
        accessorKey: 'name',
        header: 'Pembaca',
        enableSorting: true,
        meta: { cellClassName: 'min-w-48' },
        cell: ({ row: { original } }) => (
            <Link href={edit(original.id)} className="flex items-center gap-3">
                <span className="flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-full bg-background">
                    {original.avatar_url ? <img src={original.avatar_url} alt="" className="size-full object-cover" /> : <UserRound className="size-4 text-muted-foreground" aria-hidden />}
                </span>
                <span className="flex min-w-0 flex-col">
                    <span className="truncate font-semibold hover:text-primary">{original.name}</span>
                    {original.display_role && <span className="truncate text-xs text-muted-foreground">{original.display_role}</span>}
                </span>
            </Link>
        ),
    },
    {
        id: 'quote',
        header: 'Testimoni',
        meta: { headerClassName: 'hidden md:table-cell', cellClassName: 'hidden max-w-96 min-w-56 whitespace-normal md:table-cell' },
        cell: ({ row: { original } }) => <span className="line-clamp-2 text-muted-foreground">{original.display_quote}</span>,
    },
    {
        id: 'rating',
        header: 'Rating',
        meta: { headerClassName: 'hidden lg:table-cell', cellClassName: 'hidden lg:table-cell' },
        cell: ({ row: { original } }) =>
            original.rating ? (
                <span className="inline-flex items-center gap-1 tabular-nums">
                    <Star className="size-3.5 fill-amber-400 text-amber-400" aria-hidden />
                    {original.rating}
                </span>
            ) : (
                <span className="text-muted-foreground">-</span>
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
                label={`Aksi testimoni ${original.name}`}
                actions={[
                    { label: 'Edit', icon: Pencil, href: edit(original.id) },
                    {
                        label: 'Hapus',
                        icon: Trash2,
                        isDestructive: true,
                        confirm: {
                            title: 'Hapus testimoni ini?',
                            description: `Testimoni dari ${original.name} akan terhapus permanen.`,
                            confirmLabel: 'Hapus testimoni',
                            onConfirm: () => router.delete(destroy.url(original.id), { preserveScroll: true }),
                        },
                    },
                ]}
            />
        ),
    },
];

export default function TestimonialsIndex({ testimonials, filters, pageSizes }: AdminTestimonialsPageProps) {
    const table = useListTable(index.url(), filters, { only: ['testimonials', 'filters'] });

    return (
        <>
            <Head title="Testimoni" />
            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title="Testimoni"
                    description="Cerita pembaca untuk halaman upgrade dan beranda aplikasi"
                    breadcrumbs={[{ title: 'Testimoni', href: index() }]}
                    actions={
                        <Button asChild className="h-11 rounded-full px-5 font-semibold shadow-none">
                            <Link href={create()}>
                                <Plus />
                                Tambah testimoni
                            </Link>
                        </Button>
                    }
                />
                <section className={cn('flex min-w-0 flex-col gap-4 rounded-2xl bg-card p-4 sm:p-5', ADMIN_FIELD_STYLES)}>
                    <ListSearch value={table.search} onChange={table.handleSearch} label="Cari nama atau isi testimoni" />
                    <DataTable
                        columns={columns}
                        data={testimonials.data}
                        getRowId={(testimonial) => String(testimonial.id)}
                        label="Daftar testimoni"
                        isLoading={table.isLoading}
                        sorting={table.sorting}
                        onSortingChange={table.handleSortingChange}
                        pagination={table.pagination(testimonials, pageSizes)}
                        empty={<EmptyState icon={MessageSquareQuote} title="Belum ada testimoni" description="Tambahkan cerita pembaca untuk ditampilkan di aplikasi." />}
                    />
                </section>
            </div>
        </>
    );
}
