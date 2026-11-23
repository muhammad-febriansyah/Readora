import { ImageUp, Trash2, Undo2 } from 'lucide-react';
import type { ComponentProps, ReactNode } from 'react';
import { useEffect, useRef, useState } from 'react';
import { FormLabel } from '@/components/form-label';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Field, FieldContent, FieldDescription, FieldError, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectGroup, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';

type FieldShellProps = {
    name: string;
    label: string;
    error?: string;
    hint?: ReactNode;
    required?: boolean;
    children: ReactNode;
};

export function FieldShell({ name, label, error, hint, required = false, children }: FieldShellProps) {
    return (
        <Field data-invalid={error ? true : undefined} className="content-start gap-2">
            <FormLabel htmlFor={name} required={required}>
                {label}
            </FormLabel>
            {children}
            {hint && <FieldDescription className="text-xs leading-relaxed">{hint}</FieldDescription>}
            <FieldError>{error}</FieldError>
        </Field>
    );
}

type TextFieldProps = Omit<ComponentProps<typeof Input>, 'name' | 'defaultValue' | 'value'> & {
    name: string;
    label: string;
    value?: string | number | null;
    error?: string;
    hint?: ReactNode;
    /** Shows the required mark without the native attribute, for fields inside hidden tabs. */
    markRequired?: boolean;
};

export function TextField({ name, label, value, error, hint, required = false, markRequired = false, ...inputProps }: TextFieldProps) {
    return (
        <FieldShell name={name} label={label} error={error} hint={hint} required={required || markRequired}>
            <Input id={name} name={name} defaultValue={value ?? ''} required={required} aria-invalid={Boolean(error)} {...inputProps} />
        </FieldShell>
    );
}

type TextareaFieldProps = Omit<ComponentProps<typeof Textarea>, 'name' | 'defaultValue' | 'value'> & {
    name: string;
    label: string;
    value?: string | null;
    error?: string;
    hint?: ReactNode;
    /** Shows the required mark without the native attribute, for fields inside hidden tabs. */
    markRequired?: boolean;
};

export function TextareaField({ name, label, value, error, hint, required = false, markRequired = false, ...textareaProps }: TextareaFieldProps) {
    return (
        <FieldShell name={name} label={label} error={error} hint={hint} required={required || markRequired}>
            <Textarea id={name} name={name} defaultValue={value ?? ''} required={required} aria-invalid={Boolean(error)} {...textareaProps} />
        </FieldShell>
    );
}

type CheckboxFieldProps = {
    name: string;
    label: string;
    description?: string;
    checked?: boolean;
    value?: string;
    id?: string;
};

export function CheckboxField({ name, label, description, checked = false, value, id }: CheckboxFieldProps) {
    const fieldId = id ?? name;

    return (
        <Field orientation="horizontal" className="items-start gap-3 rounded-xl bg-background p-3.5">
            <Checkbox id={fieldId} name={name} value={value} defaultChecked={checked} className="mt-0.5 bg-card" />
            <FieldContent className="gap-1">
                <FieldLabel htmlFor={fieldId}>{label}</FieldLabel>
                {description && <FieldDescription className="text-xs leading-relaxed">{description}</FieldDescription>}
            </FieldContent>
        </Field>
    );
}

type SelectFieldProps = {
    name: string;
    label: string;
    value: string;
    onValueChange: (value: string) => void;
    options: { value: string; label: string }[];
    emptyLabel?: string;
    placeholder?: string;
    required?: boolean;
    error?: string;
    hint?: ReactNode;
};

const EMPTY_SELECT_VALUE = '__empty__';

