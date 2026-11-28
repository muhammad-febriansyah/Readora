import { Form, useForm, usePoll } from '@inertiajs/react';
import { EyeOff, FileSearch, Save, Send, Sparkles, X } from 'lucide-react';
import { useState } from 'react';
import { store, update } from '@/actions/App/Http/Controllers/Admin/DeepDiveController';
import { FormLabel } from '@/components/form-label';
import InputError from '@/components/input-error';
import { LocaleFlag } from '@/components/locale-flag';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { ADMIN_FIELD_STYLES } from '@/lib/admin';
import { DEEP_DIVE_STATUS_TONES } from '@/lib/badge-tones';
import { cn } from '@/lib/utils';
import type { AdminDeepDive, AdminLocaleOption, DeepDiveStatus } from '@/types';

const DEEP_DIVE_POLL_MILLISECONDS = 4000;

const STATUS_LABELS: Record<DeepDiveStatus, string> = {
    queued: 'Antre',
    generating: 'Dibuat',
    draft: 'Draf',
    published: 'Terbit',
    failed: 'Gagal',
};

type DeepDivePanelProps = {
    bookId: number;
    locales: AdminLocaleOption[];
    deepDives: Partial<Record<AdminLocaleOption['value'], AdminDeepDive>>;
};

function DeepDivePoller() {
    usePoll(DEEP_DIVE_POLL_MILLISECONDS, { only: ['deepDives'] });

    return null;
}

