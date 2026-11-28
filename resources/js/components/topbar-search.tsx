import { router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { index as booksIndex } from '@/actions/App/Http/Controllers/Admin/BookController';
import { Input } from '@/components/ui/input';

export function TopbarSearch() {
    const [query, setQuery] = useState('');

    function handleSubmit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();

        const search = query.trim();

        if (search === '') {
            return;
        }

        router.get(booksIndex.url({ query: { search } }));
        setQuery('');
    }

    return (
        <form role="search" onSubmit={handleSubmit} className="relative w-full max-w-md min-w-0">
            <Search className="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
            <Input
                type="search"
                value={query}
                onChange={(event) => setQuery(event.target.value)}
                placeholder="Cari buku atau penulis…"
                aria-label="Cari buku atau penulis"
                className="h-10 rounded-full border-0 bg-background pl-10 shadow-none"
            />
        </form>
    );
}
