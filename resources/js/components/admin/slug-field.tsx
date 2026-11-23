import { useState } from 'react';
import { FieldShell } from '@/components/admin/setting-fields';
import { Input } from '@/components/ui/input';

type SlugFieldProps = {
    /** The title the slug follows while the record is new. */
    source: string;
    sourceLabel?: string;
    value?: string | null;
    error?: string;
    maxLength: number;
    placeholder: string;
    isLocked?: boolean;
    lockedHint?: string;
};

/**
 * Mirrors Laravel's Str::slug so the preview matches the slug the server creates.
 */
export function slugify(text: string): string {
    return text
        .normalize('NFKD')
        .replace(/[̀-ͯ]/g, '')
        .toLowerCase()
        .replace(/_/g, '-')
        .replace(/@/g, '-at-')
        .replace(/[^a-z0-9\s-]/g, '')
        .replace(/[\s-]+/g, '-')
        .replace(/^-+|-+$/g, '');
}

function sanitizeTypedSlug(text: string): string {
    return text
        .toLowerCase()
        .replace(/[^a-z0-9-]+/g, '-')
        .replace(/-{2,}/g, '-')
        .replace(/^-+/, '');
}

/**
 * New records follow the title and let the server keep the slug unique. Saved slugs never change by themselves, so published links stay valid.
 */
export function SlugField({ source, sourceLabel = 'judul', value, error, maxLength, placeholder, isLocked = false, lockedHint }: SlugFieldProps) {
    const isExisting = Boolean(value);
    const [typedSlug, setTypedSlug] = useState<string | null>(value ?? null);
    const followsSource = typedSlug === null;
    const sourceSlug = slugify(source);
    const shownSlug = followsSource ? sourceSlug.slice(0, maxLength).replace(/-+$/, '') : typedSlug;
    const shouldSubmit = !followsSource || sourceSlug.length > maxLength;

    const hint = isLocked
        ? lockedHint
        : isExisting
          ? 'Mengubah slug membuat link lama tidak berlaku.'
          : followsSource
            ? `Terisi otomatis dari ${sourceLabel}. Bisa diubah.`
            : `Kosongkan untuk kembali mengikuti ${sourceLabel}.`;

    return (
        <FieldShell name="slug" label="Slug" error={error} hint={hint}>
            <Input
                id="slug"
                name={shouldSubmit ? 'slug' : undefined}
                value={shownSlug}
                readOnly={isLocked}
                maxLength={maxLength}
                autoComplete="off"
                spellCheck={false}
                aria-invalid={Boolean(error)}
                placeholder={placeholder}
                onChange={(event) => {
                    const nextSlug = sanitizeTypedSlug(event.target.value);

                    setTypedSlug(nextSlug === '' && !isExisting ? null : nextSlug);
                }}
                onBlur={() => setTypedSlug((current) => (current === null ? null : current.replace(/-+$/, '')))}
            />
        </FieldShell>
    );
}
