import { Form, Head } from '@inertiajs/react';
import { CheckCircle2, Mic } from 'lucide-react';
import { useState } from 'react';
import { index, setDefault } from '@/actions/App/Http/Controllers/Admin/VoiceSampleController';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import type { AdminVoiceSamplesPageProps } from '@/types';

export default function VoiceSamplesIndex({ locales, voices }: AdminVoiceSamplesPageProps) {
    const [activeLocale, setActiveLocale] = useState(locales.find((locale) => locale.samples.length > 0)?.value ?? locales[0]?.value ?? 'id');
    const locale = locales.find((item) => item.value === activeLocale) ?? locales[0];
    const recordedVoices = voices.filter((voice) => locale?.samples.some((sample) => sample.voice === voice.value));

    return (
        <>
            <Head title="Contoh Suara" />
            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title="Contoh Suara"
                    description="Dengarkan narator yang sama membacakan satu paragraf dalam beberapa gaya, lalu pilih suara utama. Gaya bicara tiap buku mengikuti temanya."
                    breadcrumbs={[{ title: 'Contoh Suara', href: index() }]}
                />

                <Tabs value={activeLocale} onValueChange={(value) => setActiveLocale(value as typeof activeLocale)}>
                    <TabsList className="h-11 rounded-full p-1">
                        {locales.map((item) => (
                            <TabsTrigger key={item.value} value={item.value} className="rounded-full px-4">
                                {item.label}
                                <span className="text-xs text-muted-foreground">{item.samples.length}</span>
                            </TabsTrigger>
                        ))}
                    </TabsList>
                </Tabs>

                {recordedVoices.length === 0 ? (
                    <section className="rounded-2xl bg-card p-5">
                        <EmptyState
                            icon={Mic}
                            title="Belum ada contoh suara"
                            description={`Jalankan di server: php artisan readora:voice-samples --locale=${activeLocale}`}
                        />
                    </section>
                ) : (
                    <div className="grid gap-4 lg:grid-cols-2">
                        {recordedVoices.map((voice) => {
                            const isCurrent = locale?.current_voice === voice.value;

                            return (
                                <section key={voice.value} className="flex flex-col gap-4 rounded-2xl bg-card p-5">
                                    <div className="flex items-start justify-between gap-3">
                                        <div>
                                            <h2 className="flex items-center gap-2 text-lg font-semibold">
                                                {voice.label}
                                                {isCurrent && (
                                                    <Badge className="gap-1 rounded-full">
                                                        <CheckCircle2 className="size-3.5" />
                                                        Suara utama
                                                    </Badge>
                                                )}
                                            </h2>
                                            <p className="text-sm text-muted-foreground">{voice.description}</p>
                                        </div>
                                        {!isCurrent && (
                                            <Form {...setDefault.form()} options={{ preserveScroll: true }}>
                                                {({ processing }) => (
                                                    <>
                                                        <input type="hidden" name="voice" value={voice.value} />
                                                        <Button type="submit" variant="outline" disabled={processing} className="h-10 rounded-full px-4 shadow-none">
                                                            {processing ? <Spinner /> : <CheckCircle2 />}
                                                            Jadikan suara utama
                                                        </Button>
                                                    </>
                                                )}
                                            </Form>
                                        )}
                                    </div>
                                    <div className="grid gap-3">
                                        {locale?.samples
                                            .filter((sample) => sample.voice === voice.value)
                                            .map((sample) => (
                                                <div key={sample.style} className="grid gap-1.5 rounded-xl bg-muted/50 p-3">
                                                    <span className="text-sm font-medium">{sample.style_label}</span>
                                                    <audio controls preload="none" src={sample.url} className="h-10 w-full" />
                                                </div>
                                            ))}
                                    </div>
                                </section>
                            );
                        })}
                    </div>
                )}
            </div>
        </>
    );
}
