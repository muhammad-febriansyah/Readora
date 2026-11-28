import type { InertiaLinkProps } from '@inertiajs/react';
import { Link } from '@inertiajs/react';
import { BookOpen } from 'lucide-react';
import type { ReactNode } from 'react';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Skeleton } from '@/components/ui/skeleton';
import { cn } from '@/lib/utils';

const numberFormatter = new Intl.NumberFormat('id-ID');

/** Responsive columns shared by every book cover grid in the admin. */
export const COVER_GRID = 'grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 2xl:grid-cols-6';

/** Card frame with the primary border on hover; add a border color for the resting state. */
export const COVER_CARD = 'group/card flex flex-col gap-3 rounded-2xl border bg-background p-3 transition hover:border-primary hover:shadow-md hover:ring-1 hover:ring-primary';

/** White pill that sits on top of a cover image. */
export const COVER_PILL = 'inline-flex h-8 items-center gap-2 rounded-full bg-card/95 px-2.5 shadow-sm backdrop-blur';

/** A 2:3 book cover that links to the book, with room for overlays as children. */
export function CoverCardImage({ book, href, children }: { book: { title: string; cover_url: string | null }; href: NonNullable<InertiaLinkProps['href']>; children?: ReactNode }) {
    return (
        <div className="relative aspect-[2/3] w-full overflow-hidden rounded-xl bg-card shadow-sm ring-1 ring-black/5">
            <Link href={href} tabIndex={-1} aria-hidden className="block size-full">
                {book.cover_url ? (
                    <img src={book.cover_url} alt="" loading="lazy" decoding="async" className="size-full object-cover transition duration-300 group-hover/card:scale-[1.03]" />
                ) : (
                    <span className="flex size-full flex-col items-center justify-center gap-2 p-4 text-center">
                        <BookOpen className="size-6 text-muted-foreground" aria-hidden />
                        <span className="line-clamp-3 text-xs font-semibold text-muted-foreground">{book.title}</span>
                    </span>
                )}
            </Link>
            {children}
        </div>
    );
}

/** The running number of a card across pages. */
export function CoverCardNumber({ value }: { value: number }) {
    return <span className="text-xs font-semibold text-foreground tabular-nums">#{numberFormatter.format(value)}</span>;
}

/** Top-right slot on a cover for the three-dot menu. */
export function CoverCardMenu({ children }: { children: ReactNode }) {
    return <span className="absolute top-2 right-2 rounded-full bg-card/95 shadow-sm backdrop-blur [&_button]:size-8">{children}</span>;
}

/** Title and subtitle under the cover. */
export function CoverCardTitle({ href, title, subtitle }: { href: NonNullable<InertiaLinkProps['href']>; title: string; subtitle: ReactNode }) {
    return (
        <Link href={href} className="flex min-w-0 flex-col gap-0.5 px-0.5">
            <span className="line-clamp-2 text-sm leading-snug font-semibold group-hover/card:text-primary">{title}</span>
            <span className="line-clamp-1 text-xs text-muted-foreground">{subtitle}</span>
        </Link>
    );
}

export function CoverGridSkeleton({ count = 10 }: { count?: number }) {
    return (
        <ul className={COVER_GRID} aria-hidden>
            {Array.from({ length: count }, (_, index) => (
                <li key={index} className="grid gap-3 rounded-2xl bg-background p-3">
                    <Skeleton className="aspect-[2/3] w-full rounded-xl" />
                    <Skeleton className="h-4 w-4/5" />
                    <Skeleton className="h-3 w-1/2" />
                    <Skeleton className="h-5 w-2/3" />
                </li>
            ))}
        </ul>
    );
}

/** Sort picker for card grids, which have no column headers to click. */
export function GridSortSelect({ value, options, onChange, className }: { value: string; options: { value: string; label: string }[]; onChange: (value: string) => void; className?: string }) {
    return (
        <Select value={value} onValueChange={onChange}>
            <SelectTrigger className={cn('w-full', className)} aria-label="Urutkan">
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                {options.map((option) => (
                    <SelectItem key={option.value} value={option.value}>
                        {option.label}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}
