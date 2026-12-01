import { Form } from '@inertiajs/react';
import { Save } from 'lucide-react';
import AiTokenCostController from '@/actions/App/Http/Controllers/Admin/AiTokenCostController';
import { TextField } from '@/components/admin/setting-fields';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import type { AdminAiFeature } from '@/types';

/** Sets how many tokens the app deducts each time a member uses an AI feature. */
export function TokenCostForm({ features }: { features: AdminAiFeature[] }) {
    return (
        <Form {...AiTokenCostController.form()} options={{ preserveScroll: true }} className="grid gap-5">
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
                    <Button type="submit" disabled={processing} className="h-11 w-full rounded-full font-semibold shadow-none">
                        {processing ? <Spinner data-icon="inline-start" /> : <Save data-icon="inline-start" />}
                        Simpan potongan
                    </Button>
                </>
            )}
        </Form>
    );
}
