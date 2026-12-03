import { router } from '@inertiajs/react';
import type { SortingState } from '@tanstack/react-table';
import { useEffect, useRef, useState } from 'react';
import type { DataTablePagination } from '@/components/data-table';
import type { Paginated } from '@/types';

const DEFAULT_PAGE_SIZE = 20;

export type ListFilters = {
    search: string | null;
    sort: string | null;
    direction: 'asc' | 'desc';
    per_page: number;
    [filter: string]: string | number | null;
};

function listUrl(baseUrl: string, filters: ListFilters, page?: number): string {
    const query = new URLSearchParams();

    Object.entries(filters).forEach(([key, value]) => {
        if (value === null || value === '' || key === 'direction' || key === 'per_page') {
            return;
        }

        query.set(key, String(value));
    });

    if (filters.sort) {
        query.set('direction', filters.direction);
    }

    if (filters.per_page !== DEFAULT_PAGE_SIZE) {
        query.set('per_page', String(filters.per_page));
    }

    if (page && page > 1) {
        query.set('page', String(page));
    }

    const queryString = query.toString();

    return queryString ? `${baseUrl}?${queryString}` : baseUrl;
}

export type ListTableOptions = {
    /** Props to reload on search, sort, filter, and page changes. Leave empty to reload every prop. */
    only?: string[];
};

export function useListTable<TFilters extends ListFilters>(baseUrl: string, filters: TFilters, { only }: ListTableOptions = {}) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [isLoading, setIsLoading] = useState(false);
    const searchTimeout = useRef<ReturnType<typeof setTimeout> | null>(null);
    const latestVisit = useRef(0);
    const sorting: SortingState = filters.sort ? [{ id: filters.sort, desc: filters.direction === 'desc' }] : [];

    useEffect(() => {
        return () => {
            if (searchTimeout.current) {
                clearTimeout(searchTimeout.current);
            }
        };
    }, []);

    function visit(nextFilters: TFilters, page?: number): void {
        latestVisit.current += 1;
        const visitId = latestVisit.current;

        router.get(listUrl(baseUrl, nextFilters, page), {}, {
            ...(only ? { only } : {}),
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onStart: () => setIsLoading(true),
            onFinish: () => {
                if (visitId === latestVisit.current) {
                    setIsLoading(false);
                }
            },
        });
    }

    function handleSearch(value: string): void {
        setSearch(value);

        if (searchTimeout.current) {
            clearTimeout(searchTimeout.current);
        }

        searchTimeout.current = setTimeout(() => visit({ ...filters, search: value.trim() || null }), 300);
    }

    function handleSortingChange(nextSorting: SortingState): void {
        const [nextSort] = nextSorting;

        visit({ ...filters, sort: nextSort?.id ?? null, direction: nextSort?.desc ? 'desc' : 'asc' });
    }

    function pagination<TRow>(rows: Paginated<TRow>, pageSizes: number[]): DataTablePagination {
        return {
            currentPage: rows.current_page,
            lastPage: rows.last_page,
            perPage: rows.per_page,
            total: rows.total,
            from: rows.from,
            to: rows.to,
            pageSizes,
            pageUrl: (page) => listUrl(baseUrl, filters, page),
            onPageChange: (page) => visit(filters, page),
            onPageSizeChange: (pageSize) => visit({ ...filters, per_page: pageSize }),
        };
    }

    return { search, isLoading, sorting, visit, handleSearch, handleSortingChange, pagination };
}
