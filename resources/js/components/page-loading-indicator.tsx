import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { Spinner } from '@/components/ui/spinner';

/**
 * How long a visit may take before the spinner appears, so quick visits never flash it.
 */
const SHOW_AFTER_MS = 250;

/**
 * A centered spinner, like a small dialog, while Inertia loads another page. It takes the place of
 * the progress bar at the top. Visits that keep the page, such as list filters and form saves,
 * already show their own loading state and are left out.
 */
export function PageLoadingIndicator() {
    const [isVisible, setIsVisible] = useState(false);

    useEffect(() => {
        let timeout: ReturnType<typeof setTimeout> | undefined;

        const removeStart = router.on('start', (event) => {
            const visit = event.detail.visit;

            if (
                !visit.showProgress ||
                visit.method !== 'get' ||
                visit.preserveState !== false
            ) {
                return;
            }

            clearTimeout(timeout);
            timeout = setTimeout(() => setIsVisible(true), SHOW_AFTER_MS);
        });

        const removeFinish = router.on('finish', () => {
            clearTimeout(timeout);
            setIsVisible(false);
        });

        return () => {
            clearTimeout(timeout);
            removeStart();
            removeFinish();
        };
    }, []);

    if (!isVisible) {
        return null;
    }

    return (
        <div className="fixed inset-0 z-[100] flex animate-in items-center justify-center bg-black/20 backdrop-blur-[2px] duration-200 fade-in-0">
            <div
                role="status"
                aria-live="polite"
                className="flex animate-in items-center gap-3 rounded-2xl bg-white px-6 py-5 text-[15px] font-semibold text-[#0e1b16] shadow-[0_20px_60px_-20px_rgba(14,27,22,0.45)] duration-200 zoom-in-95"
            >
                <Spinner className="size-6 text-primary" aria-hidden="true" />
                Memuat...
            </div>
        </div>
    );
}
