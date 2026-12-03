import { Form } from '@inertiajs/react';
import { Save } from 'lucide-react';
import { store, update } from '@/actions/App/Http/Controllers/Admin/CategoryController';
import { NamedTranslationFields } from '@/components/admin/named-translation-fields';
import { TextField } from '@/components/admin/setting-fields';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { ADMIN_FIELD_STYLES } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminCategory, AdminLocaleOption } from '@/types';

export function CategoryForm({ category, locales }: { category?: AdminCategory; locales: AdminLocaleOption[] }) {
    const formDefinition = category ? update.form(category.id) : store.form();

    return (
        <Form {...formDefinition} options={{ preserveScroll: true }} className={cn('grid gap-5 rounded-2xl bg-card p-5 sm:p-6', ADMIN_FIELD_STYLES)}>
            {({ processing, errors }) => (
                <>
                    <TextField name="name" label="Nama kategori" value={category?.name} error={errors.name} required maxLength={255} placeholder="Contoh: Bisnis" hint="Nama utama untuk filter dan admin." />
                    <NamedTranslationFields locales={locales} translations={category?.translations} errors={errors} namePlaceholder="Nama kategori di bahasa ini" descriptionPlaceholder="Penjelasan singkat kategori" />
                    <div className="flex justify-end">
                        <Button type="submit" disabled={processing} className="h-11 rounded-full px-6 font-semibold shadow-none">
                            {processing ? <Spinner /> : <Save />}
                            {category ? 'Simpan kategori' : 'Buat kategori'}
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}
