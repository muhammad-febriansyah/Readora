import { Form, Head } from '@inertiajs/react';
import { Save } from 'lucide-react';
import { useState } from 'react';
import { create, edit, index, store, update } from '@/actions/App/Http/Controllers/Admin/TestimonialController';
import { LocaleTabs } from '@/components/admin/locale-tabs';
import { CheckboxField, ImageField, SelectField, TextareaField, TextField } from '@/components/admin/setting-fields';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { ADMIN_FIELD_STYLES } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminTestimonialFormProps, ContentLocale } from '@/types';

const RATING_OPTIONS = [5, 4, 3, 2, 1].map((rating) => ({ value: String(rating), label: `${rating} bintang` }));

export default function TestimonialForm({ testimonial, locales }: AdminTestimonialFormProps) {
    const [activeLocale, setActiveLocale] = useState<ContentLocale>(locales[0]?.value ?? 'id');
    const [rating, setRating] = useState(testimonial?.rating ? String(testimonial.rating) : '');
    const title = testimonial?.name ?? 'Tambah testimoni';
    const formDefinition = testimonial ? update.form(testimonial.id) : store.form();

    return (
        <>
            <Head title={title} />
            <div className="flex max-w-4xl min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title={title}
                    description="Isi testimoni per bahasa. Bahasa yang kosong memakai bahasa lain yang terisi."
                    breadcrumbs={[
                        { title: 'Testimoni', href: index() },
                        { title, href: testimonial ? edit(testimonial.id) : create() },
                    ]}
                />
                <Form {...formDefinition} options={{ preserveScroll: true }} className={cn('grid gap-5 rounded-2xl bg-card p-5 sm:p-6 md:grid-cols-2', ADMIN_FIELD_STYLES)}>
                    {({ processing, errors }) => (
                        <>
                            <TextField name="name" label="Nama" value={testimonial?.name} error={errors.name} required maxLength={120} placeholder="Putri" />
                            <SelectField name="rating" label="Rating" value={rating} onValueChange={setRating} options={RATING_OPTIONS} emptyLabel="Tanpa rating" error={errors.rating} />
                            <div className="grid gap-4 md:col-span-2">
                                <LocaleTabs locales={locales} value={activeLocale} onValueChange={setActiveLocale} errorLocales={locales.filter((locale) => errors[`quote.${locale.value}`] || errors[`role.${locale.value}`]).map((locale) => locale.value)} />
                                {locales.map((locale) => (
                                    <div key={locale.value} className={cn('grid gap-4', activeLocale !== locale.value && 'hidden')}>
                                        <TextField name={`role[${locale.value}]`} label={`Peran (${locale.label})`} value={testimonial?.role[locale.value]} error={errors[`role.${locale.value}`]} maxLength={120} placeholder="Senior Product Manager" />
                                        <TextareaField name={`quote[${locale.value}]`} label={`Testimoni (${locale.label})`} value={testimonial?.quote[locale.value]} error={errors[`quote.${locale.value}`]} markRequired maxLength={600} rows={4} placeholder="Ringkasannya padat dan langsung ke inti." />
                                    </div>
                                ))}
                            </div>
                            <TextField name="sort_order" type="number" min={0} label="Urutan" value={testimonial?.sort_order ?? 0} error={errors.sort_order} placeholder="0" />
                            <CheckboxField name="is_active" label="Tampilkan di aplikasi" checked={testimonial?.is_active ?? true} />
                            <div className="md:col-span-2">
                                <ImageField key={`avatar-${testimonial?.avatar_url}`} name="avatar" label="Foto" currentUrl={testimonial?.avatar_url ?? null} accept=".png,.jpg,.jpeg,.webp" error={errors.avatar} hint="PNG, JPG, atau WebP. Maksimal 1 MB. Pastikan ada izin dari pemilik foto." previewClassName="size-20 rounded-full" />
                            </div>
                            <div className="flex justify-end md:col-span-2">
                                <Button type="submit" disabled={processing} className="h-11 rounded-full px-6 font-semibold shadow-none">
                                    {processing ? <Spinner /> : <Save />}
                                    Simpan testimoni
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}
