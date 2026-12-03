import { Form, Head, Link } from '@inertiajs/react';
import { ArrowLeft, Save } from 'lucide-react';
import { useState } from 'react';
import ContentImageController from '@/actions/App/Http/Controllers/Admin/ContentImageController';
import { create, edit, index, store, update } from '@/actions/App/Http/Controllers/Admin/ContentPageController';
import { ImageDropzoneField } from '@/components/admin/image-dropzone-field';
import { LocaleTabs } from '@/components/admin/locale-tabs';
import { RichTextField } from '@/components/admin/rich-text-field';
import { CheckboxField, TextareaField, TextField } from '@/components/admin/setting-fields';
import { SlugField } from '@/components/admin/slug-field';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { ADMIN_FIELD_STYLES } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminContentPageFormProps, ContentLocale } from '@/types';

export default function ContentForm({ type, page, locales }: AdminContentPageFormProps) {
    const [activeLocale, setActiveLocale] = useState<ContentLocale>(locales[0]?.value ?? 'id');
    const [titles, setTitles] = useState<Partial<Record<ContentLocale, string>>>({});
    const slugSource = locales.map((locale) => titles[locale.value]?.trim()).find(Boolean) ?? '';
    const formDefinition = page ? update.form({ type: type.value, contentPage: page.id }) : store.form(type.value);
    const title = page ? (Object.values(page.translations)[0]?.title ?? page.slug) : `Tambah ${type.label.toLowerCase()}`;

    return (
        <>
            <Head title={title} />

            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title={title}
                    description="Isi konten per bahasa. Bahasa yang kosong tidak ditampilkan."
                    breadcrumbs={[
                        { title: type.label, href: index(type.value) },
                        { title, href: page ? edit({ type: type.value, contentPage: page.id }) : create(type.value) },
                    ]}
                />

                <Form {...formDefinition} options={{ preserveScroll: true }} className={cn('grid min-w-0 items-start gap-5 lg:grid-cols-[minmax(0,1fr)_340px]', ADMIN_FIELD_STYLES)}>
                    {({ processing, progress, errors }) => {
                        const errorLocales = locales.filter((locale) => Object.keys(errors).some((key) => key.startsWith(`translations.${locale.value}.`))).map((locale) => locale.value);

                        return (
                            <>
                                <section className="grid min-w-0 grid-cols-1 gap-4 rounded-2xl bg-card p-5 sm:p-6">
                                    <LocaleTabs locales={locales} value={activeLocale} onValueChange={setActiveLocale} errorLocales={errorLocales} />
                                    <InputError message={errors.translations} />
                                    {locales.map((locale) => {
                                        const translation = page?.translations[locale.value];
                                        const fieldError = (field: string) => errors[`translations.${locale.value}.${field}`];

                                        return (
                                            <div key={locale.value} className={cn('grid gap-4', activeLocale !== locale.value && 'hidden')}>
                                                <TextField name={`translations[${locale.value}][title]`} label={`Judul (${locale.label})`} value={translation?.title} error={fieldError('title')} markRequired maxLength={255} placeholder="Judul konten" onChange={(event) => setTitles((current) => ({ ...current, [locale.value]: event.target.value }))} />
                                                <TextareaField name={`translations[${locale.value}][excerpt]`} label="Ringkasan" value={translation?.excerpt} error={fieldError('excerpt')} maxLength={500} rows={2} placeholder="Ringkasan singkat" />
                                                <FieldBody name={`translations[${locale.value}][body]`} value={translation?.body} error={fieldError('body')} />
                                            </div>
                                        );
                                    })}
                                </section>

                                <aside className="grid min-w-0 grid-cols-1 gap-5 rounded-2xl bg-card p-5 lg:sticky lg:top-20">
                                    <ImageDropzoneField key={`cover-${page?.cover_url}`} name="cover" label="Gambar sampul" currentUrl={page?.cover_url ?? null} maxMegabytes={2} error={errors.cover} hint="Rasio 16:9 paling pas, misalnya 1280 × 720." progress={progress?.percentage ?? null} />
                                    <SlugField key={page?.slug ?? 'new'} source={slugSource} value={page?.slug} error={errors.slug} isLocked={page?.is_required} lockedHint="Slug halaman legal tetap." maxLength={160} placeholder="judul-konten" />
                                    <CheckboxField name="is_published" label="Terbitkan" description="Konten tampil di aplikasi." checked={page?.is_published ?? false} />
                                    <div className="grid gap-2">
                                        <Button type="submit" disabled={processing} className="h-11 w-full rounded-full font-semibold shadow-none">
                                            {processing ? <Spinner data-icon="inline-start" /> : <Save data-icon="inline-start" />}
                                            Simpan
                                        </Button>
                                        <Button asChild variant="ghost" className="h-11 w-full rounded-full font-semibold">
                                            <Link href={index(type.value)}>
                                                <ArrowLeft data-icon="inline-start" />
                                                Kembali ke daftar
                                            </Link>
                                        </Button>
                                    </div>
                                </aside>
                            </>
                        );
                    }}
                </Form>
            </div>
        </>
    );
}

function FieldBody({ name, value, error }: { name: string; value?: string; error?: string }) {
    return <RichTextField name={name} label="Isi" value={value} error={error} markRequired placeholder="Tulis isi konten di sini" imageUpload={ContentImageController()} isArticle minHeightClass="min-h-96" hint="Gambar bisa ditarik atau ditempel langsung ke isi. PNG, JPG, WebP, atau GIF, maksimal 4 MB." />;
}
