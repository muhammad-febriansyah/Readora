import { router, usePoll } from '@inertiajs/react';
import { FileInput, ListChecks, RotateCcw, Sparkles, Trash2, TriangleAlert } from 'lucide-react';
import { useEffect, useState } from 'react';
import {
    destroy as destroyDraft,
    store as storeDraft,
} from '@/actions/App/Http/Controllers/Admin/SummaryDraftController';
import { ConfirmDialog } from '@/components/admin/confirm-dialog';
import { DraftReviewDialog, KNOWLEDGE_LABELS } from '@/components/admin/draft-review-dialog';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { AI_KNOWLEDGE_TONES, SUMMARY_DRAFT_TONES } from '@/lib/badge-tones';
import type { AdminSummaryDraft } from '@/types';

const DRAFT_POLL_MILLISECONDS = 5000;

type SummaryDraftPanelProps = {
    routeArgs: { book: number; summary: number; locale: string };
    draft: AdminSummaryDraft | null;
    aiReady: boolean;
    durationMinutes: number;
    localeLabel: string;
    hasEditorText: boolean;
    writingStyles: { value: string; label: string }[];
    defaultWritingStyle: string;
    autoChapterCount: number;
    chapterLimits: { min: number; max: number };
    onUse: (chapters: AdminSummaryDraft['chapters']) => void;
};

const AUTO = 'auto';

function countWords(chapters: AdminSummaryDraft['chapters']): number {
    return chapters.reduce((total, chapter) => {
        const text = chapter.content
            .replace(/<[^>]+>/g, ' ')
            .replace(/&nbsp;/g, ' ')
            .trim();

        return total + (text === '' ? 0 : text.split(/\s+/u).length);
    }, 0);
}

