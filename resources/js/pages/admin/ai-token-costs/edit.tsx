import { Form, Head } from '@inertiajs/react';
import { Save } from 'lucide-react';
import { edit, update } from '@/actions/App/Http/Controllers/Admin/AiTokenCostController';
import { TextField } from '@/components/admin/setting-fields';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { ADMIN_FIELD_STYLES } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminAiTokenCostsProps } from '@/types';

export default function EditAiTokenCosts({ features }: AdminAiTokenCostsProps) {
    return (
        <>
            <Head title="Potongan Token" />

            <div className="flex max-w-3xl min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader title="Potongan Token" description="Token yang dipotong untuk tiap fitur AI. Berlaku langsung untuk pemakaian berikutnya." breadcrumbs={[{ title: 'Potongan Token', href: edit() }]} />

                <Form {...update.form()} options={{ preserveScroll: true }} className={cn('grid gap-5 rounded-2xl bg-card p-5 sm:p-6 md:grid-cols-2', ADMIN_FIELD_STYLES)}>
                    {({ processing, errors }) => (
                        <>
                            {features.map((feature) => (
                                <TextField
                                    key={feature.key}
                                    name={feature.key}
                                    type="number"
                                    inputMode="numeric"
                                    min={0}
                                    max={10000}
                                    label={`${feature.label} (token)`}
                                    value={feature.cost}
                                    error={errors[feature.key]}
                                    hint={feature.description}
                                    required
                                    placeholder="0"
                                />
                            ))}
                            <div className="flex justify-end md:col-span-2">
                                <Button type="submit" disabled={processing} className="h-11 rounded-full px-6 font-semibold shadow-none">
                                    {processing ? <Spinner data-icon="inline-start" /> : <Save data-icon="inline-start" />}
                                    Simpan potongan
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}
