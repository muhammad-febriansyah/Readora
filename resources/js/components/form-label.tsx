import type { ComponentProps } from 'react';
import { Label } from '@/components/ui/label';

type FormLabelProps = ComponentProps<typeof Label> & {
    required?: boolean;
};

export function FormLabel({ required = false, children, ...props }: FormLabelProps) {
    return (
        <Label {...props}>
            <span>
                {children}
                {required && (
                    <>
                        <span className="ml-0.5 text-destructive" aria-hidden="true">
                            *
                        </span>
                        <span className="sr-only"> (wajib diisi)</span>
                    </>
                )}
            </span>
        </Label>
    );
}
