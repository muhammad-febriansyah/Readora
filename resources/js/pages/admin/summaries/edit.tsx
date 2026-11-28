import { Form, Head, Link, router, useHttp, usePage, usePoll } from '@inertiajs/react';
import { ArrowDown, ArrowLeft, ArrowUp, Lightbulb, Plus, Save, Sparkles, Trash2 } from 'lucide-react';
import type { ComponentProps } from 'react';
import { useEffect, useRef, useState } from 'react';
import { edit as editBook, index as booksIndex } from '@/actions/App/Http/Controllers/Admin/BookController';
import { store as storeAudio } from '@/actions/App/Http/Controllers/Admin/SummaryAudioController';
import { store as storeClosing } from '@/actions/App/Http/Controllers/Admin/SummaryClosingController';
import { destroy, edit, update } from '@/actions/App/Http/Controllers/Admin/SummaryTranslationController';
import { ConfirmDialog } from '@/components/admin/confirm-dialog';
import { RowActions } from '@/components/admin/row-actions';
import { SelectField } from '@/components/admin/setting-fields';
import { RichTextField } from '@/components/admin/rich-text-field';
import { SummaryDraftPanel } from '@/components/admin/summary-draft-panel';
import { FormLabel } from '@/components/form-label';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { ADMIN_FIELD_STYLES, AUDIO_STATUS_LABELS, BOOK_STATUS_LABELS } from '@/lib/admin';
import { AUDIO_STATUS_TONES } from '@/lib/badge-tones';
import { cn } from '@/lib/utils';
import type { AdminSummaryDraft, AdminSummaryEditorProps } from '@/types';

type EditableChapter = {
    key: number;
    title: string;
    content: string;
};

const AUDIO_POLL_MILLISECONDS = 4000;

const MAX_KEY_POINTS = 10;

type EditableKeyPoint = {
    key: number;
    text: string;
};

/** Key points keep only bold and italic, edited as **bold** and *italic* in a plain input. */
function keyPointToText(html: string): string {
    const marked = html.replace(/<strong>(.*?)<\/strong>/gi, '**$1**').replace(/<em>(.*?)<\/em>/gi, '*$1*').replace(/<[^>]+>/g, '');
    const decoder = document.createElement('textarea');
    decoder.innerHTML = marked;

    return decoder.value;
}

function keyPointToHtml(text: string): string {
    const escaped = text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

    return escaped.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>').replace(/\*(.+?)\*/g, '<em>$1</em>');
}

function toEditableKeyPoints(points: string[]): EditableKeyPoint[] {
    return points.map((point, index) => ({ key: index, text: keyPointToText(point) }));
}

function plainText(html: string): string {
    return html.replace(/<[^>]+>/g, ' ').replace(/&nbsp;/g, ' ').replace(/\s+/g, ' ').trim();
}

function countWords(text: string): number {
    const trimmed = text.replace(/<[^>]+>/g, ' ').replace(/&nbsp;/g, ' ').trim();

    return trimmed === '' ? 0 : trimmed.split(/\s+/u).length;
}

function ClosingButton({ isProcessing, isDisabled, ...props }: { isProcessing: boolean; isDisabled: boolean } & ComponentProps<typeof Button>) {
    return (
        <Button type="button" variant="outline" className="h-10 rounded-full bg-background shadow-none" disabled={isProcessing || isDisabled} {...props}>
            {isProcessing ? <Spinner /> : <Sparkles />}
            {isProcessing ? 'AI menulis…' : 'Buat dengan AI'}
        </Button>
    );
}

