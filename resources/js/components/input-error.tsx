import type { HTMLAttributes } from 'react';
import { FieldError } from '@/components/ui/field';

export default function InputError({
    message,
    className = '',
    ...props
}: HTMLAttributes<HTMLDivElement> & { message?: string }) {
    return (
        <FieldError className={className} {...props}>
            {message}
        </FieldError>
    );
}
