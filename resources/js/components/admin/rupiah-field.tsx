import type { ChangeEvent, ReactNode } from 'react';
import { useLayoutEffect, useRef, useState } from 'react';
import { FieldShell } from '@/components/admin/setting-fields';
import { Input } from '@/components/ui/input';

const MAX_DIGITS = 9;
const rupiahFormatter = new Intl.NumberFormat('id-ID');

type RupiahFieldProps = {
    name: string;
    label: string;
    value?: number | null;
    error?: string;
    hint?: ReactNode;
    required?: boolean;
    placeholder?: string;
};

function toDigits(text: string): string {
    return text.replace(/\D/g, '').replace(/^0+(?=\d)/, '').slice(0, MAX_DIGITS);
}

function formatDigits(digits: string): string {
    return digits === '' ? '' : rupiahFormatter.format(Number(digits));
}

function placeCaretAfterDigits(input: HTMLInputElement, digitCount: number): void {
    let position = 0;
    let seenDigits = 0;

    while (position < input.value.length && seenDigits < digitCount) {
        if (/\d/.test(input.value[position])) {
            seenDigits += 1;
        }

        position += 1;
    }

    input.setSelectionRange(position, position);
}

/**
 * Shows thousands separators while typing and submits plain digits under the field name.
 */
export function RupiahField({ name, label, value, error, hint, required = false, placeholder = '0' }: RupiahFieldProps) {
    const [digits, setDigits] = useState(value === null || value === undefined ? '' : String(value));
    const inputRef = useRef<HTMLInputElement>(null);
    const pendingCaret = useRef<number | null>(null);

    useLayoutEffect(() => {
        if (pendingCaret.current !== null && inputRef.current !== null && document.activeElement === inputRef.current) {
            placeCaretAfterDigits(inputRef.current, pendingCaret.current);
        }

        pendingCaret.current = null;
    }, [digits]);

    function handleChange(event: ChangeEvent<HTMLInputElement>): void {
        const input = event.target;
        const digitsBeforeCaret = toDigits(input.value.slice(0, input.selectionStart ?? input.value.length)).length;
        const nextDigits = toDigits(input.value);

        if (nextDigits === digits) {
            requestAnimationFrame(() => placeCaretAfterDigits(input, digitsBeforeCaret));

            return;
        }

        pendingCaret.current = digitsBeforeCaret;
        setDigits(nextDigits);
    }

    return (
        <FieldShell name={name} label={label} error={error} hint={hint} required={required}>
            <div className="relative">
                <span className="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-sm font-medium text-muted-foreground" aria-hidden="true">
                    Rp
                </span>
                <Input
                    ref={inputRef}
                    id={name}
                    type="text"
                    inputMode="numeric"
                    autoComplete="off"
                    value={formatDigits(digits)}
                    required={required}
                    aria-invalid={Boolean(error)}
                    placeholder={placeholder}
                    className="pl-10 tabular-nums"
                    onChange={handleChange}
                />
                <input type="hidden" name={name} value={digits} />
            </div>
        </FieldShell>
    );
}
