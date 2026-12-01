import { Form, Head, Link } from '@inertiajs/react';
import { ArrowLeft, Save } from 'lucide-react';
import { useState } from 'react';
import { create, edit, index, store, update } from '@/actions/App/Http/Controllers/Admin/AiTopUpPackageController';
import { RupiahField } from '@/components/admin/rupiah-field';
import { CheckboxField, TextareaField, TextField } from '@/components/admin/setting-fields';
import { SlugField } from '@/components/admin/slug-field';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { ADMIN_FIELD_STYLES } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminAiFeature, AdminAiTopUpFormProps } from '@/types';

/** For example "Cukup untuk 100 × Chat Libbi", leaving out features that cost nothing. */
function usageHint(tokens: number, features: AdminAiFeature[]): string {
    const uses = features.filter((feature) => feature.cost > 0).map((feature) => `${Math.floor(tokens / feature.cost).toLocaleString('id-ID')} × ${feature.label}`);

    return tokens > 0 && uses.length > 0 ? `Cukup untuk ${uses.join(' atau ')}.` : 'Token tidak punya masa berlaku.';
}

export default function AiTopUpForm({ package: topUp, features }: AdminAiTopUpFormProps) {
    const [name, setName] = useState(topUp?.name ?? '');
    const [tokens, setTokens] = useState(topUp?.tokens ?? 0);
    const title = topUp?.name ?? 'Tambah paket top up';

    return (
        <>
            <Head title={title} />

            <div className="flex max-w-3xl min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title={title}
                    description="Atur jumlah token dan harga paket"
                    breadcrumbs={[
                        { title: 'Top Up AI', href: index() },
                        { title, href: topUp ? edit(topUp.id) : create() },
                    ]}
                />

                <Form {...(topUp ? update.form(topUp.id) : store.form())} options={{ preserveScroll: true }} className={cn('grid gap-5 rounded-2xl bg-card p-5 sm:p-6 md:grid-cols-2', ADMIN_FIELD_STYLES)}>
                    {({ processing, errors }) => (
                        <>
                            <TextField name="name" label="Nama paket" value={topUp?.name} error={errors.name} required maxLength={80} placeholder="Contoh: Paket Hemat" onChange={(event) => setName(event.target.value)} />
                            <SlugField key={topUp?.slug ?? 'new'} source={name} sourceLabel="nama paket" value={topUp?.slug} error={errors.slug} maxLength={80} placeholder="paket-hemat" />
                            <div className="md:col-span-2">
                                <TextareaField name="description" label="Deskripsi" value={topUp?.description} error={errors.description} maxLength={500} rows={3} placeholder="Keterangan singkat paket ini" />
                            </div>
                            <TextField
                                name="tokens"
                                type="number"
                                inputMode="numeric"
                                min={1}
                                max={1000000}
                                label="Jumlah token"
                                value={topUp?.tokens}
                                error={errors.tokens}
                                hint={usageHint(tokens, features)}
                                required
                                placeholder="100"
                                onChange={(event) => setTokens(Number(event.target.value))}
                            />
                            <TextField name="sort_order" type="number" min={0} max={999} label="Urutan" value={topUp?.sort_order ?? 0} error={errors.sort_order} hint="Angka kecil tampil lebih dulu." placeholder="0" />
                            <RupiahField name="price" label="Harga" value={topUp?.price} error={errors.price} required placeholder="25.000" />
                            <RupiahField name="compare_at_price" label="Harga coret" value={topUp?.compare_at_price} error={errors.compare_at_price} placeholder="40.000" hint="Harga asli yang ditampilkan dicoret." />
                            <div className="md:col-span-2">
                                <CheckboxField name="is_active" label="Paket aktif" description="Paket aktif tampil di aplikasi." checked={topUp?.is_active ?? true} />
                            </div>
                            <div className="flex flex-wrap justify-end gap-2 md:col-span-2">
                                <Button asChild variant="ghost" className="h-11 rounded-full px-5 font-semibold">
                                    <Link href={index()}>
                                        <ArrowLeft data-icon="inline-start" />
                                        Kembali
                                    </Link>
                                </Button>
                                <Button type="submit" disabled={processing} className="h-11 rounded-full px-6 font-semibold shadow-none">
                                    {processing ? <Spinner data-icon="inline-start" /> : <Save data-icon="inline-start" />}
                                    {topUp ? 'Simpan paket' : 'Buat paket'}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}
