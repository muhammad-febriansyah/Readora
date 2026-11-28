import { router } from '@inertiajs/react';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import type { AnalyticsPeriodOption } from '@/types';

type PeriodTabsProps = {
    url: string;
    value: string;
    options: AnalyticsPeriodOption[];
};

/** Switches the reporting period of an analytics page through the `period` query parameter. */
export function PeriodTabs({ url, value, options }: PeriodTabsProps) {
    return (
        <ToggleGroup
            type="single"
            value={value}
            onValueChange={(period) => {
                if (period && period !== value) {
                    router.get(url, { period }, { preserveScroll: true, preserveState: true, replace: true });
                }
            }}
            aria-label="Periode laporan"
            className="flex-wrap justify-start gap-2"
        >
            {options.map((option) => (
                <ToggleGroupItem
                    key={option.value}
                    value={option.value}
                    className="h-9 flex-none rounded-full! bg-card px-4 font-medium text-muted-foreground hover:bg-accent hover:text-accent-foreground data-[state=on]:bg-primary data-[state=on]:text-primary-foreground"
                >
                    {option.label}
                </ToggleGroupItem>
            ))}
        </ToggleGroup>
    );
}
