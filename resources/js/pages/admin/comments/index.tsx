import { Head, Link, router } from '@inertiajs/react';
import { COMMENT_REPORTS_TONES, COMMENT_VISIBILITY_TONES } from '@/lib/badge-tones';
import type { ColumnDef } from '@tanstack/react-table';
import { Eye, EyeOff, Flag, ImageOff, Images, MessageSquare, ShieldCheck, Trash2 } from 'lucide-react';
import { edit as editBook } from '@/actions/App/Http/Controllers/Admin/BookController';
import { approvePhotos, destroy, destroyPhotos, dismissReports, index, toggle } from '@/actions/App/Http/Controllers/Admin/CommentController';
import { show as showUser } from '@/actions/App/Http/Controllers/Admin/UserController';
import { ListSearch } from '@/components/admin/list-search';
import { RowActions } from '@/components/admin/row-actions';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Select, SelectContent, SelectGroup, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useListTable } from '@/hooks/use-list-table';
import { ADMIN_FIELD_STYLES, formatDateTime } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminCommentRow, AdminCommentsPageProps } from '@/types';

const ALL = 'all';

const columns: ColumnDef<AdminCommentRow>[] = [
    {
        id: 'body',
        header: 'Komentar',
        meta: { cellClassName: 'max-w-96 min-w-56 whitespace-normal' },
        cell: ({ row: { original } }) => (
            <span className="flex flex-col gap-0.5">
                <span className="line-clamp-2">{original.body}</span>
                <Link href={editBook(original.book.id)} className="line-clamp-1 text-xs text-muted-foreground hover:text-primary">
                    {original.book.title}
                </Link>
                {original.photos.length > 0 && <CommentPhotos comment={original} />}
                {original.reports.length > 0 && <ReportReasons comment={original} />}
            </span>
        ),
    },
    {
        id: 'author',
        header: 'Penulis',
        meta: { headerClassName: 'hidden md:table-cell', cellClassName: 'hidden max-w-44 truncate md:table-cell' },
        cell: ({ row: { original } }) => (
            <Link href={showUser(original.author.id)} className="hover:text-primary">
                {original.author.name}
            </Link>
        ),
    },
    {
        id: 'reports_count',
        accessorKey: 'reports_count',
        header: 'Laporan',
        enableSorting: true,
        cell: ({ row: { original } }) => (
            <Badge variant={COMMENT_REPORTS_TONES[original.reports_count > 0 ? 'reported' : 'clean']} className="rounded-full">
                {original.reports_count}
            </Badge>
        ),
    },
    {
        id: 'state',
        header: 'Status',
        meta: { headerClassName: 'hidden sm:table-cell', cellClassName: 'hidden sm:table-cell' },
        cell: ({ row: { original } }) => (
            <Badge variant={COMMENT_VISIBILITY_TONES[original.is_hidden ? 'hidden' : 'visible']} className="rounded-full">
                {original.is_hidden ? 'Disembunyikan' : 'Tampil'}
            </Badge>
        ),
    },
    {
        id: 'created_at',
        accessorKey: 'created_at',
        header: 'Dikirim',
        enableSorting: true,
        meta: { headerClassName: 'hidden xl:table-cell', cellClassName: 'hidden text-muted-foreground xl:table-cell' },
        cell: ({ row: { original } }) => formatDateTime(original.created_at),
    },
    {
        id: 'actions',
        header: () => <span className="sr-only">Aksi</span>,
        meta: { cellClassName: 'w-px' },
        cell: ({ row: { original } }) => (
            <RowActions
                label={`Aksi komentar ${original.author.name}`}
                actions={[
                    ...(original.photos.some((photo) => photo.is_pending)
                        ? [
                              {
                                  label: 'Setujui foto',
                                  icon: Images,
                                  onSelect: () => router.post(approvePhotos.url(original.id), {}, { preserveScroll: true }),
                              },
                          ]
                        : []),
                    ...(original.photos.length > 0
                        ? [
                              {
                                  label: 'Hapus foto',
                                  icon: ImageOff,
                                  isDestructive: true,
                                  confirm: {
                                      title: 'Hapus foto komentar ini?',
                                      description: 'Fotonya terhapus permanen, teksnya tetap ada. Foto berikutnya dari pengguna ini harus disetujui lagi.',
                                      confirmLabel: 'Hapus foto',
                                      onConfirm: () => router.delete(destroyPhotos.url(original.id), { preserveScroll: true }),
                                  },
                              },
                          ]
                        : []),
                    ...(original.reports_count > 0 && !original.is_hidden
                        ? [
                              {
                                  label: 'Abaikan laporan',
                                  icon: ShieldCheck,
                                  confirm: {
                                      title: 'Abaikan semua laporan?',
                                      description: `${original.reports_count} laporan untuk komentar ini akan dihapus dan komentar tetap tampil.`,
                                      confirmLabel: 'Abaikan',
                                      onConfirm: () => router.delete(dismissReports.url(original.id), { preserveScroll: true }),
                                  },
                              },
                          ]
                        : []),
                    {
                        label: original.is_hidden ? 'Tampilkan' : 'Sembunyikan',
                        icon: original.is_hidden ? Eye : EyeOff,
                        onSelect: () => router.post(toggle.url(original.id), {}, { preserveScroll: true }),
                    },
                    {
                        label: 'Hapus',
                        icon: Trash2,
                        isDestructive: true,
                        confirm: {
                            title: 'Hapus komentar ini?',
                            description: 'Komentar dan laporannya akan terhapus permanen.',
                            confirmLabel: 'Hapus',
                            onConfirm: () => router.delete(destroy.url(original.id), { preserveScroll: true }),
                        },
                    },
                ]}
            />
        ),
    },
];

