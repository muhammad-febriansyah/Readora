import { Form } from '@inertiajs/react';
import { Save } from 'lucide-react';
import { useState } from 'react';
import { store, update } from '@/actions/App/Http/Controllers/Admin/CouponController';
import { DateTimeField } from '@/components/admin/date-time-field';
import { RupiahField } from '@/components/admin/rupiah-field';
import { CheckboxField, SelectField, TextField } from '@/components/admin/setting-fields';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { ADMIN_FIELD_STYLES } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminCoupon } from '@/types';

const COUPON_TYPES = [
    { value: 'percent', label: 'Persen (%)' },
    { value: 'fixed', label: 'Nominal (Rp)' },
];

export function CouponForm({ coupon }: { coupon?: AdminCoupon }) {
    const [type, setType] = useState<string>(coupon?.type ?? 'percent');
    const formDefinition = coupon ? update.form(coupon.id) : store.form();

    return (
        <Form {...formDefinition} options={{ preserveScroll: true }} className={cn('grid gap-5 rounded-2xl bg-card p-5 sm:p-6 md:grid-cols-2', ADMIN_FIELD_STYLES)}>
            {({ processing, errors }) => (
                <>
                    <TextField name="code" label="Kode kupon" value={coupon?.code} error={errors.code} required maxLength={40} placeholder="HEMAT10" className="uppercase" />
                    <SelectField name="type" label="Jenis" value={type} onValueChange={setType} options={COUPON_TYPES} placeholder="Pilih jenis" required error={errors.type} />
                    {type === 'fixed' ? (
                        <RupiahField key="fixed" name="value" label="Diskon" value={coupon?.type === 'fixed' ? coupon.value : undefined} error={errors.value} required placeholder="20.000" />
                    ) : (
                        <TextField key="percent" name="value" type="number" min={1} max={100} label="Diskon (%)" value={coupon?.type === 'percent' ? coupon.value : undefined} error={errors.value} required placeholder="10" />
                    )}
                    <TextField name="max_redemptions" type="number" min={1} label="Batas pemakaian" value={coupon?.max_redemptions} error={errors.max_redemptions} placeholder="Kosongkan jika tanpa batas" />
                    <DateTimeField name="starts_at" label="Mulai" value={coupon?.starts_at} error={errors.starts_at} placeholder="Pilih tanggal mulai" />
                    <DateTimeField name="expires_at" label="Berakhir" value={coupon?.expires_at} error={errors.expires_at} placeholder="Pilih tanggal berakhir" defaultTime="23:59" />
                    <div className="md:col-span-2">
                        <CheckboxField name="is_active" label="Kupon aktif" checked={coupon?.is_active ?? true} />
                    </div>
                    <div className="flex justify-end md:col-span-2">
                        <Button type="submit" disabled={processing} className="h-11 rounded-full px-6 font-semibold shadow-none">
                            {processing ? <Spinner /> : <Save />}
                            {coupon ? 'Simpan kupon' : 'Buat kupon'}
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}