export function SummaryDraftPanel({
    routeArgs,
    draft,
    aiReady,
    durationMinutes,
    localeLabel,
    hasEditorText,
    writingStyles,
    defaultWritingStyle,
    autoChapterCount,
    chapterLimits,
    onUse,
}: SummaryDraftPanelProps) {
    const [notes, setNotes] = useState(draft?.notes ?? '');
    const [chapterCount, setChapterCount] = useState<string>(
        draft?.chapter_count && draft.chapter_count <= chapterLimits.max
            ? String(draft.chapter_count)
            : AUTO,
    );
    const [style, setStyle] = useState<string>(
        draft?.style ?? defaultWritingStyle,
    );
    const chapterOptions = Array.from(
        { length: chapterLimits.max - chapterLimits.min + 1 },
        (_, index) => chapterLimits.min + index,
    );
    const [error, setError] = useState<string | undefined>();
    const [isSubmitting, setIsSubmitting] = useState(false);
    const { start: startPolling, stop: stopPolling } = usePoll(
        DRAFT_POLL_MILLISECONDS,
        { only: ['draft'] },
        { autoStart: false },
    );
    const isRunning = Boolean(draft?.is_running);
    const isReady = draft?.status === 'ready' && draft.chapters.length > 0;

    useEffect(() => {
        if (!isRunning) {
            return;
        }

        startPolling();

        return () => stopPolling();
    }, [isRunning, startPolling, stopPolling]);

    function generate(): void {
        setError(undefined);
        setIsSubmitting(true);
        router.post(
            storeDraft.url(routeArgs),
            {
                notes,
                chapter_count:
                    chapterCount === AUTO ? null : Number(chapterCount),
                style,
            },
            {
                preserveScroll: true,
                onError: (errors) =>
                    setError(
                        errors.draft ??
                            errors.notes ??
                            errors.chapter_count ??
                            errors.style,
                    ),
                onFinish: () => setIsSubmitting(false),
            },
        );
    }

    const generateButton = (
        <Button
            type="button"
            variant="outline"
            className="h-10 w-full rounded-full bg-card font-semibold shadow-none"
            disabled={isSubmitting}
            data-test="generate-draft-button"
        >
            {isSubmitting ? <Spinner /> : draft ? <RotateCcw /> : <Sparkles />}
            {draft ? 'Buat ulang draf' : 'Buat draf'}
        </Button>
    );

    return (
        <div className="grid gap-3 rounded-xl bg-background p-3.5">
            <div className="flex items-center justify-between gap-2">
                <p className="text-sm font-medium">Draf AI</p>
                {isRunning ? (
                    <Badge
                        variant={SUMMARY_DRAFT_TONES.generating}
                        className="rounded-full"
                    >
                        Sedang dibuat
                    </Badge>
                ) : isReady ? (
                    <Badge
                        variant={SUMMARY_DRAFT_TONES.ready}
                        className="rounded-full"
                    >
                        Siap ditinjau
                    </Badge>
                ) : draft?.status === 'applied' ? (
                    <Badge
                        variant={SUMMARY_DRAFT_TONES.applied}
                        className="rounded-full"
                    >
                        Sudah dipakai
                    </Badge>
                ) : draft?.status === 'failed' ? (
                    <Badge
                        variant={SUMMARY_DRAFT_TONES.failed}
                        className="rounded-full"
                    >
                        Gagal
                    </Badge>
                ) : null}
            </div>

            {isRunning ? (
                <p className="flex items-center gap-2 text-xs text-muted-foreground">
                    <Spinner className="size-3.5" />
                    Menulis draf {durationMinutes} menit. Status diperbarui
                    otomatis.
                </p>
            ) : (
                <>
                    {isReady && draft && (
                        <div className="grid gap-2">
                            <p className="text-xs leading-relaxed text-muted-foreground">
                                {draft.chapters.length} bab,{' '}
                                {countWords(draft.chapters).toLocaleString(
                                    'id-ID',
                                )}{' '}
                                kata. Periksa fakta dan gaya bahasa sebelum
                                terbit.
                            </p>
                            {hasEditorText ? (
                                <ConfirmDialog
                                    trigger={
                                        <Button
                                            type="button"
                                            className="h-10 w-full rounded-full font-semibold shadow-none"
                                        >
                                            <FileInput />
                                            Pakai draf
                                        </Button>
                                    }
                                    title="Ganti isi editor dengan draf?"
                                    description="Bab yang sedang ada di editor akan diganti. Perubahan baru tersimpan setelah kamu menekan Simpan ringkasan."
                                    confirmLabel="Pakai draf"
                                    confirmVariant="default"
                                    onConfirm={() => onUse(draft.chapters)}
                                />
                            ) : (
                                <Button
                                    type="button"
                                    className="h-10 w-full rounded-full font-semibold shadow-none"
                                    onClick={() => onUse(draft.chapters)}
                                >
                                    <FileInput />
                                    Pakai draf
                                </Button>
                            )}
                        </div>
                    )}

                    {draft && draft.knowledge && (draft.status === 'ready' || draft.status === 'applied') && (
                        <div className="grid gap-2 rounded-lg bg-card p-3">
                            <div className="flex items-center justify-between gap-2">
                                <span className="text-xs text-muted-foreground">
                                    Pengenalan buku
                                </span>
                                <Badge
                                    variant={AI_KNOWLEDGE_TONES[draft.knowledge]}
                                    className="rounded-full"
                                >
                                    {KNOWLEDGE_LABELS[draft.knowledge]}
                                </Badge>
                            </div>
                            {draft.knowledge === 'low' && (
                                <p className="flex gap-1.5 text-xs leading-relaxed text-rose-700">
                                    <TriangleAlert className="mt-0.5 size-3.5 shrink-0" />
                                    Isi draf bisa umum atau keliru. Tambahkan
                                    catatan, lalu buat ulang.
                                </p>
                            )}
                            <DraftReviewDialog
                                draft={draft}
                                trigger={
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        className="w-full rounded-full bg-card shadow-none"
                                    >
                                        <ListChecks />
                                        Cek fakta ({draft.claims.length} klaim)
                                        {draft.flagged_phrases.length > 0 &&
                                            ` · ${draft.flagged_phrases.length} frasa klise`}
                                    </Button>
                                }
                            />
                        </div>
                    )}

                    {draft?.status === 'failed' && draft.error_message && (
                        <p className="text-xs leading-relaxed text-destructive">
                            {draft.error_message}
                        </p>
                    )}

                    {!aiReady ? (
                        <p className="text-xs leading-relaxed text-muted-foreground">
                            Isi{' '}
                            <code className="rounded bg-muted px-1">
                                OPENAI_API_KEY
                            </code>{' '}
                            di file .env untuk membuat draf otomatis.
                        </p>
                    ) : (
                        <>
                            <div className="grid gap-2">
                                <div className="grid gap-1.5">
                                    <span className="text-xs font-medium">
                                        Jumlah bab
                                    </span>
                                    <Select
                                        value={chapterCount}
                                        onValueChange={setChapterCount}
                                    >
                                        <SelectTrigger
                                            className="h-9 w-full bg-card text-sm"
                                            aria-label="Jumlah bab"
                                        >
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value={AUTO}>
                                                Otomatis ({autoChapterCount}{' '}
                                                bab)
                                            </SelectItem>
                                            {chapterOptions.map((count) => (
                                                <SelectItem
                                                    key={count}
                                                    value={String(count)}
                                                >
                                                    {count} bab
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                                <div className="grid gap-1.5">
                                    <span className="text-xs font-medium">
                                        Gaya bahasa
                                    </span>
                                    <Select
                                        value={style}
                                        onValueChange={setStyle}
                                    >
                                        <SelectTrigger
                                            className="h-9 w-full bg-card text-sm"
                                            aria-label="Gaya bahasa"
                                        >
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {writingStyles.map((option) => (
                                                <SelectItem
                                                    key={option.value}
                                                    value={option.value}
                                                >
                                                    {option.label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                            </div>

                            <div className="grid gap-1.5">
                                <Label
                                    htmlFor="draft-notes"
                                    className="text-xs"
                                >
                                    Catatan untuk AI (opsional)
                                </Label>
                                <Textarea
                                    id="draft-notes"
                                    value={notes}
                                    onChange={(event) =>
                                        setNotes(event.target.value)
                                    }
                                    rows={4}
                                    maxLength={20000}
                                    placeholder="Poin penting, kerangka bab, atau kutipan sumber yang boleh dipakai"
                                    className="min-h-20 text-sm"
                                />
                            </div>

                            <ConfirmDialog
                                trigger={generateButton}
                                title={
                                    draft
                                        ? 'Buat ulang draf AI?'
                                        : 'Buat draf dengan OpenAI?'
                                }
                                description={`Draf ${durationMinutes} menit bahasa ${localeLabel} dibuat dari info buku dan catatanmu, memakai kuota OpenAI.${draft ? ' Draf lama akan diganti.' : ''} Isi editor tidak berubah sampai kamu memakai drafnya.`}
                                confirmLabel="Buat draf"
                                confirmIcon={Sparkles}
                                confirmVariant="default"
                                onConfirm={generate}
                            />
                        </>
                    )}

                    {draft && (
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            className="text-muted-foreground"
                            onClick={() =>
                                router.delete(destroyDraft.url(routeArgs), {
                                    preserveScroll: true,
                                    onError: (errors) => setError(errors.draft),
                                })
                            }
                        >
                            <Trash2 />
                            Buang draf
                        </Button>
                    )}
                </>
            )}

            <InputError message={error} />
        </div>
    );
}