function CommentPhotos({ comment }: { comment: AdminCommentRow }) {
    return (
        <span className="mt-1.5 flex flex-col items-start gap-1.5">
            <span className="flex flex-wrap gap-1.5">
                {comment.photos.map((photo, position) => (
                    <a key={photo.id} href={photo.url} target="_blank" rel="noreferrer" className="rounded-xl outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50">
                        <img src={photo.url} alt={`Foto ${position + 1} dari ${comment.author.name}`} loading="lazy" className="size-16 rounded-xl object-cover" />
                    </a>
                ))}
            </span>
            {comment.photos.some((photo) => photo.is_pending) && (
                <Badge variant="warning" className="rounded-full">
                    Foto menunggu persetujuan
                </Badge>
            )}
        </span>
    );
}

function ReportReasons({ comment }: { comment: AdminCommentRow }) {
    const remaining = comment.reports_count - comment.reports.length;

    return (
        <ul aria-label="Alasan laporan" className="mt-1 flex flex-col gap-1 rounded-xl bg-destructive/5 px-2.5 py-2 text-xs">
            {comment.reports.map((report) => (
                <li key={report.id} className="flex gap-1.5">
                    <Flag className="mt-0.5 size-3 shrink-0 text-destructive" aria-hidden />
                    <span className="min-w-0">
                        <span className="line-clamp-2">{report.reason}</span>
                        <span className="text-muted-foreground">
                            {report.reporter ?? 'Pengguna terhapus'} · {formatDateTime(report.created_at)}
                        </span>
                    </span>
                </li>
            ))}
            {remaining > 0 && <li className="pl-4.5 text-muted-foreground">+{remaining} laporan lainnya</li>}
        </ul>
    );
}

export default function CommentsIndex({ comments, filters, pageSizes }: AdminCommentsPageProps) {
    const table = useListTable(index.url(), filters, { only: ['comments', 'filters'] });

    return (
        <>
            <Head title="Komentar" />
            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader title="Komentar" description="Moderasi komentar dan laporan pengguna" breadcrumbs={[{ title: 'Komentar', href: index() }]} />
                <section className={cn('flex min-w-0 flex-col gap-4 rounded-2xl bg-card p-4 sm:p-5', ADMIN_FIELD_STYLES)}>
                    <div className="grid gap-3 md:grid-cols-[minmax(0,1fr)_190px]">
                        <ListSearch value={table.search} onChange={table.handleSearch} label="Cari isi komentar" />
                        <Select value={filters.state ?? ALL} onValueChange={(value) => table.visit({ ...filters, state: value === ALL ? null : (value as 'reported' | 'photos' | 'visible' | 'hidden') })}>
                            <SelectTrigger className="w-full" aria-label="Filter status">
                                <SelectValue placeholder="Semua komentar" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    <SelectItem value={ALL}>Semua komentar</SelectItem>
                                    <SelectItem value="reported">Dilaporkan</SelectItem>
                                    <SelectItem value="photos">Foto menunggu</SelectItem>
                                    <SelectItem value="visible">Tampil</SelectItem>
                                    <SelectItem value="hidden">Disembunyikan</SelectItem>
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                    </div>
                    <DataTable
                        columns={columns}
                        data={comments.data}
                        getRowId={(comment) => String(comment.id)}
                        label="Daftar komentar"
                        isLoading={table.isLoading}
                        sorting={table.sorting}
                        onSortingChange={table.handleSortingChange}
                        pagination={table.pagination(comments, pageSizes)}
                        empty={<EmptyState icon={MessageSquare} title="Tidak ada komentar" description="Komentar pengguna akan muncul di sini." />}
                    />
                </section>
            </div>
        </>
    );
}
