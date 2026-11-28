import { Head, Link } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import {
    AudioLines,
    BookOpen,
    BookX,
    FilePenLine,
    FileText,
    Pencil,
    Sparkles,
} from 'lucide-react';
import { edit as editBook } from '@/actions/App/Http/Controllers/Admin/BookController';
import { show as setup } from '@/actions/App/Http/Controllers/Admin/BookSetupController';
import { index } from '@/actions/App/Http/Controllers/Admin/SummaryLibraryController';
import { edit as editSummary } from '@/actions/App/Http/Controllers/Admin/SummaryTranslationController';
import { BookPickerDialog } from '@/components/admin/book-picker-dialog';
import { ContentGuideDialog } from '@/components/admin/content-guide-dialog';
import { ListSearch } from '@/components/admin/list-search';
import { RowActions } from '@/components/admin/row-actions';
import { StatusBadge } from '@/components/admin/status-badge';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { LocaleFlag } from '@/components/locale-flag';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { useListTable } from '@/hooks/use-list-table';
import {
    ADMIN_FIELD_STYLES,
    AUDIO_STATUS_LABELS,
    BOOK_STATUS_LABELS,
    formatDateTime,
} from '@/lib/admin';
import { AUDIO_STATUS_TONES } from '@/lib/badge-tones';
import { cn } from '@/lib/utils';
import type {
    AdminBookWithoutSummaryRow,
    AdminSummaryLibraryProps,
    AdminSummaryLibraryRow,
} from '@/types';

const ALL = 'all';
const numberFormatter = new Intl.NumberFormat('id-ID');

const LOCALE_OPTIONS = [
    { value: 'id', label: 'Indonesia' },
    { value: 'en', label: 'English' },
    { value: 'ms', label: 'Melayu' },
];

const VOICE_OPTIONS = [
    { value: 'none', label: 'Belum ada voice' },
    ...Object.entries(AUDIO_STATUS_LABELS).map(([value, label]) => ({
        value,
        label,
    })),
];

function BookCell({
    book,
    href,
}: {
    book: { title: string; author: string | null; cover_url: string | null };
    href: ReturnType<typeof editSummary>;
}) {
    return (
        <Link href={href} className="flex min-w-0 items-center gap-3">
            <span className="flex h-12 w-9 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-background">
                {book.cover_url ? (
                    <img
                        src={book.cover_url}
                        alt=""
                        className="size-full object-cover"
                    />
                ) : (
                    <BookOpen
                        className="size-4 text-muted-foreground"
                        aria-hidden
                    />
                )}
            </span>
            <span className="flex min-w-0 flex-col">
                <span className="line-clamp-1 font-semibold hover:text-primary">
                    {book.title}
                </span>
                <span className="line-clamp-1 text-xs text-muted-foreground">
                    {book.author ?? 'Tanpa penulis'}
                </span>
            </span>
        </Link>
    );
}

function summaryHref(row: AdminSummaryLibraryRow) {
    return editSummary({
        book: row.book.id,
        summary: row.summary_id,
        locale: row.locale.value,
    });
}

