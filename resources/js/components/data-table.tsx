import { flexRender, getCoreRowModel, useReactTable } from '@tanstack/react-table';
import type { Column, ColumnDef, RowData, SortingState } from '@tanstack/react-table';
import { ArrowDown, ArrowUp, ChevronsUpDown } from 'lucide-react';
import type { MouseEvent, ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import {
    Pagination,
    PaginationContent,
    PaginationEllipsis,
    PaginationItem,
    PaginationLink,
    PaginationNext,
    PaginationPrevious,
} from '@/components/ui/pagination';
import { Select, SelectContent, SelectGroup, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Skeleton } from '@/components/ui/skeleton';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { cn } from '@/lib/utils';

declare module '@tanstack/react-table' {
    // eslint-disable-next-line @typescript-eslint/no-unused-vars
    interface ColumnMeta<TData extends RowData, TValue> {
        headerClassName?: string;
        cellClassName?: string;
    }
}

export type DataTablePagination = {
    currentPage: number;
    lastPage: number;
    perPage: number;
    total: number;
    from: number | null;
    to: number | null;
    pageSizes: number[];
    pageUrl: (page: number) => string;
    onPageChange: (page: number) => void;
    onPageSizeChange: (pageSize: number) => void;
};

type DataTableProps<TData> = {
    columns: ColumnDef<TData>[];
    data: TData[];
    getRowId: (row: TData) => string;
    label: string;
    empty: ReactNode;
    isLoading?: boolean;
    skeletonRows?: number;
    sorting?: SortingState;
    onSortingChange?: (sorting: SortingState) => void;
    pagination?: DataTablePagination;
    rowClassName?: string;
};

const ACTIONS_COLUMN_ID = 'actions';
const coreRowModel = getCoreRowModel();
const numberFormatter = new Intl.NumberFormat('id-ID');

function ariaSort(direction: false | 'asc' | 'desc'): 'ascending' | 'descending' | 'none' {
    if (direction === 'asc') {
        return 'ascending';
    }

    return direction === 'desc' ? 'descending' : 'none';
}

/** Page numbers around the current page, with ellipses for the gaps. */
export function visiblePages(currentPage: number, lastPage: number): (number | 'ellipsis')[] {
    const pages = [...new Set([1, currentPage - 1, currentPage, currentPage + 1, lastPage])]
        .filter((page) => page >= 1 && page <= lastPage)
        .sort((first, second) => first - second);

    return pages.flatMap((page, index) => (index > 0 && page - pages[index - 1] > 1 ? ['ellipsis' as const, page] : [page]));
}

function SortableHeader<TData>({ column, title }: { column: Column<TData>; title: string }) {
    const direction = column.getIsSorted();

    return (
        <Button type="button" variant="ghost" size="sm" onClick={column.getToggleSortingHandler()} className="-ml-2 h-8 gap-1.5 px-2 text-xs font-medium text-muted-foreground hover:bg-accent hover:text-accent-foreground">
            {title}
            {direction === 'asc' ? <ArrowUp /> : direction === 'desc' ? <ArrowDown /> : <ChevronsUpDown />}
        </Button>
    );
}

/** Page summary, page size, and page links, shared by tables and card grids. */
export function DataTablePager({ pagination }: { pagination: DataTablePagination }) {
    const { currentPage, lastPage, perPage, total, from, to, pageSizes, pageUrl, onPageChange, onPageSizeChange } = pagination;
    const isFirstPage = currentPage <= 1;
    const isLastPage = currentPage >= lastPage;

    function goToPage(event: MouseEvent<HTMLAnchorElement>, page: number): void {
        event.preventDefault();
        onPageChange(page);
    }

    return (
        <div className="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <p className="text-sm text-muted-foreground tabular-nums">
                {total === 0 ? 'Tidak ada data' : `Menampilkan ${numberFormatter.format(from ?? 0)}-${numberFormatter.format(to ?? 0)} dari ${numberFormatter.format(total)}`}
            </p>

            <div className="flex flex-wrap items-center gap-3">
                <div className="flex items-center gap-2">
                    <span className="text-sm whitespace-nowrap text-muted-foreground">Per halaman</span>
                    <Select value={String(perPage)} onValueChange={(value) => onPageSizeChange(Number(value))}>
                        <SelectTrigger aria-label="Jumlah baris per halaman" className="h-9! w-20">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent position="popper" side="top" align="end" className="min-w-20">
                            <SelectGroup>
                                {pageSizes.map((pageSize) => (
                                    <SelectItem key={pageSize} value={String(pageSize)}>
                                        {pageSize}
                                    </SelectItem>
                                ))}
                            </SelectGroup>
                        </SelectContent>
                    </Select>
                </div>

                {lastPage > 1 && (
                    <Pagination className="mx-0 w-auto">
                        <PaginationContent>
                            <PaginationItem>
                                <PaginationPrevious
                                    href={pageUrl(Math.max(1, currentPage - 1))}
                                    aria-disabled={isFirstPage}
                                    tabIndex={isFirstPage ? -1 : undefined}
                                    className={cn(isFirstPage && 'pointer-events-none opacity-50')}
                                    onClick={(event) => goToPage(event, currentPage - 1)}
                                />
                            </PaginationItem>
                            {visiblePages(currentPage, lastPage).map((page, index) => (
                                <PaginationItem key={page === 'ellipsis' ? `ellipsis-${index}` : page} className="hidden sm:list-item">
                                    {page === 'ellipsis' ? (
                                        <PaginationEllipsis />
                                    ) : (
                                        <PaginationLink href={pageUrl(page)} isActive={page === currentPage} aria-label={`Halaman ${page}`} onClick={(event) => goToPage(event, page)}>
                                            {numberFormatter.format(page)}
                                        </PaginationLink>
                                    )}
                                </PaginationItem>
                            ))}
                            <PaginationItem className="px-1 text-sm text-muted-foreground tabular-nums sm:hidden">
                                {currentPage} / {lastPage}
                            </PaginationItem>
                            <PaginationItem>
                                <PaginationNext
                                    href={pageUrl(Math.min(lastPage, currentPage + 1))}
                                    aria-disabled={isLastPage}
                                    tabIndex={isLastPage ? -1 : undefined}
                                    className={cn(isLastPage && 'pointer-events-none opacity-50')}
                                    onClick={(event) => goToPage(event, currentPage + 1)}
                                />
                            </PaginationItem>
                        </PaginationContent>
                    </Pagination>
                )}
            </div>
        </div>
    );
}

export function DataTable<TData>({ columns, data, getRowId, label, empty, isLoading = false, skeletonRows = 5, sorting = [], onSortingChange, pagination, rowClassName }: DataTableProps<TData>) {
    'use no memo';

    const table = useReactTable({
        data,
        columns,
        getRowId,
        state: { sorting },
        onSortingChange: (updater) => onSortingChange?.(typeof updater === 'function' ? updater(sorting) : updater),
        getCoreRowModel: coreRowModel,
        defaultColumn: { enableSorting: false },
        enableMultiSort: false,
        manualSorting: true,
        manualPagination: true,
        sortDescFirst: false,
    });
    const leafColumns = table.getVisibleLeafColumns();
    const rows = table.getRowModel().rows;

    return (
        <div className="flex min-w-0 flex-col gap-4">
            <div className="min-w-0 overflow-hidden rounded-xl">
                <Table aria-label={label} aria-busy={isLoading}>
                    <TableHeader className="bg-background [&_tr]:border-0">
                        {table.getHeaderGroups().map((headerGroup) => (
                            <TableRow key={headerGroup.id} className="hover:bg-transparent">
                                {headerGroup.headers.map((header) => {
                                    const canSort = header.column.getCanSort();

                                    return (
                                        <TableHead
                                            key={header.id}
                                            aria-sort={canSort ? ariaSort(header.column.getIsSorted()) : undefined}
                                            className={cn('h-11 px-3 text-xs font-medium text-muted-foreground', header.column.id === ACTIONS_COLUMN_ID && 'sticky right-0 z-10 bg-background', header.column.columnDef.meta?.headerClassName)}
                                        >
                                            {header.isPlaceholder ? null : canSort ? (
                                                <SortableHeader column={header.column} title={String(header.column.columnDef.header)} />
                                            ) : (
                                                flexRender(header.column.columnDef.header, header.getContext())
                                            )}
                                        </TableHead>
                                    );
                                })}
                            </TableRow>
                        ))}
                    </TableHeader>
                    <TableBody>
                        {isLoading ? (
                            Array.from({ length: skeletonRows }, (_, rowIndex) => (
                                <TableRow key={rowIndex} className="hover:bg-transparent">
                                    {leafColumns.map((column) => (
                                        <TableCell key={column.id} className={cn('px-3 py-3', column.id === ACTIONS_COLUMN_ID && 'sticky right-0 z-10 bg-card', column.columnDef.meta?.cellClassName)}>
                                            <Skeleton className="h-5 w-full max-w-40 min-w-8" />
                                        </TableCell>
                                    ))}
                                </TableRow>
                            ))
                        ) : rows.length === 0 ? (
                            <TableRow className="hover:bg-transparent">
                                <TableCell colSpan={leafColumns.length} className="px-0 pt-3 pb-0 whitespace-normal">
                                    {empty}
                                </TableCell>
                            </TableRow>
                        ) : (
                            rows.map((row) => (
                                <TableRow key={row.id} className={cn('group/row hover:bg-background/70', rowClassName)}>
                                    {row.getVisibleCells().map((cell) => (
                                        <TableCell
                                            key={cell.id}
                                            className={cn('px-3 py-2.5', cell.column.id === ACTIONS_COLUMN_ID && 'sticky right-0 z-10 bg-card', cell.column.id === ACTIONS_COLUMN_ID && !rowClassName && 'group-hover/row:bg-background', cell.column.columnDef.meta?.cellClassName)}
                                        >
                                            {flexRender(cell.column.columnDef.cell, cell.getContext())}
                                        </TableCell>
                                    ))}
                                </TableRow>
                            ))
                        )}
                    </TableBody>
                </Table>
            </div>

            {pagination && <DataTablePager pagination={pagination} />}
        </div>
    );
}
