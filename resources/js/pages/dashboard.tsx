import { Deferred, Head, Link, usePage } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import type { LucideIcon } from 'lucide-react';
import { AudioLines, BadgeCheck, BookOpen, BookOpenCheck, ChevronRight, FileText, LibraryBig, Plus, RotateCcw, Sparkles, Users, Wallet } from 'lucide-react';
import { create, edit, index as booksIndex } from '@/actions/App/Http/Controllers/Admin/BookController';
import { index as refundsIndex } from '@/actions/App/Http/Controllers/Admin/RefundRequestController';
import { edit as editSiteSettings } from '@/actions/App/Http/Controllers/Admin/SiteSettingController';
import { StatusBadge } from '@/components/admin/status-badge';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import { formatRupiah } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { DashboardOverview, DashboardRecentBook } from '@/types';

const numberFormatter = new Intl.NumberFormat('id-ID');
const dateFormatter = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });

function StatCard({ icon: Icon, label, value, displayValue, detail }: { icon: LucideIcon; label: string; value: number; displayValue?: string; detail: string }) {
    return (
        <Card className="gap-0 py-0">
            <CardContent className="flex items-start gap-4 p-5">
                <span className="flex size-11 shrink-0 items-center justify-center rounded-xl bg-accent text-accent-foreground">
                    <Icon className="size-5" aria-hidden="true" />
                </span>
                <div className="min-w-0">
                    <p className="text-sm text-muted-foreground">{label}</p>
                    <p className="mt-0.5 text-2xl font-bold tracking-tight tabular-nums">{displayValue ?? numberFormatter.format(value)}</p>
                    <p className="mt-1 text-xs text-muted-foreground">{detail}</p>
                </div>
            </CardContent>
        </Card>
    );
}

const recentBookColumns: ColumnDef<DashboardRecentBook>[] = [
    {
        id: 'title',
        header: 'Buku',
        meta: { cellClassName: 'min-w-48 whitespace-normal' },
        cell: ({ row: { original: book } }) => (
            <Link href={edit(book.id)} className="flex min-w-0 items-center gap-3">
                <span className="flex h-14 w-10 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-background">
                    {book.cover_url ? (
                        <img src={book.cover_url} alt="" loading="lazy" decoding="async" className="size-full object-cover" />
                    ) : (
                        <BookOpen className="size-4 text-muted-foreground" aria-hidden="true" />
                    )}
                </span>
                <span className="min-w-0">
                    <span className="line-clamp-1 text-sm font-semibold">{book.title}</span>
                    <span className="line-clamp-1 text-xs text-muted-foreground">{book.author ?? 'Penulis belum diisi'}</span>
                </span>
            </Link>
        ),
    },
    {
        id: 'updated_at',
        header: 'Diubah',
        meta: { headerClassName: 'hidden sm:table-cell', cellClassName: 'hidden text-xs text-muted-foreground sm:table-cell' },
        cell: ({ row: { original: book } }) => (book.updated_at ? dateFormatter.format(new Date(book.updated_at)) : '-'),
    },
    {
        id: 'status',
        header: 'Status',
        cell: ({ row: { original: book } }) => <StatusBadge status={book.status} />,
    },
];

const popularBookColumns: ColumnDef<DashboardOverview['popular_books'][number]>[] = [
    {
        id: 'title',
        header: 'Buku',
        meta: { cellClassName: 'min-w-48 whitespace-normal' },
        cell: ({ row: { original } }) => (
            <Link href={edit(original.id)} className="font-semibold hover:text-primary">
                {original.title}
            </Link>
        ),
    },
    {
        id: 'readers',
        header: 'Pembaca',
        meta: { cellClassName: 'text-muted-foreground tabular-nums' },
        cell: ({ row: { original } }) => numberFormatter.format(original.readers),
    },
];

function AttentionRow({ label, value, href }: { label: string; value: number; href?: string }) {
    const content = (
        <>
            <span className="min-w-0 flex-1 text-sm">{label}</span>
            <span className={cn('text-sm font-semibold tabular-nums', value === 0 && 'text-muted-foreground')}>{numberFormatter.format(value)}</span>
            {href && <ChevronRight className="size-4 text-muted-foreground" aria-hidden="true" />}
        </>
    );

    if (href) {
        return (
            <Link href={href} className="flex items-center gap-2 rounded-xl bg-background px-3.5 py-3 transition-colors hover:bg-accent">
                {content}
            </Link>
        );
    }

    return <div className="flex items-center gap-2 rounded-xl bg-background px-3.5 py-3">{content}</div>;
}

function DashboardSkeleton() {
    return (
        <div className="flex flex-col gap-4" aria-label="Memuat dasbor">
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {[0, 1, 2, 3].map((card) => (
                    <Card key={card} className="gap-0 py-0">
                        <CardContent className="flex items-start gap-4 p-5">
                            <Skeleton className="size-11 shrink-0 rounded-xl" />
                            <div className="flex flex-1 flex-col gap-2">
                                <Skeleton className="h-3.5 w-20" />
                                <Skeleton className="h-7 w-16" />
                                <Skeleton className="h-3 w-14" />
                            </div>
                        </CardContent>
                    </Card>
                ))}
            </div>
            <div className="grid items-start gap-4 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
                <Card className="gap-4 p-5">
                    <Skeleton className="h-5 w-40" />
                    {[0, 1, 2, 3, 4].map((row) => (
                        <Skeleton key={row} className="h-[76px] w-full rounded-xl" />
                    ))}
                </Card>
                <Card className="gap-3 p-5">
                    <Skeleton className="h-5 w-28" />
                    {[0, 1, 2, 3].map((row) => (
                        <Skeleton key={row} className="h-11 w-full rounded-xl" />
                    ))}
                </Card>
            </div>
        </div>
    );
}