const summaryColumns: ColumnDef<AdminSummaryLibraryRow>[] = [
    {
        id: 'title',
        accessorKey: 'title',
        header: 'Buku',
        enableSorting: true,
        meta: { cellClassName: 'min-w-56 whitespace-normal' },
        cell: ({ row: { original } }) => (
            <BookCell book={original.book} href={summaryHref(original)} />
        ),
    },
    {
        id: 'version',
        header: 'Versi',
        cell: ({ row: { original } }) => (
            <span className="inline-flex items-center gap-2 whitespace-nowrap">
                <LocaleFlag locale={original.locale.value} />
                <span className="font-medium">
                    {original.duration_minutes} menit
                </span>
            </span>
        ),
    },
    {
        id: 'status',
        header: 'Status',
        cell: ({ row: { original } }) => (
            <StatusBadge status={original.status} />
        ),
    },
    {
        id: 'word_count',
        accessorKey: 'word_count',
        header: 'Kata',
        enableSorting: true,
        meta: {
            headerClassName: 'hidden md:table-cell',
            cellClassName: 'hidden tabular-nums md:table-cell',
        },
        cell: ({ row: { original } }) =>
            numberFormatter.format(original.word_count),
    },
    {
        id: 'voice',
        header: 'Voice',
        meta: {
            headerClassName: 'hidden lg:table-cell',
            cellClassName: 'hidden lg:table-cell',
        },
        cell: ({ row: { original } }) =>
            original.audio_in_progress ? (
                <span className="inline-flex items-center gap-1.5 text-xs text-muted-foreground">
                    <Spinner className="size-3" />
                    Diproses
                </span>
            ) : original.audio_status ? (
                <Badge
                    variant={
                        AUDIO_STATUS_TONES[original.audio_status] ?? 'neutral'
                    }
                    className="rounded-full"
                >
                    {AUDIO_STATUS_LABELS[original.audio_status]}
                </Badge>
            ) : (
                <span className="text-xs text-muted-foreground">Belum ada</span>
            ),
    },
    {
        id: 'draft',
        header: 'AI',
        meta: {
            headerClassName: 'hidden xl:table-cell',
            cellClassName: 'hidden xl:table-cell',
        },
        cell: ({ row: { original } }) =>
            original.draft?.is_running ? (
                <span className="inline-flex items-center gap-1.5 text-xs font-medium text-primary">
                    <Spinner className="size-3" />
                    Menulis
                </span>
            ) : original.draft?.status === 'ready' ? (
                <span className="inline-flex items-center gap-1.5 text-xs font-medium text-primary">
                    <Sparkles className="size-3" aria-hidden />
                    Draf siap
                </span>
            ) : original.draft?.status === 'failed' ? (
                <span className="text-xs text-destructive">Gagal</span>
            ) : (
                <span className="text-xs text-muted-foreground">-</span>
            ),
    },
    {
        id: 'updated_at',
        accessorKey: 'updated_at',
        header: 'Diubah',
        enableSorting: true,
        meta: {
            headerClassName: 'hidden xl:table-cell',
            cellClassName: 'hidden text-muted-foreground xl:table-cell',
        },
        cell: ({ row: { original } }) => formatDateTime(original.updated_at),
    },
    {
        id: 'actions',
        header: () => <span className="sr-only">Aksi</span>,
        meta: { cellClassName: 'w-px' },
        cell: ({ row: { original } }) => (
            <RowActions
                label={`Aksi ringkasan ${original.book.title} ${original.duration_minutes} menit`}
                actions={[
                    {
                        label: 'Buka editor',
                        icon: FilePenLine,
                        href: summaryHref(original),
                    },
                    {
                        label: 'Lihat buku',
                        icon: Pencil,
                        href: editBook(original.book.id),
                    },
                    {
                        label: 'Tambah versi lain',
                        icon: Sparkles,
                        href: setup(original.book.id),
                    },
                ]}
            />
        ),
    },
];

const missingColumns: ColumnDef<AdminBookWithoutSummaryRow>[] = [
    {
        id: 'title',
        accessorKey: 'title',
        header: 'Buku',
        enableSorting: true,
        meta: { cellClassName: 'min-w-56 whitespace-normal' },
        cell: ({ row: { original } }) => (
            <BookCell book={original} href={editBook(original.id)} />
        ),
    },
    {
        id: 'status',
        header: 'Status buku',
        meta: {
            headerClassName: 'hidden md:table-cell',
            cellClassName: 'hidden md:table-cell',
        },
        cell: ({ row: { original } }) => (
            <span className="text-sm text-muted-foreground">
                {BOOK_STATUS_LABELS[original.status]}
            </span>
        ),
    },
    {
        id: 'progress',
        header: 'Keterangan',
        cell: ({ row: { original } }) =>
            original.ai_running ? (
                <span className="inline-flex items-center gap-1.5 text-xs font-medium text-primary">
                    <Spinner className="size-3" />
                    AI sedang menulis
                </span>
            ) : original.has_translation ? (
                <span className="text-xs text-muted-foreground">
                    Siap dibuatkan ringkasan
                </span>
            ) : (
                <span className="text-xs text-muted-foreground">
                    Siap, judul asli dipakai untuk bahasa yang dipilih
                </span>
            ),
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
                        label: 'Buat ringkasan',
                        icon: Sparkles,
                        href: setup(original.id),
                    },
                    {
                        label: 'Edit buku',
                        icon: Pencil,
                        href: editBook(original.id),
                    },
                ]}
            />
        ),
    },
];

