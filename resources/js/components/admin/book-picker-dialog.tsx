import { router, useHttp } from '@inertiajs/react';
import { BookOpen, ChevronLeft, ChevronRight, FileText, MoreHorizontal, Plus, Search } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { lookup } from '@/actions/App/Http/Controllers/Admin/BookController';
import { show as setup } from '@/actions/App/Http/Controllers/Admin/BookSetupController';
import { StatusBadge } from '@/components/admin/status-badge';
import { visiblePages } from '@/components/data-table';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Skeleton } from '@/components/ui/skeleton';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';

type LookupBook = {
    id: number;
    title: string;
    author: string | null;
    status: 'draft' | 'published';
    cover_url: string | null;
    category: string | null;
    summaries_count: number;
};

const SEARCH_DELAY_MS = 300;
const PLACEHOLDER_CARDS = 10;

function BookCard({ book }: { book: LookupBook }) {
    return (
        <button
            type="button"
            onClick={() => router.visit(setup(book.id))}
            className="group flex h-full flex-col gap-3 rounded-2xl bg-background p-3 text-left ring-1 ring-transparent transition hover:bg-card hover:shadow-md hover:ring-primary/30 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        >
            <span className="relative block aspect-[2/3] w-full overflow-hidden rounded-xl bg-card shadow-sm ring-1 ring-black/5">
                {book.cover_url ? (
                    <img src={book.cover_url} alt="" loading="lazy" className="size-full object-cover transition duration-300 group-hover:scale-[1.03]" />
                ) : (
                    <span className="flex size-full flex-col items-center justify-center gap-2 p-3 text-center">
                        <BookOpen className="size-6 text-muted-foreground" aria-hidden />
                        <span className="line-clamp-3 text-xs font-semibold text-muted-foreground">{book.title}</span>
                    </span>
                )}
                <span className="absolute inset-x-2 bottom-2 flex justify-center opacity-0 transition group-hover:opacity-100 group-focus-visible:opacity-100">
                    <span className="inline-flex items-center gap-1 rounded-full bg-primary px-3 py-1 text-xs font-semibold text-primary-foreground shadow">
                        <Plus className="size-3.5" aria-hidden />
                        Pilih
                    </span>
                </span>
            </span>
            <span className="flex min-w-0 flex-1 flex-col gap-1">
                <span className="line-clamp-2 text-sm leading-snug font-semibold">{book.title}</span>
                <span className="line-clamp-1 text-xs text-muted-foreground">{book.author ?? 'Tanpa penulis'}</span>
                {book.category && <span className="line-clamp-1 text-xs text-muted-foreground">{book.category}</span>}
            </span>
            <span className="flex flex-wrap items-center gap-1.5">
                <StatusBadge status={book.status} />
                <span className="inline-flex items-center gap-1 text-xs text-muted-foreground">
                    <FileText className="size-3" aria-hidden />
                    {book.summaries_count > 0 ? `${book.summaries_count} ringkasan` : 'Belum ada ringkasan'}
                </span>
            </span>
        </button>
    );
}

type LookupResponse = { data: LookupBook[]; meta: { total: number; current_page: number; last_page: number; from: number | null; to: number | null } };

type PickerFilters = { category: string; status: string; summaries: string };

const ALL = 'all';
const EMPTY_FILTERS: PickerFilters = { category: ALL, status: ALL, summaries: ALL };
const numberFormatter = new Intl.NumberFormat('id-ID');

