import { useEffect } from 'react';
import { toast } from 'sonner';

const STATUS_TOAST_MILLISECONDS = 8000;

/**
 * Shows a page's session status once. The timeout lets the Toaster subscribe on a full page load.
 */
export function useStatusToast(message: string | undefined): void {
    useEffect(() => {
        if (!message) {
            return;
        }

        const timer = setTimeout(() => toast.info(message, { id: message, duration: STATUS_TOAST_MILLISECONDS }));

        return () => clearTimeout(timer);
    }, [message]);
}