function FilterSelect({
    label,
    value,
    options,
    onChange,
}: {
    label: string;
    value: string | null;
    options: { value: string; label: string }[];
    onChange: (value: string | null) => void;
}) {
    return (
        <Select
            value={value ?? ALL}
            onValueChange={(next) => onChange(next === ALL ? null : next)}
        >
            <SelectTrigger className="w-full" aria-label={label}>
                <SelectValue placeholder={label} />
            </SelectTrigger>
            <SelectContent>
                <SelectGroup>
                    <SelectItem value={ALL}>{label}</SelectItem>
                    {options.map((option) => (
                        <SelectItem key={option.value} value={option.value}>
                            {option.label}
                        </SelectItem>
                    ))}
                </SelectGroup>
            </SelectContent>
        </Select>
    );
}

export default function SummariesIndex({
    filters,
    pageSizes,
    counts,
    durations,
    categories,
    summaries,
    books,
}: AdminSummaryLibraryProps) {
    const table = useListTable(index.url(), filters);
    const isMissingView = filters.view === 'missing';

    const tabs = [
        {
            view: 'summaries' as const,
            label: 'Semua ringkasan',
            count: counts.total,
            icon: FileText,
        },
        {
            view: 'missing' as const,
            label: 'Buku tanpa ringkasan',
            count: counts.missing_books,
            icon: BookX,
        },
    ];

    return (
        <>
            <Head title="Ringkasan" />
            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title="Ringkasan"
                    description="Semua versi ringkasan dari seluruh buku"
                    breadcrumbs={[{ title: 'Ringkasan', href: index() }]}
                    actions={
                        <div className="flex flex-wrap gap-2">
                            <ContentGuideDialog initialTab="summary" />
                            <BookPickerDialog categories={categories} />
                        </div>
                    }
                />

                <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    {[
                        {
                            label: 'Total versi',
                            value: counts.total,
                            icon: FileText,
                        },
                        {
                            label: 'Terbit',
                            value: counts.published,
                            icon: Sparkles,
                        },
                        {
                            label: 'Draft',
                            value: counts.draft,
                            icon: FilePenLine,
                        },
                        {
                            label: 'Voice siap',
                            value: counts.voice_ready,
                            icon: AudioLines,
                        },
                    ].map((stat) => (
                        <div
                            key={stat.label}
                            className="flex items-center gap-3 rounded-2xl bg-card p-4"
                        >
                            <span className="flex size-10 items-center justify-center rounded-xl bg-accent text-accent-foreground">
                                <stat.icon className="size-5" aria-hidden />
                            </span>
                            <span>
                                <span className="block text-xs text-muted-foreground">
                                    {stat.label}
                                </span>
                                <span className="block text-xl font-bold tabular-nums">
                                    {numberFormatter.format(stat.value)}
                                </span>
                            </span>
                        </div>
                    ))}
                </div>

                <section
                    className={cn(
                        'flex min-w-0 flex-col gap-4 rounded-2xl bg-card p-4 sm:p-5',
                        ADMIN_FIELD_STYLES,
                    )}
                >
                    <ToggleGroup
                        type="single"
                        value={filters.view}
                        onValueChange={(view) => {
                            if (view && view !== filters.view) {
                                table.visit({
                                    ...filters,
                                    view: view as typeof filters.view,
                                    sort: null,
                                    status: null,
                                    locale: null,
                                    duration: null,
                                    voice: null,
                                });
                            }
                        }}
                        aria-label="Tampilan"
                        className="flex-wrap justify-start gap-2"
                    >
                        {tabs.map((tab) => (
                            <ToggleGroupItem
                                key={tab.view}
                                value={tab.view}
                                className="group/view h-10 flex-none gap-2 rounded-full! bg-background px-4 font-medium text-muted-foreground hover:bg-accent hover:text-accent-foreground data-[state=on]:bg-primary data-[state=on]:text-primary-foreground"
                            >
                                <tab.icon />
                                {tab.label}
                                <Badge
                                    variant="secondary"
                                    className="rounded-full bg-card px-2 tabular-nums group-data-[state=on]/view:bg-primary-foreground/20 group-data-[state=on]/view:text-primary-foreground"
                                >
                                    {numberFormatter.format(tab.count)}
                                </Badge>
                            </ToggleGroupItem>
                        ))}
                    </ToggleGroup>

                    <div
                        className={cn(
                            'grid gap-3',
                            isMissingView
                                ? 'md:grid-cols-1'
                                : 'md:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_160px_160px_150px_180px]',
                        )}
                    >
                        <ListSearch
                            value={table.search}
                            onChange={table.handleSearch}
                            label="Cari judul atau penulis"
                        />
                        {!isMissingView && (
                            <>
                                <FilterSelect
                                    label="Semua status"
                                    value={filters.status}
                                    options={Object.entries(
                                        BOOK_STATUS_LABELS,
                                    ).map(([value, label]) => ({
                                        value,
                                        label,
                                    }))}
                                    onChange={(status) =>
                                        table.visit({
                                            ...filters,
                                            status: status as typeof filters.status,
                                        })
                                    }
                                />
                                <FilterSelect
                                    label="Semua bahasa"
                                    value={filters.locale}
                                    options={LOCALE_OPTIONS}
                                    onChange={(locale) =>
                                        table.visit({
                                            ...filters,
                                            locale: locale as typeof filters.locale,
                                        })
                                    }
                                />
                                <FilterSelect
                                    label="Semua durasi"
                                    value={
                                        filters.duration === null
                                            ? null
                                            : String(filters.duration)
                                    }
                                    options={durations.map((minutes) => ({
                                        value: String(minutes),
                                        label: `${minutes} menit`,
                                    }))}
                                    onChange={(duration) =>
                                        table.visit({ ...filters, duration })
                                    }
                                />
                                <FilterSelect
                                    label="Semua voice"
                                    value={filters.voice}
                                    options={VOICE_OPTIONS}
                                    onChange={(voice) =>
                                        table.visit({ ...filters, voice })
                                    }
                                />
                            </>
                        )}
                    </div>

                    {summaries && (
                        <DataTable
                            columns={summaryColumns}
                            data={summaries.data}
                            getRowId={(row) => String(row.id)}
                            label="Daftar ringkasan"
                            isLoading={table.isLoading}
                            sorting={table.sorting}
                            onSortingChange={table.handleSortingChange}
                            pagination={table.pagination(summaries, pageSizes)}
                            empty={
                                <EmptyState
                                    icon={FileText}
                                    title="Tidak ada ringkasan"
                                    description="Ubah filter, atau buat ringkasan baru lewat tombol di atas."
                                />
                            }
                        />
                    )}

                    {books && (
                        <DataTable
                            columns={missingColumns}
                            data={books.data}
                            getRowId={(row) => String(row.id)}
                            label="Buku tanpa ringkasan"
                            isLoading={table.isLoading}
                            sorting={table.sorting}
                            onSortingChange={table.handleSortingChange}
                            pagination={table.pagination(books, pageSizes)}
                            empty={
                                <EmptyState
                                    icon={BookX}
                                    title="Semua buku sudah punya ringkasan"
                                    description="Buku baru tanpa ringkasan akan muncul di sini."
                                />
                            }
                        />
                    )}
                </section>
            </div>
        </>
    );
}
