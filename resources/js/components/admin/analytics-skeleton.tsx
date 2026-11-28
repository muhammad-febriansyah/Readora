import { Card, CardContent } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';

/**
 * Placeholder for an analytics report while its deferred data loads: a row of stat cards and two chart cards.
 */
export function AnalyticsSkeleton({ statCards = 4 }: { statCards?: number }) {
    return (
        <div
            className="flex flex-col gap-5"
            aria-label="Memuat laporan"
            aria-busy
        >
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {Array.from({ length: statCards }, (_, card) => (
                    <Card key={card} className="gap-0 py-0">
                        <CardContent className="flex items-start gap-4 p-5">
                            <Skeleton className="size-11 shrink-0 rounded-xl" />
                            <div className="flex flex-1 flex-col gap-2">
                                <Skeleton className="h-3.5 w-20" />
                                <Skeleton className="h-7 w-24" />
                                <Skeleton className="h-3 w-28" />
                            </div>
                        </CardContent>
                    </Card>
                ))}
            </div>
            <div className="grid gap-5 xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
                <Card className="gap-4 p-5">
                    <Skeleton className="h-5 w-40" />
                    <Skeleton className="h-64 w-full rounded-xl" />
                </Card>
                <Card className="gap-4 p-5">
                    <Skeleton className="h-5 w-28" />
                    <Skeleton className="h-64 w-full rounded-xl" />
                </Card>
            </div>
        </div>
    );
}
