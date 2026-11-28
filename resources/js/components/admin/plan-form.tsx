import { Form } from '@inertiajs/react';
import { Save } from 'lucide-react';
import { useState } from 'react';
import { store, update } from '@/actions/App/Http/Controllers/Admin/MembershipPlanController';
import { RupiahField } from '@/components/admin/rupiah-field';
import { CheckboxField, TextareaField, TextField } from '@/components/admin/setting-fields';
import { SlugField } from '@/components/admin/slug-field';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { ADMIN_FIELD_STYLES } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminPlan } from '@/types';

export function PlanForm({ plan }: { plan?: AdminPlan }) {
    const [name, setName] = useState(plan?.name ?? '');
    const formDefinition = plan ? update.form(plan.id) : store.form();

    return (
        <Form {...formDefinition} options={{ preserveScroll: true }} className={cn('grid gap-5 rounded-2xl bg-card p-5 sm:p-6 md:grid-cols-2', ADMIN_FIELD_STYLES)}>
            {({ processing, errors }) => (
                <>
                    <TextField name="name" label="Nama paket" value={plan?.name} error={errors.name} required maxLength={80} placeholder="Contoh: Lifetime Solo" onChange={(event) => setName(event.target.value)} />
                    <SlugField key={plan?.slug ?? 'new'} source={name} sourceLabel="nama paket" value={plan?.slug} error={errors.slug} maxLength={80} placeholder="lifetime-solo" />
                    <div className="md:col-span-2">
                        <TextareaField name="description" label="Deskripsi" value={plan?.description} error={errors.description} maxLength={500} rows={3} placeholder="Manfaat paket ini" />
                    </div>
                    <RupiahField name="price" label="Harga" value={plan?.price} error={errors.price} required placeholder="99.500" />
                    <RupiahField name="compare_at_price" label="Harga coret" value={plan?.compare_at_price} error={errors.compare_at_price} placeholder="650.000" hint="Harga asli yang ditampilkan dicoret." />
                    <TextField name="seats" type="number" min={1} max={10} label="Jumlah akun" value={plan?.seats ?? 1} error={errors.seats} required placeholder="1" />
                    <TextField name="duration_days" type="number" min={1} label="Durasi (hari)" value={plan?.duration_days} error={errors.duration_days} placeholder="Kosongkan untuk lifetime" hint="Kosong berarti akses selamanya." />
                    <TextField name="sort_order" type="number" min={0} label="Urutan" value={plan?.sort_order ?? 0} error={errors.sort_order} placeholder="0" />
                    <CheckboxField name="is_active" label="Paket aktif" description="Paket aktif tampil di aplikasi." checked={plan?.is_active ?? true} />
                    <div className="flex justify-end md:col-span-2">
                        <Button type="submit" disabled={processing} className="h-11 rounded-full px-6 font-semibold shadow-none">
                            {processing ? <Spinner /> : <Save />}
                            {plan ? 'Simpan paket' : 'Buat paket'}
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}
