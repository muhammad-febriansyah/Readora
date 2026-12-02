import { Form, Head } from '@inertiajs/react';
import { Save } from 'lucide-react';
import { create, edit, index, store, update } from '@/actions/App/Http/Controllers/Admin/AppScreenshotController';
import { ImageDropzoneField } from '@/components/admin/image-dropzone-field';
import { CheckboxField, TextareaField, TextField } from '@/components/admin/setting-fields';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { ADMIN_FIELD_STYLES } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminAppScreenshotFormProps } from '@/types';

export default function AppScreenshotForm({ screenshot }: AdminAppScreenshotFormProps) {
    const title = screenshot?.title ?? 'Tambah screenshot';
    const formDefinition = screenshot ? update.form(screenshot.id) : store.form();

    return (
        <>
            <Head title={title} />
            <div className="flex max-w-4xl min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title={title}
                    description="Pakai tampilan asli dari aplikasi dengan data demo, bukan desain atau data pembaca sungguhan."
                    breadcrumbs={[
                        { title: 'Screenshot Aplikasi', href: index() },
                        { title, href: screenshot ? edit(screenshot.id) : create() },
                    ]}
                />
                <Form {...formDefinition} options={{ preserveScroll: true }} className={cn('grid gap-5 rounded-2xl bg-card p-5 sm:p-6 md:grid-cols-[240px_minmax(0,1fr)]', ADMIN_FIELD_STYLES)}>
                    {({ processing, errors, progress }) => (
                        <>
                            <ImageDropzoneField
                                key={`image-${screenshot?.image_url}`}
                                name="image"
                                label="Gambar"
                                currentUrl={screenshot?.image_url ?? null}
                                maxMegabytes={3}
                                error={errors.image}
                                hint="Screenshot HP tegak, misalnya 1080 × 2340. PNG, JPG, atau WebP, maksimal 3 MB."
                                progress={progress?.percentage ?? null}
                                previewClassName="aspect-[9/19.5]"
                            />
                            <div className="grid content-start gap-5">
                                <TextField name="title" label="Judul" value={screenshot?.title} error={errors.title} required maxLength={80} placeholder="Dengarkan di mana saja" />
                                <TextareaField name="caption" label="Keterangan" value={screenshot?.caption ?? ''} error={errors.caption} maxLength={200} rows={3} placeholder="Pemutar audio melanjutkan dari bab terakhir yang kamu dengar." />
                                <TextField name="sort_order" type="number" min={0} label="Urutan" value={screenshot?.sort_order ?? 0} error={errors.sort_order} placeholder="0" />
                                <CheckboxField name="is_active" label="Tampilkan di website" checked={screenshot?.is_active ?? true} />
                                <div className="flex justify-end">
                                    <Button type="submit" disabled={processing} className="h-11 rounded-full px-6 font-semibold shadow-none">
                                        {processing ? <Spinner /> : <Save />}
                                        Simpan screenshot
                                    </Button>
                                </div>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}
