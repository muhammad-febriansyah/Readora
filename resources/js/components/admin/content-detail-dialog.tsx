import { Link, useHttp } from '@inertiajs/react';
import { CalendarCheck, CircleAlert, Clock, FileText, History, Pencil, RotateCcw, X } from 'lucide-react';
import type { ReactNode } from 'react';
import { useEffect, useState } from 'react';
import { edit, show } from '@/actions/App/Http/Controllers/Admin/ContentPageController';
import { LocaleTabs } from '@/components/admin/locale-tabs';
import { StatusBadge } from '@/components/admin/status-badge';
import { EmptyState } from '@/components/empty-state';
import { Button } from '@/components/ui/button';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogTitle } from '@/components/ui/dialog';
import { Separator } from '@/components/ui/separator';
import { Skeleton } from '@/components/ui/skeleton';
import { formatDateTime, readingMinutes } from '@/lib/admin';
import type { AdminContentDetail, AdminContentPageRow, AdminContentType, ContentLocale } from '@/types';

const LOCALE_LABELS: Record<ContentLocale, string> = { id: 'Indonesia', en: 'English', ms: 'Melayu' };

type ContentDetailDialogProps = {
    type: AdminContentType;
    page: AdminContentPageRow | null;
    isOpen: boolean;
    onOpenChange: (isOpen: boolean) => void;
};

/** A large reading view of one blog post or page. The body loads when the dialog opens. */
export function ContentDetailDialog({ type, page, isOpen, onOpenChange }: ContentDetailDialogProps) {
    return (
        <Dialog open={isOpen} onOpenChange={onOpenChange}>
            <DialogContent className="flex max-h-[92vh] flex-col gap-0 overflow-hidden p-0 sm:max-w-4xl" aria-describedby={undefined}>
                {page && <ContentDetail key={page.id} type={type} page={page} />}
            </DialogContent>
        </Dialog>
    );
}

function ContentDetail({ type, page }: { type: AdminContentType; page: AdminContentPageRow }) {
    const http = useHttp<Record<string, never>, { data: AdminContentDetail }>({});
    const [detail, setDetail] = useState<AdminContentDetail | null>(null);
    const [hasFailed, setHasFailed] = useState(false);
    const [attempt, setAttempt] = useState(0);
    const [locale, setLocale] = useState<ContentLocale | null>(null);

    useEffect(() => {
        let isCurrent = true;

        http.submit(show({ type: type.value, contentPage: page.id }))
            .then((response) => isCurrent && setDetail(response.data))
            .catch(() => isCurrent && setHasFailed(true));

        return () => {
            isCurrent = false;
        };
        // `http` changes on every render; the request only depends on these values.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [type.value, page.id, attempt]);

    function retry(): void {
        setHasFailed(false);
        setAttempt((current) => current + 1);
    }

    const translation = detail?.translations.find((item) => item.locale === locale) ?? detail?.translations[0] ?? null;
    const title = translation?.title ?? page.title;
    const excerpt = detail ? translation?.excerpt : page.excerpt;
    const coverUrl = detail ? detail.cover_url : page.cover_url;
    const isPublished = detail ? detail.is_published : page.is_published;

    return (
        <>
            <div className="flex items-center gap-3 border-b border-border py-4 pr-14 pl-6">
                <span className="text-sm font-semibold">Detail {type.label.toLowerCase()}</span>
                <StatusBadge status={isPublished ? 'published' : 'draft'} />
            </div>

            <div className="min-h-0 flex-1 overflow-y-auto outline-none" tabIndex={0} aria-label="Isi detail">
                <article className="mx-auto flex w-full max-w-3xl flex-col gap-5 p-5 sm:p-8">
                    {coverUrl && <img src={coverUrl} alt="" className="aspect-video w-full rounded-2xl bg-background object-cover" />}

                    {detail && detail.translations.length > 1 && (
                        <LocaleTabs locales={detail.translations.map((item) => ({ value: item.locale, label: LOCALE_LABELS[item.locale] }))} value={translation?.locale ?? 'id'} onValueChange={setLocale} />
                    )}

                    <header className="flex flex-col gap-3">
                        <DialogTitle className="text-2xl leading-tight font-bold text-balance sm:text-3xl">{title}</DialogTitle>
                        {excerpt && <DialogDescription className="text-base leading-relaxed text-pretty">{excerpt}</DialogDescription>}
                        <p className="font-mono text-xs break-all text-muted-foreground">/{page.slug}</p>
                        <dl className="flex flex-wrap gap-x-5 gap-y-2 text-xs text-muted-foreground">
                            <MetaItem icon={CalendarCheck} label="Terbit">
                                {formatDateTime(detail ? detail.published_at : page.published_at)}
                            </MetaItem>
                            <MetaItem icon={History} label="Diubah">
                                {formatDateTime(detail ? detail.updated_at : page.updated_at)}
                            </MetaItem>
                            {translation && (
                                <MetaItem icon={Clock} label="Panjang">
                                    {translation.word_count.toLocaleString('id-ID')} kata · {readingMinutes(translation.word_count)} menit baca
                                </MetaItem>
                            )}
                        </dl>
                    </header>

                    <Separator />

                    {hasFailed ? (
                        <EmptyState
                            icon={CircleAlert}
                            title="Isi gagal dimuat"
                            description="Periksa koneksi, lalu coba lagi."
                            action={
                                <Button type="button" variant="outline" className="rounded-full shadow-none" onClick={retry}>
                                    <RotateCcw data-icon="inline-start" />
                                    Coba lagi
                                </Button>
                            }
                        />
                    ) : !detail ? (
                        <div className="flex flex-col gap-3" aria-busy aria-label="Memuat isi">
                            {['w-full', 'w-11/12', 'w-full', 'w-4/5', 'w-full', 'w-2/3'].map((width, index) => (
                                <Skeleton key={index} className={`h-4 ${width}`} />
                            ))}
                        </div>
                    ) : !translation || translation.body === '' ? (
                        <EmptyState icon={FileText} title="Belum ada isi" description="Tulis isinya lewat tombol Edit." />
                    ) : (
                        // The server sanitizes this HTML to an allowlist before returning it.
                        <div lang={translation.locale} className="rich-text text-[0.95rem] [&>*:first-child]:mt-0" dangerouslySetInnerHTML={{ __html: translation.body }} />
                    )}
                </article>
            </div>

            <div className="flex flex-wrap justify-end gap-2 border-t border-border p-4">
                <DialogClose asChild>
                    <Button type="button" variant="outline" className="rounded-full shadow-none">
                        <X data-icon="inline-start" />
                        Tutup
                    </Button>
                </DialogClose>
                <Button asChild className="rounded-full shadow-none">
                    <Link href={edit({ type: type.value, contentPage: page.id })}>
                        <Pencil data-icon="inline-start" />
                        Edit {type.label.toLowerCase()}
                    </Link>
                </Button>
            </div>
        </>
    );
}

function MetaItem({ icon: Icon, label, children }: { icon: typeof Clock; label: string; children: ReactNode }) {
    return (
        <div className="flex items-center gap-1.5">
            <Icon className="size-3.5" aria-hidden />
            <dt className="sr-only">{label}</dt>
            <dd className="tabular-nums" title={label}>
                {children}
            </dd>
        </div>
    );
}
