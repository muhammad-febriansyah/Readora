import { Form, Head, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { Megaphone, Plus, Send, Trash2, X } from 'lucide-react';
import { useState } from 'react';
import { destroy, index, store } from '@/actions/App/Http/Controllers/Admin/AnnouncementController';
import { ListSearch } from '@/components/admin/list-search';
import { LocaleTabs } from '@/components/admin/locale-tabs';
import { RowActions } from '@/components/admin/row-actions';
import { CheckboxField, TextareaField, TextField } from '@/components/admin/setting-fields';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { useListTable } from '@/hooks/use-list-table';
import { ADMIN_FIELD_STYLES, formatDateTime } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminAnnouncementRow, AdminAnnouncementsPageProps, AdminLocaleOption, ContentLocale } from '@/types';

const columns: ColumnDef<AdminAnnouncementRow>[] = [
    {
        id: 'title',
        header: 'Pengumuman',
        meta: { cellClassName: 'min-w-56 whitespace-normal' },
        cell: ({ row: { original } }) => (
            <span className="flex flex-col">
                <span className="font-semibold">{original.title}</span>
                <span className="line-clamp-1 text-xs text-muted-foreground">{original.body}</span>
            </span>
        ),
    },
    { id: 'readers_count', accessorKey: 'readers_count', header: 'Dibaca', enableSorting: true, meta: { cellClassName: 'text-muted-foreground tabular-nums' } },
    {
        id: 'published_at',
        accessorKey: 'published_at',
        header: 'Terbit',
        enableSorting: true,
        meta: { headerClassName: 'hidden md:table-cell', cellClassName: 'hidden text-muted-foreground md:table-cell' },
        cell: ({ row: { original } }) => formatDateTime(original.published_at),
    },
    {
        id: 'actions',
        header: () => <span className="sr-only">Aksi</span>,
        meta: { cellClassName: 'w-px' },
        cell: ({ row: { original } }) => (
            <RowActions
                label={`Aksi ${original.title}`}
                actions={[
                    {
                        label: 'Hapus',
                        icon: Trash2,
                        isDestructive: true,
                        confirm: {
                            title: 'Hapus pengumuman ini?',
                            description: 'Pengumuman akan hilang dari kotak notifikasi semua pengguna.',
                            confirmLabel: 'Hapus',
                            onConfirm: () => router.delete(destroy.url(original.id), { preserveScroll: true }),
                        },
                    },
                ]}
            />
        ),
    },
];

function AnnouncementDialog({ locales, pushReady }: { locales: AdminLocaleOption[]; pushReady: boolean }) {
    const [isOpen, setIsOpen] = useState(false);
    const [activeLocale, setActiveLocale] = useState<ContentLocale>(locales[0]?.value ?? 'id');

    return (
        <Dialog open={isOpen} onOpenChange={setIsOpen}>
            <DialogTrigger asChild>
                <Button className="h-11 rounded-full px-5 font-semibold shadow-none">
                    <Plus />
                    Buat pengumuman
                </Button>
            </DialogTrigger>
            <DialogContent className="max-h-[90svh] overflow-y-auto">
                <DialogTitle>Buat pengumuman</DialogTitle>
                <DialogDescription>Langsung tampil di kotak notifikasi aplikasi.</DialogDescription>
                <Form {...store.form()} options={{ preserveScroll: true }} resetOnSuccess onSuccess={() => setIsOpen(false)} className={cn('grid gap-4', ADMIN_FIELD_STYLES)}>
                    {({ processing, errors }) => (
                        <>
                            <LocaleTabs locales={locales} value={activeLocale} onValueChange={setActiveLocale} errorLocales={locales.filter((locale) => errors[`title.${locale.value}`] || errors[`body.${locale.value}`]).map((locale) => locale.value)} />
                            {locales.map((locale) => (
                                <div key={locale.value} className={cn('grid gap-4', activeLocale !== locale.value && 'hidden')}>
                                    <TextField name={`title[${locale.value}]`} label={`Judul (${locale.label})`} error={errors[`title.${locale.value}`]} markRequired maxLength={120} placeholder="Ada buku baru minggu ini" />
                                    <TextareaField name={`body[${locale.value}]`} label={`Isi (${locale.label})`} error={errors[`body.${locale.value}`]} markRequired maxLength={1000} rows={3} placeholder="Isi pengumuman" />
                                </div>
                            ))}
                            <TextField name="link_url" type="url" label="Tautan" error={errors.link_url} maxLength={500} placeholder="https://readora.id/info" />
                            <CheckboxField
                                name="send_push"
                                value="1"
                                label="Kirim juga sebagai notifikasi push"
                                checked={pushReady}
                                description={pushReady ? 'Muncul di HP pembaca yang mengizinkan notifikasi, dalam bahasa aplikasi mereka.' : 'Belum bisa dikirim: isi FIREBASE_CREDENTIALS di server dulu. Pengumuman tetap masuk ke kotak notifikasi.'}
                            />
                            <DialogFooter className="gap-2">
                                <DialogClose asChild>
                                    <Button type="button" variant="secondary">
                                        <X />
                                        Batal
                                    </Button>
                                </DialogClose>
                                <Button type="submit" disabled={processing}>
                                    {processing ? <Spinner /> : <Send />}
                                    Terbitkan
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

export default function AnnouncementsIndex({ announcements, filters, pageSizes, locales, pushReady }: AdminAnnouncementsPageProps) {
    const table = useListTable(index.url(), filters, { only: ['announcements', 'filters'] });

    return (
        <>
            <Head title="Pengumuman" />
            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader title="Pengumuman" description="Kirim info ke kotak notifikasi pengguna" breadcrumbs={[{ title: 'Pengumuman', href: index() }]} actions={<AnnouncementDialog locales={locales} pushReady={pushReady} />} />
                <section className={cn('flex min-w-0 flex-col gap-4 rounded-2xl bg-card p-4 sm:p-5', ADMIN_FIELD_STYLES)}>
                    <ListSearch value={table.search} onChange={table.handleSearch} label="Cari pengumuman" />
                    <DataTable
                        columns={columns}
                        data={announcements.data}
                        getRowId={(announcement) => String(announcement.id)}
                        label="Daftar pengumuman"
                        isLoading={table.isLoading}
                        sorting={table.sorting}
                        onSortingChange={table.handleSortingChange}
                        pagination={table.pagination(announcements, pageSizes)}
                        empty={<EmptyState icon={Megaphone} title="Belum ada pengumuman" description="Buat pengumuman pertama." />}
                    />
                </section>
            </div>
        </>
    );
}
