import { useFlashToast } from '@/hooks/use-flash-toast';
import { Toaster as Sonner, type ToasterProps } from 'sonner';

function Toaster({ ...props }: ToasterProps) {
    useFlashToast();

    return (
        <Sonner
            theme="light"
            containerAriaLabel="Notifikasi"
            className="toaster group"
            position="bottom-right"
            richColors
            style={
                {
                    '--normal-bg': 'var(--popover)',
                    '--normal-text': 'var(--popover-foreground)',
                    '--normal-border': 'var(--border)',
                    '--success-bg': 'var(--badge-success)',
                    '--success-text': 'var(--badge-success-foreground)',
                    '--success-border': 'color-mix(in srgb, var(--badge-success-foreground) 30%, var(--badge-success))',
                    '--warning-bg': 'var(--badge-orange)',
                    '--warning-text': 'var(--badge-orange-foreground)',
                    '--warning-border': 'color-mix(in srgb, var(--badge-orange-foreground) 30%, var(--badge-orange))',
                    '--error-bg': 'var(--badge-danger)',
                    '--error-text': 'var(--badge-danger-foreground)',
                    '--error-border': 'color-mix(in srgb, var(--badge-danger-foreground) 30%, var(--badge-danger))',
                    '--info-bg': 'var(--badge-info)',
                    '--info-text': 'var(--badge-info-foreground)',
                    '--info-border': 'color-mix(in srgb, var(--badge-info-foreground) 30%, var(--badge-info))',
                } as React.CSSProperties
            }
            {...props}
        />
    );
}

export { Toaster };
