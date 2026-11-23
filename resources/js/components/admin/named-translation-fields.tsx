import { useState } from 'react';
import { LocaleTabs } from '@/components/admin/locale-tabs';
import { TextareaField, TextField } from '@/components/admin/setting-fields';
import { cn } from '@/lib/utils';
import type { AdminLocaleOption, ContentLocale, NamedTranslation } from '@/types';

type NamedTranslationFieldsProps = {
    locales: AdminLocaleOption[];
    translations?: Partial<Record<ContentLocale, NamedTranslation>>;
    errors: Record<string, string | undefined>;
    namePlaceholder: string;
    descriptionPlaceholder: string;
};

export function NamedTranslationFields({ locales, translations, errors, namePlaceholder, descriptionPlaceholder }: NamedTranslationFieldsProps) {
    const [activeLocale, setActiveLocale] = useState<ContentLocale>(locales[0]?.value ?? 'id');
    const errorLocales = locales.filter((locale) => Object.keys(errors).some((key) => key.startsWith(`translations.${locale.value}.`))).map((locale) => locale.value);

    return (
        <div className="grid gap-4">
            <LocaleTabs locales={locales} value={activeLocale} onValueChange={setActiveLocale} errorLocales={errorLocales} />

            {locales.map((locale) => (
                <div key={locale.value} className={cn('grid gap-4', activeLocale !== locale.value && 'hidden')}>
                    <TextField
                        name={`translations[${locale.value}][name]`}
                        label={`Nama (${locale.label})`}
                        value={translations?.[locale.value]?.name}
                        error={errors[`translations.${locale.value}.name`]}
                        maxLength={255}
                        placeholder={namePlaceholder}
                    />
                    <TextareaField
                        name={`translations[${locale.value}][description]`}
                        label={`Deskripsi (${locale.label})`}
                        value={translations?.[locale.value]?.description}
                        error={errors[`translations.${locale.value}.description`]}
                        maxLength={1000}
                        rows={3}
                        placeholder={descriptionPlaceholder}
                    />
                </div>
            ))}
        </div>
    );
}
