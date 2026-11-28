import { useHttp } from '@inertiajs/react';
import { ArrowDown, ArrowUp, Plus, Search, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { lookup } from '@/actions/App/Http/Controllers/Admin/BookController';
import { Button } from '@/components/ui/button';
import { FieldDescription, FieldError } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import type { AdminRelatedBook } from '@/types';

type LookupBook = AdminRelatedBook & { status: 'draft' | 'published' };

type RelatedBooksFieldProps = {
    bookId?: number;
    value: AdminRelatedBook[];
    max: number;
    error?: string;
};

const SEARCH_DELAY_MS = 300;

export function RelatedBooksField({ bookId, value, max, error }: RelatedBooksFieldProps) {
    const [selected, setSelected] = useState<AdminRelatedBook[]>(value);
    const [search, setSearch] = useState('');
    const [results, setResults] = useState<LookupBook[]>([]);
    const [isOpen, setIsOpen] = useState(false);
    const http = useHttp<Record<string, never>, { data: LookupBook[] }>({});
    const container = useRef<HTMLDivElement>(null);
    const isFull = selected.length >= max;

    useEffect(() => {
        if (!isOpen) {
            return;
        }

        const exclude = [...selected.map((book) => book.id), ...(bookId ? [bookId] : [])];
        const timer = window.setTimeout(() => {
            http.submit(lookup({ query: { search: search.trim() || undefined, exclude } }))
                .then((response) => setResults(response.data))
                .catch(() => setResults([]));
        }, SEARCH_DELAY_MS);

        return () => window.clearTimeout(timer);
        // `http` is a new object on every render; the search only depends on these values.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search, selected, bookId, isOpen]);

    useEffect(() => {
        const close = (event: MouseEvent) => {
            if (!container.current?.contains(event.target as Node)) {
                setIsOpen(false);
            }
        };

        document.addEventListener('mousedown', close);

        return () => document.removeEventListener('mousedown', close);
    }, []);

    const add = (book: LookupBook) => {
        setSelected((current) => (current.length >= max || current.some((item) => item.id === book.id) ? current : [...current, { id: book.id, title: book.title, author: book.author }]));
        setSearch('');
        setIsOpen(false);
    };

    const move = (index: number, offset: -1 | 1) => {
        setSelected((current) => {
            const target = index + offset;

            if (target < 0 || target >= current.length) {
                return current;
            }

            const next = [...current];
            [next[index], next[target]] = [next[target], next[index]];

            return next;
        });
    };

    return (
        <div className="grid gap-3" ref={container}>
            {selected.map((book) => (
                <input key={book.id} type="hidden" name="related_book_ids[]" value={book.id} />
            ))}

            {selected.length > 0 && (
                <ol aria-label="Buku terkait terpilih" className="grid gap-2">
                    {selected.map((book, index) => (
                        <li key={book.id} className="flex items-center gap-2 rounded-xl bg-background px-3 py-2">
                            <span className="w-5 shrink-0 text-xs font-semibold text-muted-foreground">{index + 1}</span>
                            <span className="min-w-0 flex-1">
                                <span className="block truncate text-sm font-medium">{book.title}</span>
                                {book.author && <span className="block truncate text-xs text-muted-foreground">{book.author}</span>}
                            </span>
                            <Button type="button" variant="ghost" size="icon" className="size-8" aria-label={`Naikkan ${book.title}`} disabled={index === 0} onClick={() => move(index, -1)}>
                                <ArrowUp className="size-4" />
                            </Button>
                            <Button type="button" variant="ghost" size="icon" className="size-8" aria-label={`Turunkan ${book.title}`} disabled={index === selected.length - 1} onClick={() => move(index, 1)}>
                                <ArrowDown className="size-4" />
                            </Button>
                            <Button type="button" variant="ghost" size="icon" className="size-8 text-destructive hover:bg-destructive/10 hover:text-destructive" aria-label={`Hapus ${book.title}`} onClick={() => setSelected((current) => current.filter((item) => item.id !== book.id))}>
                                <X className="size-4" />
                            </Button>
                        </li>
                    ))}
                </ol>
            )}

            <div className="relative">
                <Search className="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-muted-foreground" aria-hidden />
                <Input
                    type="search"
                    value={search}
                    onChange={(event) => {
                        setSearch(event.target.value);
                        setIsOpen(true);
                    }}
                    onFocus={() => setIsOpen(true)}
                    onKeyDown={(event) => {
                        if (event.key === 'Enter') {
                            event.preventDefault();
                        }

                        if (event.key === 'Escape') {
                            setIsOpen(false);
                        }
                    }}
                    disabled={isFull}
                    placeholder={isFull ? `Maksimal ${max} buku` : 'Cari judul atau penulis'}
                    aria-label="Cari buku terkait"
                    aria-expanded={isOpen}
                    aria-controls="related-book-results"
                    className="h-11 pl-10"
                />
                {http.processing && <Spinner className="absolute top-1/2 right-3.5 -translate-y-1/2 text-muted-foreground" />}

                {isOpen && !isFull && (
                    <ul id="related-book-results" role="listbox" className="absolute inset-x-0 top-full z-20 mt-2 max-h-72 overflow-y-auto rounded-2xl border bg-popover p-1.5 shadow-md">
                        {results.length === 0 ? (
                            <li className="px-3 py-2 text-sm text-muted-foreground">{http.processing ? 'Mencari…' : 'Tidak ada buku yang cocok.'}</li>
                        ) : (
                            results.map((book) => (
                                <li key={book.id} role="option" aria-selected={false}>
                                    <button type="button" onClick={() => add(book)} className="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left hover:bg-accent focus-visible:bg-accent focus-visible:outline-none">
                                        <Plus className="size-4 shrink-0 text-muted-foreground" aria-hidden />
                                        <span className="min-w-0 flex-1">
                                            <span className="block truncate text-sm font-medium">{book.title}</span>
                                            <span className="block truncate text-xs text-muted-foreground">
                                                {book.author ?? 'Tanpa penulis'}
                                                {book.status === 'draft' && ' · Draft'}
                                            </span>
                                        </span>
                                    </button>
                                </li>
                            ))
                        )}
                    </ul>
                )}
            </div>

            <FieldDescription className="text-xs leading-relaxed">
                Tampil berurutan di aplikasi, maksimal {max} buku. Sisa slot otomatis diisi buku populer dari kategori yang sama. Buku draft tidak ditampilkan.
            </FieldDescription>
            <FieldError>{error}</FieldError>
        </div>
    );
}