function FilterSelect({ label, value, options, onChange }: { label: string; value: string; options: { value: string; label: string }[]; onChange: (value: string) => void }) {
    return (
        <Select value={value} onValueChange={onChange}>
            <SelectTrigger className="h-11 w-full" aria-label={label}>
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                <SelectItem value={ALL}>{label}</SelectItem>
                {options.map((option) => (
                    <SelectItem key={option.value} value={option.value}>
                        {option.label}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}

function PickerPager({ currentPage, lastPage, isDisabled, onPageChange }: { currentPage: number; lastPage: number; isDisabled: boolean; onPageChange: (page: number) => void }) {
    return (
        <nav aria-label="Paginasi buku" className="flex items-center gap-1">
            <Button type="button" variant="ghost" className="gap-1 px-2.5 shadow-none" disabled={isDisabled || currentPage <= 1} onClick={() => onPageChange(currentPage - 1)} aria-label="Halaman sebelumnya">
                <ChevronLeft />
                <span className="hidden lg:inline">Sebelumnya</span>
            </Button>
            {visiblePages(currentPage, lastPage).map((page, index) =>
                page === 'ellipsis' ? (
                    <span key={`ellipsis-${index}`} aria-hidden className="hidden size-9 items-center justify-center text-muted-foreground sm:flex">
                        <MoreHorizontal className="size-4" />
                    </span>
                ) : (
                    <Button
                        key={page}
                        type="button"
                        size="icon"
                        variant={page === currentPage ? 'default' : 'ghost'}
                        className="hidden shadow-none tabular-nums sm:inline-flex"
                        disabled={isDisabled && page !== currentPage}
                        aria-current={page === currentPage ? 'page' : undefined}
                        aria-label={`Halaman ${page}`}
                        onClick={() => page !== currentPage && onPageChange(page)}
                    >
                        {numberFormatter.format(page)}
                    </Button>
                ),
            )}
            <span className="px-1 text-sm text-muted-foreground tabular-nums sm:hidden">
                {currentPage} / {lastPage}
            </span>
            <Button type="button" variant="ghost" className="gap-1 px-2.5 shadow-none" disabled={isDisabled || currentPage >= lastPage} onClick={() => onPageChange(currentPage + 1)} aria-label="Halaman berikutnya">
                <span className="hidden lg:inline">Berikutnya</span>
                <ChevronRight />
            </Button>
        </nav>
    );
}

/** Picks a book from a cover grid, then opens its summary setup step. */
export function BookPickerDialog({ categories }: { categories: { value: string; label: string }[] }) {
    const [isOpen, setIsOpen] = useState(false);
    const [search, setSearch] = useState('');
    const [filters, setFilters] = useState<PickerFilters>(EMPTY_FILTERS);
    const [debouncedSearch, setDebouncedSearch] = useState('');
    const [page, setPage] = useState(1);
    const [results, setResults] = useState<LookupBook[] | null>(null);
    const [meta, setMeta] = useState<LookupResponse['meta'] | null>(null);
    const http = useHttp<Record<string, never>, LookupResponse>({});
    const scrollArea = useRef<HTMLDivElement>(null);
    const requestId = useRef(0);

    useEffect(() => {
        const timer = window.setTimeout(() => {
            setDebouncedSearch(search.trim());
            setPage(1);
        }, SEARCH_DELAY_MS);

        return () => window.clearTimeout(timer);
    }, [search]);

    useEffect(() => {
        if (!isOpen) {
            return;
        }

        const currentRequest = ++requestId.current;

        http.submit(
            lookup({
                query: {
                    search: debouncedSearch || undefined,
                    category: filters.category === ALL ? undefined : filters.category,
                    status: filters.status === ALL ? undefined : filters.status,
                    summaries: filters.summaries === ALL ? undefined : filters.summaries,
                    page,
                },
            }),
        )
            .then((response) => {
                if (currentRequest === requestId.current) {
                    setResults(response.data);
                    setMeta(response.meta);
                    scrollArea.current?.scrollTo({ top: 0 });
                }
            })
            .catch(() => currentRequest === requestId.current && setResults([]));
        // `http` changes on every render; the lookup only depends on these values.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [debouncedSearch, filters, page, isOpen]);

    const updateFilter = (key: keyof PickerFilters, value: string) => {
        setFilters((current) => ({ ...current, [key]: value }));
        setPage(1);
    };

    const resetFilters = () => {
        setSearch('');
        setDebouncedSearch('');
        setFilters(EMPTY_FILTERS);
        setPage(1);
    };

    const hasActiveFilters = filters.category !== ALL || filters.status !== ALL || filters.summaries !== ALL || search.trim() !== '';
    const isRefreshing = http.processing && results !== null;

    return (
        <Dialog
            open={isOpen}
            onOpenChange={(open) => {
                setIsOpen(open);

                if (!open) {
                    resetFilters();
                    setResults(null);
                    setMeta(null);
                }
            }}
        >
            <DialogTrigger asChild>
                <Button className="h-11 rounded-full px-5 font-semibold shadow-none">
                    <Plus />
                    Buat ringkasan
                </Button>
            </DialogTrigger>
            <DialogContent className="flex h-[min(92vh,880px)] flex-col gap-0 overflow-hidden p-0 sm:max-w-6xl">
                <div className="grid gap-4 border-b border-border p-6 pb-5">
                    <div>
                        <DialogTitle className="text-lg">Buat ringkasan untuk buku apa?</DialogTitle>
                        <DialogDescription className="mt-1">Pilih buku, lalu tentukan durasi, bahasa, dan cara membuatnya (manual atau AI).</DialogDescription>
                    </div>
                    <div className="grid gap-3 lg:grid-cols-[minmax(0,1fr)_200px_160px_200px]">
                        <div className="relative">
                            <Search className="pointer-events-none absolute top-1/2 left-4 size-4 -translate-y-1/2 text-muted-foreground" aria-hidden />
                            <Input type="search" value={search} onChange={(event) => setSearch(event.target.value)} placeholder="Cari judul atau penulis" aria-label="Cari buku" autoFocus className="h-11 pl-11" />
                            {http.processing && <Spinner className="absolute top-1/2 right-4 -translate-y-1/2 text-muted-foreground" />}
                        </div>
                        <FilterSelect label="Semua kategori" value={filters.category} options={categories} onChange={(category) => updateFilter('category', category)} />
                        <FilterSelect
                            label="Semua status"
                            value={filters.status}
                            options={[
                                { value: 'draft', label: 'Draft' },
                                { value: 'published', label: 'Terbit' },
                            ]}
                            onChange={(status) => updateFilter('status', status)}
                        />
                        <FilterSelect
                            label="Semua ringkasan"
                            value={filters.summaries}
                            options={[
                                { value: 'none', label: 'Belum ada ringkasan' },
                                { value: 'some', label: 'Sudah ada ringkasan' },
                            ]}
                            onChange={(summaries) => updateFilter('summaries', summaries)}
                        />
                    </div>
                    <div className="flex items-center justify-between gap-3 text-sm">
                        <span className="text-muted-foreground">
                            {meta === null ? 'Memuat buku…' : `${numberFormatter.format(meta.total)} buku${hasActiveFilters ? ' cocok' : ''}`}
                        </span>
                        {hasActiveFilters && (
                            <Button type="button" variant="ghost" size="sm" onClick={resetFilters}>
                                Reset filter
                            </Button>
                        )}
                    </div>
                </div>

                <div ref={scrollArea} className="min-h-0 flex-1 overflow-y-auto p-6" aria-live="polite" aria-busy={http.processing}>
                    {results === null ? (
                        <div className="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
                            {Array.from({ length: PLACEHOLDER_CARDS }, (_, index) => (
                                <div key={index} className="grid gap-3 rounded-2xl bg-background p-3">
                                    <Skeleton className="aspect-[2/3] w-full rounded-xl" />
                                    <Skeleton className="h-4 w-4/5" />
                                    <Skeleton className="h-3 w-1/2" />
                                </div>
                            ))}
                        </div>
                    ) : results.length === 0 ? (
                        <div className="flex h-full flex-col items-center justify-center gap-2 py-16 text-center">
                            <span className="flex size-12 items-center justify-center rounded-full bg-background text-muted-foreground">
                                <BookOpen className="size-5" aria-hidden />
                            </span>
                            <p className="font-semibold">Tidak ada buku yang cocok</p>
                            <p className="text-sm text-muted-foreground">Ubah kata kunci atau filter, atau tambahkan bukunya dulu di menu Buku.</p>
                        </div>
                    ) : (
                        <ul className={cn('grid grid-cols-2 gap-4 transition-opacity sm:grid-cols-3 lg:grid-cols-5', isRefreshing && 'pointer-events-none opacity-50')} aria-label="Daftar buku">
                            {results.map((book) => (
                                <li key={book.id}>
                                    <BookCard book={book} />
                                </li>
                            ))}
                        </ul>
                    )}
                </div>

                {meta !== null && meta.total > 0 && (
                    <div className="flex flex-col gap-3 border-t border-border px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <p className="text-sm text-muted-foreground tabular-nums">
                            Menampilkan {numberFormatter.format(meta.from ?? 0)}–{numberFormatter.format(meta.to ?? 0)} dari {numberFormatter.format(meta.total)} buku
                        </p>
                        {meta.last_page > 1 && <PickerPager currentPage={page} lastPage={meta.last_page} isDisabled={http.processing} onPageChange={setPage} />}
                    </div>
                )}
            </DialogContent>
        </Dialog>
    );
}