function GenerateDialog({ bookId, locale, hasContent }: { bookId: number; locale: AdminLocaleOption; hasContent: boolean }) {
    const [isOpen, setIsOpen] = useState(false);

    return (
        <Dialog open={isOpen} onOpenChange={setIsOpen}>
            <DialogTrigger asChild>
                <Button type="button" size="sm" className="bg-violet-600 text-white shadow-none hover:bg-violet-700">
                    <Sparkles data-icon="inline-start" />
                    {hasContent ? 'Buat ulang' : 'Buat'}
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogTitle>Buat Deep Dive {locale.label}?</DialogTitle>
                <DialogDescription>
                    Proses ini memakai kuota OpenAI. {hasContent ? 'Draf lama akan diganti.' : 'Hasilnya masuk sebagai draf untuk ditinjau.'}
                </DialogDescription>
                <Form {...store.form({ book: bookId, locale: locale.value })} options={{ preserveScroll: true }} onSuccess={() => setIsOpen(false)}>
                    {({ processing, errors }) => (
                        <div className="flex flex-col gap-4">
                            <InputError message={errors.deep_dive} />
                            <DialogFooter className="gap-2">
                                <DialogClose asChild>
                                    <Button type="button" variant="secondary">
                                        <X />
                                        Batal
                                    </Button>
                                </DialogClose>
                                <Button type="submit" disabled={processing}>
                                    {processing ? <Spinner /> : <Sparkles />}
                                    Buat Deep Dive
                                </Button>
                            </DialogFooter>
                        </div>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

function ReviewDialog({ bookId, locale, report }: { bookId: number; locale: AdminLocaleOption; report: AdminDeepDive }) {
    const [isOpen, setIsOpen] = useState(false);
    const form = useForm({ content: report.content ?? '' });
    const fieldId = `deep-dive-${locale.value}`;
    const isPublished = report.status === 'published';

    function save(shouldPublish: boolean): void {
        form.transform((data) => ({ ...data, is_published: shouldPublish }));
        form.submit(update({ book: bookId, locale: locale.value }), { preserveScroll: true, onSuccess: () => setIsOpen(false) });
    }

    return (
        <Dialog open={isOpen} onOpenChange={setIsOpen}>
            <DialogTrigger asChild>
                <Button type="button" variant="ghost" size="sm" className="text-violet-700 hover:bg-violet-100 hover:text-violet-800">
                    <FileSearch data-icon="inline-start" />
                    Tinjau
                </Button>
            </DialogTrigger>
            <DialogContent className="sm:max-w-3xl">
                <DialogTitle>Tinjau Deep Dive {locale.label}</DialogTitle>
                <DialogDescription>Teks ini dibuat AI. Periksa fakta dan hak cipta sebelum terbit.</DialogDescription>
                <div className={cn('flex flex-col gap-2', ADMIN_FIELD_STYLES)}>
                    <FormLabel htmlFor={fieldId} required>
                        Isi Deep Dive
                    </FormLabel>
                    <Textarea
                        id={fieldId}
                        value={form.data.content}
                        onChange={(event) => form.setData('content', event.target.value)}
                        rows={16}
                        maxLength={60000}
                        required
                        aria-invalid={Boolean(form.errors.content)}
                        placeholder="Tulis isi Deep Dive dalam Markdown"
                        className="max-h-[55vh]"
                    />
                    <InputError message={form.errors.content} />
                </div>
                <DialogFooter className="gap-2">
                    <Button type="button" variant="secondary" disabled={form.processing} onClick={() => save(false)}>
                        {isPublished ? <EyeOff /> : <Save />}
                        {isPublished ? 'Batalkan terbit' : 'Simpan draf'}
                    </Button>
                    <Button type="button" disabled={form.processing} onClick={() => save(true)}>
                        {form.processing ? <Spinner /> : isPublished ? <Save /> : <Send />}
                        {isPublished ? 'Simpan' : 'Terbitkan'}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

/** Left border color per language, matching the language badge colors. */
const LOCALE_ACCENTS: Record<string, string> = {
    id: 'border-l-rose-400',
    en: 'border-l-blue-400',
    ms: 'border-l-amber-400',
};

export function DeepDivePanel({ bookId, locales, deepDives }: DeepDivePanelProps) {
    const hasRunningReport = locales.some((locale) => deepDives[locale.value]?.is_running);

    return (
        <section className="flex min-w-0 flex-col gap-4 rounded-2xl bg-violet-50 p-4 ring-1 ring-violet-200 sm:p-5">
            {hasRunningReport && <DeepDivePoller />}
            <div className="flex items-start gap-3">
                <span className="flex size-10 shrink-0 items-center justify-center rounded-xl bg-violet-600 text-white shadow-sm">
                    <Sparkles className="size-5" aria-hidden="true" />
                </span>
                <div className="flex min-w-0 flex-col gap-1">
                    <h2 className="flex items-center gap-2 text-base font-semibold">
                        Deep Dive AI
                        <Badge variant="violet" className="rounded-full">
                            Khusus member
                        </Badge>
                    </h2>
                    <p className="text-sm text-muted-foreground">Analisis lanjutan yang dibuat dari ringkasan yang sudah terbit.</p>
                </div>
            </div>
            <div className="grid gap-3 md:grid-cols-3">
                {locales.map((locale) => {
                    const report = deepDives[locale.value];
                    const canReview = report?.status === 'draft' || report?.status === 'published';

                    return (
                        <div key={locale.value} className={cn('flex min-w-0 flex-col gap-3 rounded-xl border-l-4 bg-card p-3.5 shadow-xs', LOCALE_ACCENTS[locale.value] ?? 'border-l-border')}>
                            <div className="flex items-center justify-between gap-2">
                                <span className="flex min-w-0 items-center gap-2 text-sm font-medium">
                                    <LocaleFlag locale={locale.value} />
                                    <span className="truncate">{locale.label}</span>
                                </span>
                                <Badge variant={report ? DEEP_DIVE_STATUS_TONES[report.status] : 'neutral'} className="rounded-full">
                                    {report ? STATUS_LABELS[report.status] : 'Belum ada'}
                                </Badge>
                            </div>
                            {report?.error_message && <p className="text-xs text-destructive">{report.error_message}</p>}
                            <div className="flex flex-wrap items-center gap-2">
                                {report?.is_running ? (
                                    <span className="flex items-center gap-2 text-sm text-muted-foreground">
                                        <Spinner />
                                        Sedang dibuat
                                    </span>
                                ) : (
                                    report?.status !== 'published' && <GenerateDialog bookId={bookId} locale={locale} hasContent={Boolean(report?.content)} />
                                )}
                                {canReview && <ReviewDialog key={report.updated_at} bookId={bookId} locale={locale} report={report} />}
                            </div>
                        </div>
                    );
                })}
            </div>
        </section>
    );
}
