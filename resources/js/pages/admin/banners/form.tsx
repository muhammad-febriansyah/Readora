import { Form, Head } from '@inertiajs/react';
import { Save } from 'lucide-react';
import { useState } from 'react';
import { create, edit, index, store, update } from '@/actions/App/Http/Controllers/Admin/BannerController';
import { DateTimeField } from '@/components/admin/date-time-field';
import { LocaleTabs } from '@/components/admin/locale-tabs';
import { CheckboxField, ImageField, SelectField, TextareaField, TextField } from '@/components/admin/setting-fields';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { ADMIN_FIELD_STYLES, BANNER_PLACEMENT_LABELS } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminBannerFormProps, ContentLocale } from '@/types';

export default function BannerForm({ banner, locales, placements }: AdminBannerFormProps) {
    const [activeLocale, setActiveLocale] = useState<ContentLocale>(locales[0]?.value ?? 'id');
    const [placement, setPlacement] = useState(banner?.placement ?? placements[0]);
    const title = banner?.display_title ?? 'Tambah banner';
    const formDefinition = banner ? update.form(banner.id) : store.form();

    return (
        <>
            <Head title={title} />
            <div className="flex max-w-4xl min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title={title}
                    description="Atur isi, posisi, dan masa tayang banner"
                    breadcrumbs={[
                        { title: 'Banner', href: index() },
                        { title, href: banner ? edit(banner.id) : create() },
                    ]}
                />
                <Form {...formDefinition} options={{ preserveScroll: true }} className={cn('grid gap-5 rounded-2xl bg-card p-5 sm:p-6 md:grid-cols-2', ADMIN_FIELD_STYLES)}>
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-4 md:col-span-2">
                                <LocaleTabs locales={locales} value={activeLocale} onValueChange={setActiveLocale} errorLocales={locales.filter((locale) => errors[`title.${locale.value}`] || errors[`body.${locale.value}`]).map((locale) => locale.value)} />
                                {locales.map((locale) => (
                                    <div key={locale.value} className={cn('grid gap-4', activeLocale !== locale.value && 'hidden')}>
                                        <TextField name={`title[${locale.value}]`} label={`Judul (${locale.label})`} value={banner?.title[locale.value]} error={errors[`title.${locale.value}`]} markRequired maxLength={120} placeholder="Promo akhir tahun" />
                                        <TextareaField name={`body[${locale.value}]`} label={`Teks (${locale.label})`} value={banner?.body[locale.value]} error={errors[`body.${locale.value}`]} maxLength={300} rows={2} placeholder="Teks pendek pada banner" />
                                    </div>
                                ))}
                            </div>
                            <SelectField name="placement" label="Posisi" value={placement} onValueChange={setPlacement} options={placements.map((value) => ({ value, label: BANNER_PLACEMENT_LABELS[value] ?? value }))} placeholder="Pilih posisi" required error={errors.placement} />
                            <TextField name="link_url" type="url" label="Tautan" value={banner?.link_url} error={errors.link_url} maxLength={500} placeholder="https://readora.id/promo" />
                            <DateTimeField name="starts_at" label="Mulai" value={banner?.starts_at} error={errors.starts_at} placeholder="Pilih tanggal mulai" />
                            <DateTimeField name="ends_at" label="Berakhir" value={banner?.ends_at} error={errors.ends_at} placeholder="Pilih tanggal berakhir" defaultTime="23:59" />
                            <TextField name="sort_order" type="number" min={0} label="Urutan" value={banner?.sort_order ?? 0} error={errors.sort_order} placeholder="0" />
                            <CheckboxField name="is_active" label="Banner aktif" checked={banner?.is_active ?? true} />
                            <div className="md:col-span-2">
                                <ImageField key={`image-${banner?.image_url}`} name="image" label="Gambar" currentUrl={banner?.image_url ?? null} accept=".png,.jpg,.jpeg,.webp" error={errors.image} hint="PNG, JPG, atau WebP. Maksimal 2 MB." previewClassName="h-24 w-44" />
                            </div>
                            <div className="flex justify-end md:col-span-2">
                                <Button type="submit" disabled={processing} className="h-11 rounded-full px-6 font-semibold shadow-none">
                                    {processing ? <Spinner /> : <Save />}
                                    Simpan banner
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}
