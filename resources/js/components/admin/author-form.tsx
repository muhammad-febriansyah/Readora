import { Form } from '@inertiajs/react';
import { Save } from 'lucide-react';
import { useState } from 'react';
import { store, update } from '@/actions/App/Http/Controllers/Admin/AuthorController';
import { LocaleTabs } from '@/components/admin/locale-tabs';
import { ImageField, TextareaField, TextField } from '@/components/admin/setting-fields';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { ADMIN_FIELD_STYLES } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminAuthor, AdminLocaleOption, ContentLocale } from '@/types';

export function AuthorForm({ author, locales }: { author?: AdminAuthor; locales: AdminLocaleOption[] }) {
    const [activeLocale, setActiveLocale] = useState<ContentLocale>(locales[0]?.value ?? 'id');
    const formDefinition = author ? update.form(author.id) : store.form();

    return (
        <Form {...formDefinition} options={{ preserveScroll: true }} className={cn('grid gap-5 rounded-2xl bg-card p-5 sm:p-6', ADMIN_FIELD_STYLES)}>
            {({ processing, errors }) => {
                const errorLocales = locales.filter((locale) => errors[`translations.${locale.value}.bio`]).map((locale) => locale.value);

                return (
                    <>
                        <TextField name="name" label="Nama penulis" value={author?.name} error={errors.name} required maxLength={255} placeholder="Contoh: James Clear" hint="Isi satu nama saja." />
                        <ImageField key={`photo-${author?.photo_url}`} name="photo" label="Foto" currentUrl={author?.photo_url ?? null} accept=".png,.jpg,.jpeg,.webp" error={errors.photo} hint="PNG, JPG, atau WebP. Maksimal 2 MB." />
                        <div className="grid gap-4">
                            <LocaleTabs locales={locales} value={activeLocale} onValueChange={setActiveLocale} errorLocales={errorLocales} />
                            {locales.map((locale) => (
                                <div key={locale.value} className={cn(activeLocale !== locale.value && 'hidden')}>
                                    <TextareaField
                                        name={`translations[${locale.value}][bio]`}
                                        label={`Bio (${locale.label})`}
                                        value={author?.translations[locale.value]?.bio}
                                        error={errors[`translations.${locale.value}.bio`]}
                                        maxLength={2000}
                                        rows={5}
                                        placeholder="Profil singkat penulis"
                                    />
                                </div>
                            ))}
                        </div>
                        <div className="flex justify-end">
                            <Button type="submit" disabled={processing} className="h-11 rounded-full px-6 font-semibold shadow-none">
                                {processing ? <Spinner /> : <Save />}
                                {author ? 'Simpan penulis' : 'Buat penulis'}
                            </Button>
                        </div>
                    </>
                );
            }}
        </Form>
    );
}