export function SelectField({ name, label, value, onValueChange, options, emptyLabel, placeholder = 'Pilih salah satu', required = false, error, hint }: SelectFieldProps) {
    return (
        <FieldShell name={name} label={label} error={error} hint={hint} required={required}>
            <input type="hidden" name={name} value={value} />
            <Select value={value === '' && emptyLabel ? EMPTY_SELECT_VALUE : value} onValueChange={(nextValue) => onValueChange(nextValue === EMPTY_SELECT_VALUE ? '' : nextValue)}>
                <SelectTrigger id={name} aria-invalid={Boolean(error)} className="w-full">
                    <SelectValue placeholder={placeholder} />
                </SelectTrigger>
                <SelectContent>
                    <SelectGroup>
                        {emptyLabel && <SelectItem value={EMPTY_SELECT_VALUE}>{emptyLabel}</SelectItem>}
                        {options.map((option) => (
                            <SelectItem key={option.value} value={option.value}>
                                {option.label}
                            </SelectItem>
                        ))}
                    </SelectGroup>
                </SelectContent>
            </Select>
        </FieldShell>
    );
}

type ImageFieldProps = {
    name: string;
    label: string;
    currentUrl: string | null;
    accept: string;
    error?: string;
    hint?: string;
    previewClassName?: string;
};

export function ImageField({ name, label, currentUrl, accept, error, hint, previewClassName = 'h-24 w-24' }: ImageFieldProps) {
    const fileInput = useRef<HTMLInputElement>(null);
    const [selectedFile, setSelectedFile] = useState<{ name: string; previewUrl: string } | null>(null);
    const [markedForRemoval, setMarkedForRemoval] = useState(false);

    useEffect(() => {
        return () => {
            if (selectedFile) {
                URL.revokeObjectURL(selectedFile.previewUrl);
            }
        };
    }, [selectedFile]);

    function handleFileChange(file: File | undefined): void {
        setSelectedFile(file ? { name: file.name, previewUrl: URL.createObjectURL(file) } : null);

        if (file) {
            setMarkedForRemoval(false);
        }
    }

    function clearSelection(): void {
        if (fileInput.current) {
            fileInput.current.value = '';
        }

        setSelectedFile(null);
    }

    const previewUrl = selectedFile?.previewUrl ?? (markedForRemoval ? null : currentUrl);

    return (
        <FieldShell name={name} label={label} error={error} hint={hint}>
            <div className="flex flex-wrap items-center gap-4 rounded-xl bg-background p-3.5">
                <div className={`flex shrink-0 items-center justify-center overflow-hidden rounded-xl bg-card ${previewClassName}`}>
                    {previewUrl ? (
                        <img src={previewUrl} alt={`Pratinjau ${label}`} className="size-full object-contain" />
                    ) : (
                        <ImageUp className="size-6 text-muted-foreground" aria-hidden="true" />
                    )}
                </div>

                <div className="flex min-w-0 flex-1 flex-col gap-2">
                    <input
                        ref={fileInput}
                        id={name}
                        name={name}
                        type="file"
                        accept={accept}
                        className="sr-only"
                        onChange={(event) => handleFileChange(event.target.files?.[0])}
                    />
                    {markedForRemoval && <input type="hidden" name={`remove_${name}`} value="1" />}

                    <div className="flex flex-wrap gap-2">
                        <Button type="button" variant="outline" size="sm" className="bg-card" onClick={() => fileInput.current?.click()}>
                            <ImageUp />
                            {previewUrl ? 'Ganti' : 'Pilih file'}
                        </Button>

                        {selectedFile && (
                            <Button type="button" variant="ghost" size="sm" onClick={clearSelection}>
                                <Undo2 />
                                Batalkan
                            </Button>
                        )}

                        {!selectedFile && currentUrl && (
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                className={markedForRemoval ? undefined : 'text-destructive hover:bg-destructive/10 hover:text-destructive'}
                                onClick={() => setMarkedForRemoval(!markedForRemoval)}
                            >
                                {markedForRemoval ? <Undo2 /> : <Trash2 />}
                                {markedForRemoval ? 'Batal hapus' : 'Hapus'}
                            </Button>
                        )}
                    </div>

                    {selectedFile && <p className="truncate text-xs text-muted-foreground">{selectedFile.name}</p>}
                    {markedForRemoval && <p className="text-xs text-destructive">Akan dihapus setelah disimpan.</p>}
                </div>
            </div>
        </FieldShell>
    );
}
