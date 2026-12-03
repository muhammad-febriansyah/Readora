import { Head, Link, router } from '@inertiajs/react';
import {
    AudioLines,
    BookX,
    FilePenLine,
    FileText,
    Pencil,
    Send,
    Sparkles,
    Trash2,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import { edit as editBook } from '@/actions/App/Http/Controllers/Admin/BookController';
import { show as setup } from '@/actions/App/Http/Controllers/Admin/BookSetupController';
import {
    destroy,
    index,
    publish,
} from '@/actions/App/Http/Controllers/Admin/SummaryLibraryController';
import { edit as editSummary } from '@/actions/App/Http/Controllers/Admin/SummaryTranslationController';
import { BookPickerDialog } from '@/components/admin/book-picker-dialog';
import { ConfirmDialog } from '@/components/admin/confirm-dialog';
import { ContentGuideDialog } from '@/components/admin/content-guide-dialog';
import {
    COVER_CARD,
    COVER_GRID,
    COVER_PILL,
    CoverCardImage,
    CoverCardMenu,
    CoverCardNumber,
    CoverGridSkeleton,
} from '@/components/admin/cover-card';
import { ListSearch } from '@/components/admin/list-search';
import { RowActions } from '@/components/admin/row-actions';
import { StatusBadge } from '@/components/admin/status-badge';
import { DataTablePager } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import { LocaleFlag } from '@/components/locale-flag';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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

function summaryHref(row: AdminSummaryLibraryRow) {
    return editSummary({
        book: row.book.id,
        summary: row.summary_id,
        locale: row.locale.value,
    });
}

function VoiceState({ row }: { row: AdminSummaryLibraryRow }) {
    if (row.audio_in_progress) {
        return (
            <span className="inline-flex items-center gap-1.5 text-xs text-muted-foreground">
                <Spinner className="size-3" />
                Voice diproses
            </span>
        );
    }

    if (!row.audio_status) {
        return (
            <span className="text-xs text-muted-foreground">
                Belum ada voice
            </span>
        );
    }

    return (
        <Badge
            variant={AUDIO_STATUS_TONES[row.audio_status] ?? 'neutral'}
            className="rounded-full"
        >
            <AudioLines aria-hidden />
            {AUDIO_STATUS_LABELS[row.audio_status]}
        </Badge>
    );
}

function DraftState({ row }: { row: AdminSummaryLibraryRow }) {
    if (row.draft?.is_running) {
        return (
            <span className="inline-flex items-center gap-1.5 text-xs font-medium text-primary">
                <Spinner className="size-3" />
                AI menulis
            </span>
        );
    }

    if (row.draft?.status === 'ready') {
        return (
            <span className="inline-flex items-center gap-1.5 text-xs font-medium text-primary">
                <Sparkles className="size-3" aria-hidden />
                Draf AI siap
            </span>
        );
    }

    if (row.draft?.status === 'failed') {
        return <span className="text-xs text-destructive">Draf AI gagal</span>;
    }

    return null;
}

function SummaryCard({
    row,
    number,
    isSelected,
    onSelectedChange,
    onPublish,
    onDelete,
}: {
    row: AdminSummaryLibraryRow;
    number: number;
    isSelected: boolean;
    onSelectedChange: (isSelected: boolean) => void;
    onPublish: () => void;
    onDelete: () => void;
}) {
    const label = `${row.book.title} ${row.duration_minutes} menit ${row.locale.label}`;

    return (
        <li
            className={cn(
                COVER_CARD,
                isSelected
                    ? 'border-primary ring-2 ring-primary/20'
                    : 'border-transparent',
            )}
        >
            <CoverCardImage book={row.book} href={summaryHref(row)}>
                <label
                    className={cn(
                        COVER_PILL,
                        'absolute top-2 left-2 cursor-pointer',
                    )}
                >
                    <Checkbox
                        checked={isSelected}
                        onCheckedChange={(value) =>
                            onSelectedChange(value === true)
                        }
                        aria-label={`Pilih ${label}`}
                        className="bg-card"
                    />
                    <CoverCardNumber value={number} />
                </label>
                <CoverCardMenu>
                    <RowActions
                        label={`Aksi ringkasan ${label}`}
                        actions={[
                            {
                                label: 'Buka editor',
                                icon: FilePenLine,
                                href: summaryHref(row),
                            },
                            {
                                label: 'Lihat buku',
                                icon: Pencil,
                                href: editBook(row.book.id),
                            },
                            {
                                label: 'Tambah versi lain',
                                icon: Sparkles,
                                href: setup(row.book.id),
                            },
                            row.status === 'draft' && {
                                label: 'Terbitkan',
                                icon: Send,
                                onSelect: onPublish,
                            },
                            {
                                label: 'Hapus',
                                icon: Trash2,
                                isDestructive: true,
                                confirm: {
                                    title: 'Hapus ringkasan ini?',
                                    description: `Ringkasan ${row.duration_minutes} menit bahasa ${row.locale.label} untuk "${row.book.title}" beserta bab dan voice-nya akan dihapus permanen.`,
                                    confirmLabel: 'Hapus',
                                    confirmIcon: Trash2,
                                    onConfirm: onDelete,
                                },
                            },
                        ]}
                    />
                </CoverCardMenu>
                <span
                    className={cn(
                        COVER_PILL,
                        'absolute bottom-2 left-2 h-7 text-xs font-semibold',
                    )}
                >
                    <LocaleFlag locale={row.locale.value} />
                    {row.duration_minutes} menit
                </span>
            </CoverCardImage>

            <Link
                href={summaryHref(row)}
                className="flex min-w-0 flex-col gap-0.5 px-0.5"
            >
                <span className="line-clamp-2 text-sm leading-snug font-semibold group-hover/card:text-primary">
                    {row.book.title}
                </span>
                <span className="line-clamp-1 text-xs text-muted-foreground">
                    {row.book.author ?? 'Tanpa penulis'}
                </span>
            </Link>

            <div className="flex flex-wrap items-center gap-1.5 px-0.5">
                <StatusBadge status={row.status} />
                <VoiceState row={row} />
                <DraftState row={row} />
            </div>

            <p className="mt-auto flex items-center justify-between gap-2 border-t border-border px-0.5 pt-2.5 text-xs text-muted-foreground">
                <span className="tabular-nums">
                    {numberFormatter.format(row.word_count)} kata
                </span>
                <span className="truncate">
                    {formatDateTime(row.updated_at)}
                </span>
            </p>
        </li>
    );
}

function MissingBookCard({
    row,
    number,
}: {
    row: AdminBookWithoutSummaryRow;
    number: number;
}) {
    return (
        <li className={cn(COVER_CARD, 'border-transparent')}>
            <CoverCardImage book={row} href={editBook(row.id)}>
                <span className={cn(COVER_PILL, 'absolute top-2 left-2')}>
                    <CoverCardNumber value={number} />
                </span>
                <CoverCardMenu>
                    <RowActions
                        label={`Aksi ${row.title}`}
                        actions={[
                            {
                                label: 'Buat ringkasan',
                                icon: Sparkles,
                                href: setup(row.id),
                            },
                            {
                                label: 'Edit buku',
                                icon: Pencil,
                                href: editBook(row.id),
                            },
                        ]}
                    />
                </CoverCardMenu>
                <span
                    className={cn(
                        COVER_PILL,
                        'absolute bottom-2 left-2 h-7 text-xs font-semibold',
                        row.ai_running && 'text-primary',
                    )}
                >
                    {row.ai_running ? (
                        <>
                            <Spinner className="size-3" />
                            AI menulis
                        </>
                    ) : (
                        BOOK_STATUS_LABELS[row.status]
                    )}
                </span>
            </CoverCardImage>

            <Link
                href={editBook(row.id)}
                className="flex min-w-0 flex-col gap-0.5 px-0.5"
            >
                <span className="line-clamp-2 text-sm leading-snug font-semibold group-hover/card:text-primary">
                    {row.title}
                </span>
                <span className="line-clamp-1 text-xs text-muted-foreground">
                    {row.author ?? 'Tanpa penulis'}
                </span>
            </Link>

            <div className="mt-auto">
                <Button
                    asChild
                    size="sm"
                    variant="outline"
                    className="h-9 w-full rounded-full bg-card shadow-none group-hover/card:border-primary group-hover/card:bg-primary group-hover/card:text-primary-foreground hover:bg-primary/90 hover:text-primary-foreground"
                >
                    <Link href={setup(row.id)}>
                        <Sparkles />
                        Buat ringkasan
                    </Link>
                </Button>
            </div>
        </li>
    );
}

const SORT_OPTIONS = [
    { value: 'updated_at:desc', label: 'Terbaru diubah' },
    { value: 'updated_at:asc', label: 'Terlama diubah' },
    { value: 'title:asc', label: 'Judul A–Z' },
    { value: 'title:desc', label: 'Judul Z–A' },
    { value: 'word_count:desc', label: 'Kata terbanyak' },
    { value: 'word_count:asc', label: 'Kata tersedikit' },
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
    const [selected, setSelected] = useState<Set<number>>(new Set());
    const [isDeleting, setIsDeleting] = useState(false);
    const [isPublishing, setIsPublishing] = useState(false);
    const pageIds = summaries?.data.map((row) => row.id) ?? [];
    const pageKey = pageIds.join(',');
    const allSelected =
        pageIds.length > 0 && pageIds.every((id) => selected.has(id));

    useEffect(() => {
        setSelected(new Set());
    }, [pageKey, filters.view]);

    const selectedDraftIds = (summaries?.data ?? [])
        .filter((row) => row.status === 'draft' && selected.has(row.id))
        .map((row) => row.id);

    function publishSummaries(ids: number[]): void {
        router.post(
            publish.url(),
            { ids },
            {
                preserveScroll: true,
                onStart: () => setIsPublishing(true),
                onSuccess: () => setSelected(new Set()),
                onFinish: () => setIsPublishing(false),
            },
        );
    }

    function deleteSummaries(ids: number[]): void {
        router.delete(destroy.url(), {
            data: { ids },
            preserveScroll: true,
            onStart: () => setIsDeleting(true),
            onSuccess: () => setSelected(new Set()),
            onFinish: () => setIsDeleting(false),
        });
    }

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
                        <>
                            <div className="flex flex-wrap items-center gap-3">
                                <label className="inline-flex h-10 cursor-pointer items-center gap-2.5 rounded-full bg-background px-4 text-sm font-medium">
                                    <Checkbox
                                        checked={
                                            allSelected
                                                ? true
                                                : selected.size > 0
                                                  ? 'indeterminate'
                                                  : false
                                        }
                                        onCheckedChange={(value) =>
                                            setSelected(
                                                value === true
                                                    ? new Set(pageIds)
                                                    : new Set(),
                                            )
                                        }
                                        disabled={pageIds.length === 0}
                                        aria-label="Pilih semua ringkasan di halaman ini"
                                    />
                                    {selected.size > 0
                                        ? `${numberFormatter.format(selected.size)} dipilih`
                                        : 'Pilih semua'}
                                </label>
                                {selected.size > 0 && (
                                    <>
                                        {selectedDraftIds.length > 0 && (
                                            <ConfirmDialog
                                                trigger={
                                                    <Button
                                                        type="button"
                                                        className="h-10 rounded-full px-4 shadow-none"
                                                        disabled={isPublishing}
                                                    >
                                                        {isPublishing ? (
                                                            <Spinner />
                                                        ) : (
                                                            <Send />
                                                        )}
                                                        Terbitkan{' '}
                                                        {numberFormatter.format(
                                                            selectedDraftIds.length,
                                                        )}{' '}
                                                        draft
                                                    </Button>
                                                }
                                                title={`Terbitkan ${numberFormatter.format(selectedDraftIds.length)} ringkasan?`}
                                                description="Ringkasan draft yang dipilih akan muncul di aplikasi. Ringkasan tanpa teks, atau tanpa voice yang siap saat voice diwajibkan, akan dilewati. Status buku tidak berubah; terbitkan bukunya dari halaman buku."
                                                confirmLabel="Terbitkan"
                                                confirmIcon={Send}
                                                confirmVariant="default"
                                                onConfirm={() =>
                                                    publishSummaries(
                                                        selectedDraftIds,
                                                    )
                                                }
                                            />
                                        )}
                                        <ConfirmDialog
                                            trigger={
                                                <Button
                                                    type="button"
                                                    variant="destructive"
                                                    className="h-10 rounded-full px-4 shadow-none"
                                                    disabled={isDeleting}
                                                >
                                                    {isDeleting ? (
                                                        <Spinner />
                                                    ) : (
                                                        <Trash2 />
                                                    )}
                                                    Hapus{' '}
                                                    {numberFormatter.format(
                                                        selected.size,
                                                    )}{' '}
                                                    ringkasan
                                                </Button>
                                            }
                                            title={`Hapus ${numberFormatter.format(selected.size)} ringkasan?`}
                                            description="Ringkasan yang dipilih beserta bab dan voice-nya akan dihapus permanen. Buku yang tidak lagi punya ringkasan terbit akan kembali menjadi draft."
                                            confirmLabel="Hapus"
                                            confirmIcon={Trash2}
                                            onConfirm={() =>
                                                deleteSummaries([...selected])
                                            }
                                        />
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            className="h-10 rounded-full"
                                            onClick={() =>
                                                setSelected(new Set())
                                            }
                                        >
                                            Batal pilih
                                        </Button>
                                    </>
                                )}
                                <div className="ml-auto w-full sm:w-52">
                                    <Select
                                        value={
                                            filters.sort
                                                ? `${filters.sort}:${filters.direction}`
                                                : 'updated_at:desc'
                                        }
                                        onValueChange={(value) => {
                                            const [sort, direction] =
                                                value.split(':');

                                            table.visit({
                                                ...filters,
                                                sort,
                                                direction:
                                                    direction as typeof filters.direction,
                                            });
                                        }}
                                    >
                                        <SelectTrigger
                                            className="w-full"
                                            aria-label="Urutkan"
                                        >
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {SORT_OPTIONS.map((option) => (
                                                <SelectItem
                                                    key={option.value}
                                                    value={option.value}
                                                >
                                                    {option.label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                            </div>

                            {table.isLoading && summaries.data.length === 0 ? (
                                <CoverGridSkeleton />
                            ) : summaries.data.length === 0 ? (
                                <EmptyState
                                    icon={FileText}
                                    title="Tidak ada ringkasan"
                                    description="Ubah filter, atau buat ringkasan baru lewat tombol di atas."
                                />
                            ) : (
                                <ul
                                    className={cn(
                                        COVER_GRID,
                                        table.isLoading &&
                                            'pointer-events-none opacity-60',
                                    )}
                                    aria-label="Daftar ringkasan"
                                    aria-busy={table.isLoading}
                                >
                                    {summaries.data.map((row, index) => (
                                        <SummaryCard
                                            key={row.id}
                                            row={row}
                                            number={
                                                (summaries.from ?? 1) + index
                                            }
                                            isSelected={selected.has(row.id)}
                                            onSelectedChange={(isSelected) =>
                                                setSelected((current) => {
                                                    const next = new Set(
                                                        current,
                                                    );

                                                    if (isSelected) {
                                                        next.add(row.id);
                                                    } else {
                                                        next.delete(row.id);
                                                    }

                                                    return next;
                                                })
                                            }
                                            onPublish={() =>
                                                publishSummaries([row.id])
                                            }
                                            onDelete={() =>
                                                deleteSummaries([row.id])
                                            }
                                        />
                                    ))}
                                </ul>
                            )}

                            <DataTablePager
                                pagination={table.pagination(
                                    summaries,
                                    pageSizes,
                                )}
                            />
                        </>
                    )}

                    {books && (
                        <>
                            {table.isLoading && books.data.length === 0 ? (
                                <CoverGridSkeleton />
                            ) : books.data.length === 0 ? (
                                <EmptyState
                                    icon={BookX}
                                    title="Semua buku sudah punya ringkasan"
                                    description="Buku baru tanpa ringkasan akan muncul di sini."
                                />
                            ) : (
                                <ul
                                    className={cn(
                                        COVER_GRID,
                                        table.isLoading &&
                                            'pointer-events-none opacity-60',
                                    )}
                                    aria-label="Buku tanpa ringkasan"
                                    aria-busy={table.isLoading}
                                >
                                    {books.data.map((row, index) => (
                                        <MissingBookCard
                                            key={row.id}
                                            row={row}
                                            number={(books.from ?? 1) + index}
                                        />
                                    ))}
                                </ul>
                            )}

                            <DataTablePager
                                pagination={table.pagination(books, pageSizes)}
                            />
                        </>
                    )}
                </section>
            </div>
        </>
    );
}
