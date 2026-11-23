import { router } from '@inertiajs/react';
import { useEffect } from 'react';
import { toast } from 'sonner';
import type { FlashToast } from '@/types/ui';

const PANEL_PATH = /^\/(admin|settings|dashboard)(\/|$)/;
const FORM_ERROR_TOAST_ID = 'form-error';

/**
 * Shows server flash messages, form errors, and connection failures through Sonner.
 */
export function useFlashToast(): void {
    useEffect(() => {
        const removeListeners = [
            router.on('flash', (event) => {
                const flash = (event as CustomEvent).detail?.flash;
                const data = flash?.toast as FlashToast | undefined;

                if (!data) {
                    return;
                }

                if (data.type === 'success') {
                    toast.dismiss(FORM_ERROR_TOAST_ID);
                }

                toast[data.type](data.message);
            }),
            router.on('error', (event) => {
                if (!PANEL_PATH.test(window.location.pathname)) {
                    return;
                }

                const messages = Object.values((event as CustomEvent).detail?.errors ?? {}).filter((message): message is string => typeof message === 'string');

                if (messages.length > 0) {
                    toast.error(messages.length === 1 ? messages[0] : `Periksa ${messages.length} isian yang ditandai.`, { id: FORM_ERROR_TOAST_ID });
                }
            }),
            router.on('networkError', () => {
                toast.error('Koneksi bermasalah. Coba lagi.', { id: 'network-error' });
            }),
        ];

        return () => removeListeners.forEach((removeListener) => removeListener());
    }, []);
}
