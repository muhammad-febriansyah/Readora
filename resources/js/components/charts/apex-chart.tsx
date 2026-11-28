import type { Props as ApexChartProps } from 'react-apexcharts';
import { lazy, Suspense } from 'react';
import { Skeleton } from '@/components/ui/skeleton';

/** ApexCharts touches `window`, so it is loaded only in the browser and only on pages that draw a chart. */
const ReactApexChart = lazy(() => import('react-apexcharts'));

type ApexChartWrapperProps = ApexChartProps & { height: number; label: string };

export function ApexChart({ height, label, ...props }: ApexChartWrapperProps) {
    return (
        <div role="img" aria-label={label} style={{ minHeight: height }}>
            <Suspense fallback={<Skeleton className="w-full rounded-xl" style={{ height }} />}>
                <ReactApexChart height={height} {...props} />
            </Suspense>
        </div>
    );
}

/**
 * Colors and font shared by every admin chart. ApexCharts derives shades from hex colors, so only a hex
 * brand color is taken from the theme; neutral tones are fixed hex values matching the light theme.
 */
export function chartTheme(): { primary: string; muted: string; border: string; font: string } {
    const fallback = { primary: '#016040', muted: '#737373', border: '#e5e5e5', font: 'Poppins, sans-serif' };

    if (typeof window === 'undefined') {
        return fallback;
    }

    const primary = getComputedStyle(document.documentElement).getPropertyValue('--primary').trim();

    return { ...fallback, primary: /^#[0-9a-f]{3,8}$/i.test(primary) ? primary : fallback.primary };
}