export default function EditSummary({ book, summary, locale, translation, savedChapters, savedClosing, draft, aiReady, writingStyles, defaultWritingStyle, autoChapterCount, chapterLimits, wordsPerMinute, voiceRequired }: AdminSummaryEditorProps) {
    const nextKey = useRef(savedChapters.length + 1);
    const [status, setStatus] = useState<string>(translation.status);
    const [generateError, setGenerateError] = useState<string | undefined>();
    const { url: pageUrl } = usePage();
    const [chapters, setChapters] = useState<EditableChapter[]>(() => {
        if (savedChapters.length > 0) {
            return savedChapters.map((chapter, index) => ({ key: index, ...chapter }));
        }

        // The setup step passes the chosen chapter count so a manual text-only summary opens with that many chapters.
        const requested = Number(new URLSearchParams(pageUrl.split('?')[1] ?? '').get('chapters'));
        const count = Number.isInteger(requested) ? Math.min(12, Math.max(1, requested)) : 1;
        nextKey.current = count + 1;

        return Array.from({ length: count }, (_, index) => ({ key: index, title: '', content: '' }));
    });

    const nextKeyPoint = useRef(savedClosing.key_points.length + 1);
    const [keyPoints, setKeyPoints] = useState<EditableKeyPoint[]>(() => toEditableKeyPoints(savedClosing.key_points));
    const [reflection, setReflection] = useState(savedClosing.reflection ?? '');
    const [reflectionVersion, setReflectionVersion] = useState(0);
    const [focusedKeyPoint, setFocusedKeyPoint] = useState<number | null>(null);
    const [closingError, setClosingError] = useState<string | undefined>();
    const closingHttp = useHttp<{ chapters: { title: string; content: string }[]; style: string | null }, { key_points: string[]; reflection: string | null }>({ chapters: [], style: null });

    const { start: startPolling, stop: stopPolling } = usePoll(AUDIO_POLL_MILLISECONDS, { only: ['translation'] }, { autoStart: false });
    const wasDraftRunning = useRef(Boolean(draft?.is_running));
    const isDraftRunning = Boolean(draft?.is_running);
    const isEditorEmpty = chapters.every((chapter) => chapter.title.trim() === '' && countWords(chapter.content) === 0);

    useEffect(() => {
        if (wasDraftRunning.current && !isDraftRunning && draft?.status === 'applied') {
            router.reload({ only: ['translation', 'savedChapters', 'savedClosing'] });
        }

        wasDraftRunning.current = isDraftRunning;
    }, [isDraftRunning, draft?.status]);

    useEffect(() => {
        if (savedChapters.length > 0 && isEditorEmpty) {
            nextKey.current = savedChapters.length + 1;
            setChapters(savedChapters.map((chapter, index) => ({ key: index, ...chapter })));
            nextKeyPoint.current = savedClosing.key_points.length + 1;
            setKeyPoints(toEditableKeyPoints(savedClosing.key_points));
            setReflection(savedClosing.reflection ?? '');
            setReflectionVersion((version) => version + 1);
        }
        // Only an AI draft landing in an untouched editor should replace its content.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [savedChapters]);

    useEffect(() => {
        if (!translation.audio_in_progress) {
            return;
        }

        startPolling();

        return () => stopPolling();
    }, [translation.audio_in_progress, startPolling, stopPolling]);

    const routeArgs = { book: book.id, summary: summary.id, locale: locale.value };
    const hasUnsavedText =
        JSON.stringify(chapters.map(({ title, content }) => [title.trim(), content.trim()])) !== JSON.stringify(savedChapters.map(({ title, content }) => [title.trim(), content.trim()])) ||
        plainText(reflection) !== plainText(savedClosing.reflection ?? '');
    const hasChapterText = chapters.some((chapter) => chapter.title.trim() !== '' && countWords(chapter.content) > 0);
    const hasClosing = keyPoints.some((point) => point.text.trim() !== '') || plainText(reflection) !== '';
    const totalWords = chapters.reduce((total, chapter) => total + countWords(chapter.content), 0);
    const targetWords = summary.duration_minutes * wordsPerMinute;
    const progress = Math.min(100, Math.round((totalWords / targetWords) * 100));

    function updateChapter(key: number, field: 'title' | 'content', value: string): void {
        setChapters((current) => current.map((chapter) => (chapter.key === key ? { ...chapter, [field]: value } : chapter)));
    }

    function addChapter(): void {
        const key = nextKey.current;
        nextKey.current += 1;
        setChapters((current) => [...current, { key, title: '', content: '' }]);
    }

    function applyDraft(draftToUse: AdminSummaryDraft): void {
        nextKeyPoint.current = draftToUse.key_points.length + 1;
        setKeyPoints(toEditableKeyPoints(draftToUse.key_points));
        setReflection(draftToUse.reflection ?? '');
        setReflectionVersion((version) => version + 1);
        setChapters(
            draftToUse.chapters.map((chapter) => {
                const key = nextKey.current;
                nextKey.current += 1;

                return { key, title: chapter.title, content: chapter.content };
            }),
        );
    }

    async function generateClosing(): Promise<void> {
        setClosingError(undefined);
        closingHttp.transform(() => ({
            chapters: chapters.map(({ title, content }) => ({ title, content })),
            style: draft?.style ?? null,
        }));

        try {
            const closing = await closingHttp.submit(storeClosing(routeArgs));
            nextKeyPoint.current = closing.key_points.length + 1;
            setKeyPoints(toEditableKeyPoints(closing.key_points));
            setReflection(closing.reflection ?? '');
            setReflectionVersion((version) => version + 1);
        } catch {
            const errors = closingHttp.errors as Record<string, string | undefined>;
            setClosingError(errors.closing ?? errors.chapters ?? Object.values(errors).find(Boolean) ?? 'Gagal membuat poin utama dan refleksi. Coba lagi.');
        }
    }

    function addKeyPoint(): void {
        const key = nextKeyPoint.current;
        nextKeyPoint.current += 1;
        setKeyPoints((current) => [...current, { key, text: '' }]);
        setFocusedKeyPoint(key);
    }

    function moveChapter(index: number, offset: number): void {
        setChapters((current) => {
            const reordered = [...current];
            const [chapter] = reordered.splice(index, 1);
            reordered.splice(index + offset, 0, chapter);

            return reordered;
        });
    }

    return (
        <>
            <Head title={`Ringkasan ${summary.duration_minutes} menit`} />

            <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title={book.title}
                    description={`Ringkasan ${summary.duration_minutes} menit, bahasa ${locale.label}`}
                    breadcrumbs={[
                        { title: 'Buku', href: booksIndex() },
                        { title: book.title, href: editBook(book.id) },
                        { title: `Ringkasan ${summary.duration_minutes} menit (${locale.label})`, href: edit(routeArgs) },
                    ]}
                    actions={
                        <Button asChild variant="outline" className="h-11 rounded-full bg-card shadow-none">
                            <Link href={editBook(book.id)}>
                                <ArrowLeft />
                                Kembali ke buku
                            </Link>
                        </Button>
                    }
                />

                <Form {...update.form(routeArgs)} options={{ preserveScroll: true }} className={cn('grid min-w-0 items-start gap-5 lg:grid-cols-[minmax(0,1fr)_300px]', ADMIN_FIELD_STYLES)}>
                    {({ processing, errors }) => (
                        <>
                            <div className="grid min-w-0 gap-4">
                                <InputError message={errors.chapters} />

                                {chapters.map((chapter, index) => (
                                    <section key={chapter.key} className="grid gap-4 rounded-2xl bg-card p-5" aria-label={`Bab ${index + 1}`}>
                                        <div className="flex items-center justify-between gap-2">
                                            <h2 className="text-base font-semibold">Bab {index + 1}</h2>
                                            <RowActions
                                                label={`Aksi bab ${index + 1}`}
                                                actions={[
                                                    { label: 'Naikkan', icon: ArrowUp, isDisabled: index === 0, onSelect: () => moveChapter(index, -1) },
                                                    { label: 'Turunkan', icon: ArrowDown, isDisabled: index === chapters.length - 1, onSelect: () => moveChapter(index, 1) },
                                                    {
                                                        label: 'Hapus bab',
                                                        icon: Trash2,
                                                        isDestructive: true,
                                                        isDisabled: chapters.length === 1,
                                                        onSelect: () => setChapters((current) => current.filter((item) => item.key !== chapter.key)),
                                                    },
                                                ]}
                                            />
                                        </div>

                                        <div className="grid gap-2">
                                            <FormLabel htmlFor={`chapter-title-${chapter.key}`} required>
                                                Judul bab
                                            </FormLabel>
                                            <Input
                                                id={`chapter-title-${chapter.key}`}
                                                name={`chapters[${index}][title]`}
                                                value={chapter.title}
                                                maxLength={255}
                                                required
                                                placeholder="Contoh: Kekuatan kebiasaan kecil"
                                                aria-invalid={Boolean(errors[`chapters.${index}.title`])}
                                                onChange={(event) => updateChapter(chapter.key, 'title', event.target.value)}
                                            />
                                            <InputError message={errors[`chapters.${index}.title`]} />
                                        </div>

                                        <RichTextField
                                            name={`chapters[${index}][content]`}
                                            label="Isi bab"
                                            value={chapter.content}
                                            error={errors[`chapters.${index}.content`]}
                                            markRequired
                                            hint={`${countWords(chapter.content).toLocaleString('id-ID')} kata`}
                                            placeholder="Tulis isi ringkasan untuk bab ini"
                                            minHeightClass="min-h-56"
                                            onChange={(html) => updateChapter(chapter.key, 'content', html)}
                                        />
                                    </section>
                                ))}

                                <Button type="button" variant="outline" className="h-11 rounded-full border-dashed bg-card shadow-none" onClick={addChapter}>
                                    <Plus />
                                    Tambah bab
                                </Button>

                                <section className="grid gap-4 rounded-2xl bg-card p-5" aria-labelledby="key-points-heading">
                                    <div className="flex flex-wrap items-start gap-3">
                                        <span className="flex size-9 shrink-0 items-center justify-center rounded-xl bg-accent text-accent-foreground">
                                            <Lightbulb className="size-4" aria-hidden />
                                        </span>
                                        <div className="min-w-0 flex-1">
                                            <h2 id="key-points-heading" className="text-base font-semibold">
                                                Poin utama
                                            </h2>
                                            <p className="text-sm text-muted-foreground">
                                                5–7 hal terpenting dari buku, satu kalimat per poin. Tulis *miring* untuk istilah asing dan **tebal** untuk penekanan.
                                            </p>
                                        </div>
                                        {aiReady &&
                                            (hasClosing ? (
                                                <ConfirmDialog
                                                    trigger={<ClosingButton isProcessing={closingHttp.processing} isDisabled={!hasChapterText} />}
                                                    title="Ganti poin utama dan refleksi?"
                                                    description="AI menulis ulang poin utama dan refleksi penutup dari bab yang ada di editor sekarang. Isi yang lama diganti, dan baru tersimpan setelah kamu menekan Simpan ringkasan."
                                                    confirmLabel="Buat dengan AI"
                                                    confirmIcon={Sparkles}
                                                    confirmVariant="default"
                                                    onConfirm={() => void generateClosing()}
                                                />
                                            ) : (
                                                <ClosingButton isProcessing={closingHttp.processing} isDisabled={!hasChapterText} onClick={() => void generateClosing()} />
                                            ))}
                                    </div>
                                    {closingHttp.processing && <p className="text-xs text-muted-foreground">AI sedang menulis poin utama dan refleksi penutup dari bab di editor. Biasanya 10–30 detik.</p>}
                                    <InputError message={closingError} />
                                    {keyPoints.length > 0 && (
                                        <ol className="grid gap-2">
                                            {keyPoints.map((point, index) => (
                                                <li key={point.key} className="flex items-center gap-2">
                                                    <span className="flex size-7 shrink-0 items-center justify-center rounded-full bg-background text-xs font-semibold text-muted-foreground tabular-nums">{index + 1}</span>
                                                    <input type="hidden" name={`key_points[${index}]`} value={keyPointToHtml(point.text)} />
                                                    <Input
                                                        value={point.text}
                                                        autoFocus={point.key === focusedKeyPoint}
                                                        maxLength={400}
                                                        placeholder="Contoh: Sistem yang baik lebih menentukan hasil daripada target."
                                                        aria-label={`Poin utama ${index + 1}`}
                                                        aria-invalid={Boolean(errors[`key_points.${index}`])}
                                                        onChange={(event) => setKeyPoints((current) => current.map((item) => (item.key === point.key ? { ...item, text: event.target.value } : item)))}
                                                    />
                                                    <Button type="button" variant="ghost" size="icon" aria-label={`Hapus poin ${index + 1}`} onClick={() => setKeyPoints((current) => current.filter((item) => item.key !== point.key))}>
                                                        <Trash2 />
                                                    </Button>
                                                </li>
                                            ))}
                                        </ol>
                                    )}
                                    <InputError message={errors.key_points ?? Object.entries(errors).find(([field]) => field.startsWith('key_points.'))?.[1]} />
                                    {keyPoints.length < MAX_KEY_POINTS && (
                                        <Button type="button" variant="outline" className="h-10 w-fit rounded-full border-dashed bg-background shadow-none" onClick={addKeyPoint}>
                                            <Plus />
                                            Tambah poin
                                        </Button>
                                    )}
                                </section>

                                <section className="grid gap-4 rounded-2xl bg-card p-5" aria-label="Refleksi penutup">
                                    <RichTextField
                                        key={reflectionVersion}
                                        name="reflection"
                                        label="Refleksi penutup"
                                        value={reflection}
                                        error={errors.reflection}
                                        hint="Penutup 120–220 kata setelah bab terakhir: apa arti buku ini bagi pembaca, diakhiri pertanyaan atau langkah pertama. Ikut dibacakan di akhir voice. Boleh dikosongkan."
                                        placeholder="Tulis refleksi penutup"
                                        minHeightClass="min-h-40"
                                        onChange={setReflection}
                                    />
                                </section>
                            </div>

                            <aside className="grid min-w-0 gap-5 rounded-2xl bg-card p-5 lg:sticky lg:top-4">
                                <div>
                                    <div className="flex items-baseline justify-between gap-2">
                                        <p className="text-sm font-medium">Panjang teks</p>
                                        <p className="text-xs text-muted-foreground tabular-nums">
                                            {totalWords.toLocaleString('id-ID')} / {targetWords.toLocaleString('id-ID')} kata
                                        </p>
                                    </div>
                                    <div className="mt-2 h-2 overflow-hidden rounded-full bg-background" role="progressbar" aria-valuenow={progress} aria-valuemin={0} aria-valuemax={100} aria-label="Panjang teks terhadap target">
                                        <div className="h-full rounded-full bg-primary transition-[width]" style={{ width: `${progress}%` }} />
                                    </div>
                                    <p className="mt-2 text-xs text-muted-foreground">Target {summary.duration_minutes} menit dengan {wordsPerMinute} kata per menit.</p>
                                </div>

                                <SummaryDraftPanel
                                    routeArgs={routeArgs}
                                    draft={draft}
                                    aiReady={aiReady}
                                    durationMinutes={summary.duration_minutes}
                                    localeLabel={locale.label}
                                    hasEditorText={chapters.some((chapter) => chapter.title.trim() !== '' || chapter.content.trim() !== '')}
                                    writingStyles={writingStyles}
                                    defaultWritingStyle={defaultWritingStyle}
                                    autoChapterCount={autoChapterCount}
                                    chapterLimits={chapterLimits}
                                    onUse={applyDraft}
                                />

                                <div className="grid gap-3 rounded-xl bg-background p-3.5">
                                    <div className="flex items-center justify-between gap-2">
                                        <p className="text-sm font-medium">Voice AI</p>
                                        <Badge variant={translation.audio_status ? AUDIO_STATUS_TONES[translation.audio_status] : 'neutral'} className="rounded-full">
                                            {translation.audio_status ? AUDIO_STATUS_LABELS[translation.audio_status] : 'Belum dibuat'}
                                        </Badge>
                                    </div>

                                    {translation.audio_in_progress && (
                                        <p className="flex items-center gap-2 text-xs text-muted-foreground">
                                            <Spinner className="size-3.5" />
                                            Sedang dibuat. Status diperbarui otomatis.
                                        </p>
                                    )}
                                    {translation.audio_status === 'failed' && translation.audio_error && <p className="text-xs leading-relaxed text-destructive">{translation.audio_error}</p>}
                                    {translation.audio_status === 'stale' && <p className="text-xs leading-relaxed text-muted-foreground">Teks berubah setelah voice dibuat.</p>}

                                    {translation.audio_url && !translation.audio_in_progress && (
                                        <>
                                            <audio key={translation.audio_url} controls preload="none" src={translation.audio_url} className="h-9 w-full" aria-label="Putar voice ringkasan" />
                                            <p className="text-xs text-muted-foreground">Suara ini dibuat oleh AI.</p>
                                        </>
                                    )}

                                    {!aiReady ? (
                                        <p className="text-xs leading-relaxed text-muted-foreground">OPENAI_API_KEY belum terbaca. Isi di file .env lalu jalankan php artisan config:clear.</p>
                                    ) : !translation.exists || hasUnsavedText ? (
                                        <p className="text-xs leading-relaxed text-muted-foreground">Simpan ringkasan dulu sebelum membuat voice.</p>
                                    ) : (
                                        !translation.audio_in_progress && (
                                            <ConfirmDialog
                                                trigger={
                                                    <Button type="button" variant="outline" className="h-10 w-full rounded-full bg-card font-semibold shadow-none" data-test="generate-voice-button">
                                                        <Sparkles />
                                                        {translation.audio_url ? 'Buat ulang voice' : 'Buat voice'}
                                                    </Button>
                                                }
                                                title="Buat voice dengan OpenAI?"
                                                description={`Voice ${summary.duration_minutes} menit bahasa ${locale.label} akan dibuat dari teks tersimpan dan memakai kuota OpenAI kamu.`}
                                                confirmLabel="Buat voice"
                                                confirmVariant="default"
                                                onConfirm={() => {
                                                    setGenerateError(undefined);
                                                    router.post(storeAudio.url(routeArgs), {}, { preserveScroll: true, onError: (generateErrors) => setGenerateError(generateErrors.audio) });
                                                }}
                                            />
                                        )
                                    )}

                                    <InputError message={generateError} />
                                    {voiceRequired && translation.audio_status !== 'ready' && <p className="text-xs leading-relaxed text-muted-foreground">Voice wajib siap sebelum terbit.</p>}
                                </div>

                                <SelectField
                                    name="status"
                                    label="Status"
                                    value={status}
                                    onValueChange={setStatus}
                                    options={Object.entries(BOOK_STATUS_LABELS).map(([value, label]) => ({ value, label }))}
                                    placeholder="Pilih status"
                                    required
                                    error={errors.status}
                                />

                                <Button type="submit" disabled={processing} className="h-11 w-full rounded-full font-semibold shadow-none" data-test="save-summary-button">
                                    {processing ? <Spinner /> : <Save />}
                                    Simpan ringkasan
                                </Button>

                                {translation.exists && (
                                    <ConfirmDialog
                                        trigger={
                                            <Button type="button" variant="ghost" className="w-full text-destructive hover:bg-destructive/10 hover:text-destructive">
                                                <Trash2 />
                                                Hapus versi bahasa ini
                                            </Button>
                                        }
                                        title="Hapus ringkasan ini?"
                                        description={`Teks dan voice ${summary.duration_minutes} menit bahasa ${locale.label} akan terhapus permanen.`}
                                        confirmLabel="Hapus"
                                        onConfirm={() => router.delete(destroy.url(routeArgs))}
                                    />
                                )}
                            </aside>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}