function AdminDashboard({ overview }: { overview: DashboardOverview }) {
    return (
        <div className="flex flex-col gap-4">
            {!overview.voice.is_configured && (
                <Alert className="flex flex-wrap items-center gap-3 rounded-2xl border-0 bg-accent p-4">
                    <Sparkles className="text-accent-foreground" aria-hidden="true" />
                    <div className="min-w-0 flex-1">
                        <AlertTitle className="text-accent-foreground">Voice AI belum siap</AlertTitle>
                        <AlertDescription>Isi API key OpenAI dan aktifkan voice untuk membuat audio ringkasan.</AlertDescription>
                    </div>
                    <Button asChild size="sm" className="rounded-full shadow-none">
                        <Link href={editSiteSettings('ai')}>
                            <Sparkles />
                            Atur AI
                        </Link>
                    </Button>
                </Alert>
            )}

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard icon={LibraryBig} label="Total buku" value={overview.books.total} detail={`${numberFormatter.format(overview.books.published)} terbit`} />
                <StatCard icon={FileText} label="Ringkasan terbit" value={overview.summaries.published} detail={`${numberFormatter.format(overview.summaries.draft)} draft`} />
                <StatCard icon={AudioLines} label="Voice siap" value={overview.voice.ready} detail={`${numberFormatter.format(overview.voice.failed + overview.voice.stale)} perlu dicek`} />
                <StatCard icon={Users} label="Pengguna" value={overview.users} detail="Tanpa akun admin" />
                <StatCard icon={Wallet} label="Pendapatan" value={overview.sales.revenue} displayValue={formatRupiah(overview.sales.revenue)} detail={`${numberFormatter.format(overview.sales.paid_orders)} order lunas`} />
                <StatCard icon={BadgeCheck} label="Member aktif" value={overview.sales.active_members} detail="Punya akses premium" />
                <StatCard icon={BookOpenCheck} label="Pembaca aktif" value={overview.active_readers_7d} detail="7 hari terakhir" />
                <StatCard icon={RotateCcw} label="Refund menunggu" value={overview.sales.pending_refunds} detail="Perlu diproses" />
            </div>

            <div className="grid items-start gap-4 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
                <Card className="min-w-0 gap-4 p-5">
                    <CardHeader className="flex-row items-center justify-between gap-3 px-0">
                        <CardTitle className="text-base">Buku terakhir diubah</CardTitle>
                        <Button asChild variant="link" className="h-auto p-0">
                            <Link href={booksIndex()}>
                                Lihat semua
                                <ChevronRight />
                            </Link>
                        </Button>
                    </CardHeader>
                    <CardContent className="px-0">
                        <DataTable
                            columns={recentBookColumns}
                            data={overview.recent_books}
                            getRowId={(book) => String(book.id)}
                            label="Buku terakhir diubah"
                            empty={<EmptyState icon={BookOpen} title="Belum ada buku" description="Tambahkan buku pertama untuk mulai." />}
                        />
                    </CardContent>
                </Card>

                <Card className="min-w-0 gap-4 p-5">
                    <CardHeader className="px-0">
                        <CardTitle className="text-base">Perlu ditindak</CardTitle>
                    </CardHeader>
                    <CardContent className="flex flex-col gap-2 px-0">
                        <AttentionRow label="Buku draft" value={overview.books.draft} href={booksIndex.url({ query: { status: 'draft' } })} />
                        <AttentionRow label="Ringkasan draft" value={overview.summaries.draft} />
                        <AttentionRow label="Voice gagal" value={overview.voice.failed} />
                        <AttentionRow label="Voice perlu dibuat ulang" value={overview.voice.stale} />
                        <AttentionRow label="Refund menunggu" value={overview.sales.pending_refunds} href={refundsIndex.url({ query: { status: 'pending' } })} />
                    </CardContent>
                </Card>
            </div>

            <Card className="min-w-0 gap-4 p-5">
                <CardHeader className="px-0">
                    <CardTitle className="text-base">Buku terpopuler 30 hari</CardTitle>
                </CardHeader>
                <CardContent className="px-0">
                    <DataTable
                        columns={popularBookColumns}
                        data={overview.popular_books}
                        getRowId={(book) => String(book.id)}
                        label="Buku terpopuler"
                        empty={<EmptyState icon={BookOpenCheck} title="Belum ada aktivitas baca" description="Data muncul setelah pengguna mulai membaca." />}
                    />
                </CardContent>
            </Card>
        </div>
    );
}

export default function Dashboard({ overview }: { overview?: DashboardOverview | null }) {
    const { auth } = usePage().props;
    const isAdmin = auth.user?.role === 'admin';

    return (
        <>
            <Head title="Dasbor" />

            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title={`Halo, ${auth.user?.name}`}
                    description={isAdmin ? 'Kondisi konten Readora saat ini.' : 'Selamat datang di Readora.'}
                    actions={
                        isAdmin ? (
                            <Button asChild className="h-11 rounded-full px-5 font-semibold shadow-none">
                                <Link href={create()}>
                                    <Plus />
                                    Tambah buku
                                </Link>
                            </Button>
                        ) : undefined
                    }
                />

                {isAdmin && (
                    <Deferred data="overview" fallback={<DashboardSkeleton />}>
                        {overview ? <AdminDashboard overview={overview} /> : <DashboardSkeleton />}
                    </Deferred>
                )}
            </div>
        </>
    );
}
