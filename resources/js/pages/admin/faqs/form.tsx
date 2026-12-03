import { Form, Head } from '@inertiajs/react';
import { Save } from 'lucide-react';
import { useState } from 'react';
import { create, edit, index, store, update } from '@/actions/App/Http/Controllers/Admin/FaqController';
import { LocaleTabs } from '@/components/admin/locale-tabs';
import { CheckboxField, SelectField, TextareaField, TextField } from '@/components/admin/setting-fields';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { ADMIN_FIELD_STYLES } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminFaqFormProps, ContentLocale } from '@/types';

export default function FaqForm({ faq, locales, categories }: AdminFaqFormProps) {
    const [activeLocale, setActiveLocale] = useState<ContentLocale>(locales[0]?.value ?? 'id');
    const [category, setCategory] = useState(faq?.category.value ?? categories[0]?.value ?? 'general');
    const title = faq?.display_question ?? 'Tambah FAQ';
    const formDefinition = faq ? update.form(faq.id) : store.form();

    return (
        <>
            <Head title={title} />
            <div className="flex max-w-4xl min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title={title}
                    description="Isi pertanyaan dan jawaban per bahasa"
                    breadcrumbs={[
                        { title: 'FAQ', href: index() },
                        { title, href: faq ? edit(faq.id) : create() },
                    ]}
                />
                <Form {...formDefinition} options={{ preserveScroll: true }} className={cn('grid gap-5 rounded-2xl bg-card p-5 sm:p-6 md:grid-cols-2', ADMIN_FIELD_STYLES)}>
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-4 md:col-span-2">
                                <LocaleTabs locales={locales} value={activeLocale} onValueChange={setActiveLocale} errorLocales={locales.filter((locale) => errors[`question.${locale.value}`] || errors[`answer.${locale.value}`]).map((locale) => locale.value)} />
                                {locales.map((locale) => (
                                    <div key={locale.value} className={cn('grid gap-4', activeLocale !== locale.value && 'hidden')}>
                                        <TextField name={`question[${locale.value}]`} label={`Pertanyaan (${locale.label})`} value={faq?.question[locale.value]} error={errors[`question.${locale.value}`]} markRequired maxLength={255} placeholder="Apakah aksesnya benar-benar seumur hidup?" />
                                        <TextareaField name={`answer[${locale.value}]`} label={`Jawaban (${locale.label})`} value={faq?.answer[locale.value]} error={errors[`answer.${locale.value}`]} markRequired maxLength={3000} rows={6} placeholder="Jawaban singkat dan jelas" />
                                    </div>
                                ))}
                            </div>
                            <SelectField name="category" label="Kategori" value={category} onValueChange={setCategory} options={categories} placeholder="Pilih kategori" required error={errors.category} />
                            <TextField name="sort_order" type="number" min={0} label="Urutan" value={faq?.sort_order ?? 0} error={errors.sort_order} placeholder="0" />
                            <CheckboxField name="is_active" label="Tampilkan di aplikasi" checked={faq?.is_active ?? true} />
                            <div className="flex justify-end md:col-span-2">
                                <Button type="submit" disabled={processing} className="h-11 rounded-full px-6 font-semibold shadow-none">
                                    {processing ? <Spinner /> : <Save />}
                                    Simpan FAQ
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}
