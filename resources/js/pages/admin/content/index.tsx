import { Head, Link, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { Eye, FileText, Image, Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { create, destroy, edit, index } from '@/actions/App/Http/Controllers/Admin/ContentPageController';
import { ContentDetailDialog } from '@/components/admin/content-detail-dialog';
import { ListSearch } from '@/components/admin/list-search';
import { LocaleBadge } from '@/components/admin/locale-badge';
import { RowActions } from '@/components/admin/row-actions';
import { StatusBadge } from '@/components/admin/status-badge';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Select, SelectContent, SelectGroup, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useListTable } from '@/hooks/use-list-table';
import { ADMIN_FIELD_STYLES, formatDateTime } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminContentPageRow, AdminContentPagesProps } from '@/types';

const ALL = 'all';

export default function ContentIndex({ type, pages, filters, pageSizes }: AdminContentPagesProps) {
    const table = useListTable(index.url(type.value), filters, { only: ['pages', 'filters'] });
    const [detailPage, setDetailPage] = useState<AdminContentPageRow | null>(null);
    const [isDetailOpen, setIsDetailOpen] = useState(false);

    function openDetail(page: AdminContentPageRow): void {
        setDetailPage(page);
        setIsDetailOpen(true);
    }

    const columns: ColumnDef<AdminContentPageRow>[] = [
        {
            id: 'slug',
            accessorKey: 'slug',
            header: 'Judul',
            enableSorting: true,
            meta: { cellClassName: 'min-w-64 whitespace-normal' },
            cell: ({ row: { original } }) => (
                <div className="flex items-center gap-3.5">
                    {type.value === 'blog' && (
                        <span className="flex aspect-video w-24 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-background">
                            {original.cover_url ? <img src={original.cover_url} alt="" loading="lazy" className="size-full object-cover" /> : <Image className="size-4 text-muted-foreground" aria-hidden="true" />}
                        </span>
                    )}
                    <div className="flex min-w-0 flex-col items-start gap-0.5">
                        <Button type="button" variant="link" onClick={() => openDetail(original)} className="h-auto justify-start p-0 text-left font-semibold whitespace-normal text-foreground hover:text-primary hover:no-underline">
                            {original.title}
                        </Button>
                        {original.excerpt && <span className="line-clamp-1 max-w-xl text-xs text-muted-foreground">{original.excerpt}</span>}
                        <span className="text-xs break-all text-muted-foreground">/{original.slug}</span>
                    </div>
                </div>
            ),
        },
        {
            id: 'locales',
            header: 'Bahasa',
            meta: { headerClassName: 'hidden md:table-cell', cellClassName: 'hidden md:table-cell' },
            cell: ({ row: { original } }) =>
                original.locales.length === 0 ? (
                    <span className="text-xs text-muted-foreground">Belum ada</span>
                ) : (
                    <span className="flex gap-1">
                        {original.locales.map((locale) => (
                            <LocaleBadge key={locale} locale={locale} />
                        ))}
                    </span>
                ),
        },
        {
            id: 'status',
            header: 'Status',
            cell: ({ row: { original } }) => <StatusBadge status={original.is_published ? 'published' : 'draft'} />,
        },
        {
            id: 'published_at',
            accessorKey: 'published_at',
            header: 'Terbit',
            enableSorting: true,
            meta: { headerClassName: 'hidden xl:table-cell', cellClassName: 'hidden text-muted-foreground xl:table-cell' },
            cell: ({ row: { original } }) => formatDateTime(original.published_at),
        },
        {
            id: 'updated_at',
            accessorKey: 'updated_at',
            header: 'Diubah',
            enableSorting: true,
            meta: { headerClassName: 'hidden lg:table-cell', cellClassName: 'hidden text-muted-foreground lg:table-cell' },
            cell: ({ row: { original } }) => formatDateTime(original.updated_at),
        },
        {
            id: 'actions',
            header: () => <span className="sr-only">Aksi</span>,
            meta: { cellClassName: 'w-px' },
            cell: ({ row: { original } }) => (
                <RowActions
                    label={`Aksi ${original.title}`}
                    actions={[
                        { label: 'Lihat detail', icon: Eye, onSelect: () => openDetail(original) },
                        { label: 'Edit', icon: Pencil, href: edit({ type: type.value, contentPage: original.id }) },
                        !original.is_required && {
                            label: 'Hapus',
                            icon: Trash2,
                            isDestructive: true,
                            confirm: {
                                title: `Hapus ${type.label.toLowerCase()} ini?`,
                                description: `"${original.title}" akan terhapus permanen.`,
                                confirmLabel: 'Hapus',
                                onConfirm: () => router.delete(destroy.url({ type: type.value, contentPage: original.id }), { preserveScroll: true }),
                            },
                        },
                    ]}
                />
            ),
        },
    ];

    return (
        <>
            <Head title={type.label} />

            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title={type.label}
                    description={type.value === 'blog' ? 'Artikel untuk aplikasi' : 'Kebijakan privasi, syarat, refund, dan halaman lain'}
                    breadcrumbs={[{ title: type.label, href: index(type.value) }]}
                    actions={
                        <Button asChild className="h-11 rounded-full px-5 font-semibold shadow-none">
                            <Link href={create(type.value)}>
                                <Plus />
                                Tambah {type.label.toLowerCase()}
                            </Link>
                        </Button>
                    }
                />
                <section className={cn('flex min-w-0 flex-col gap-4 rounded-2xl bg-card p-4 sm:p-5', ADMIN_FIELD_STYLES)}>
                    <div className="grid gap-3 sm:grid-cols-[minmax(0,1fr)_180px]">
                        <ListSearch value={table.search} onChange={table.handleSearch} label="Cari judul atau slug" />
                        <Select value={filters.status ?? ALL} onValueChange={(value) => table.visit({ ...filters, status: value === ALL ? null : (value as typeof filters.status) })}>
                            <SelectTrigger className="w-full" aria-label="Filter status">
                                <SelectValue placeholder="Semua status" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    <SelectItem value={ALL}>Semua status</SelectItem>
                                    <SelectItem value="draft">Draft</SelectItem>
                                    <SelectItem value="published">Terbit</SelectItem>
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                    </div>
                    <DataTable
                        columns={columns}
                        data={pages.data}
                        getRowId={(page) => String(page.id)}
                        label={`Daftar ${type.label}`}
                        isLoading={table.isLoading}
                        sorting={table.sorting}
                        onSortingChange={table.handleSortingChange}
                        pagination={table.pagination(pages, pageSizes)}
                        empty={
                            filters.search || filters.status ? (
                                <EmptyState icon={FileText} title="Konten tidak ditemukan" description="Coba kata kunci atau status lain." />
                            ) : (
                                <EmptyState icon={FileText} title="Belum ada konten" description="Tambahkan konten pertama." />
                            )
                        }
                    />
                </section>
            </div>

            <ContentDetailDialog type={type} page={detailPage} isOpen={isDetailOpen} onOpenChange={setIsDetailOpen} />
        </>
    );
}
