import { BookOpenCheck, CircleAlert, ListChecks, Quote, ShieldCheck, TriangleAlert } from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { cn } from '@/lib/utils';
import type { AdminSummaryDraft, AiKnowledge } from '@/types';

export const KNOWLEDGE_LABELS: Record<AiKnowledge, string> = {
    high: 'AI kenal buku ini',
    medium: 'AI kenal sebagian',
    low: 'AI kurang kenal',
};

const KNOWLEDGE_DESCRIPTIONS: Record<AiKnowledge, string> = {
    high: 'AI hafal gagasan, urutan bab, dan contoh dari buku ini. Tetap cek klaim di bawah sebelum terbit.',
    medium: 'AI tahu gagasan utamanya, tapi tidak hafal detailnya. Periksa contoh, nama, dan angka dengan teliti.',
    low: 'AI kurang mengenal buku ini, jadi isi draf bisa umum atau keliru. Tambahkan catatan berisi poin penting atau kerangka bab, lalu buat ulang draf.',
};

const BOOK_TYPE_LABELS: Record<string, string> = {
    self_help: 'Pengembangan diri',
    business: 'Bisnis',
    psychology: 'Psikologi',
    science: 'Sains',
    biography: 'Biografi',
    memoir: 'Memoar',
    history: 'Sejarah',
    philosophy: 'Filsafat',
    fiction: 'Fiksi',
    other: 'Lainnya',
};

function Section({ icon: Icon, title, children }: { icon: typeof ListChecks; title: string; children: ReactNode }) {
    return (
        <section className="grid gap-3">
            <h3 className="flex items-center gap-2 text-sm font-semibold">
                <Icon className="size-4 text-muted-foreground" aria-hidden />
                {title}
            </h3>
            {children}
        </section>
    );
}

/** Shows what the AI knew about the book and what an editor should check before publishing a draft. */
export function DraftReviewDialog({ draft, trigger }: { draft: AdminSummaryDraft; trigger: ReactNode }) {
    const [checked, setChecked] = useState<Set<number>>(new Set());
    const profile = draft.profile;
    const knowledge = draft.knowledge;

    const toggle = (index: number, isChecked: boolean) =>
        setChecked((current) => {
            const next = new Set(current);

            if (isChecked) {
                next.add(index);
            } else {
                next.delete(index);
            }

            return next;
        });

    return (
        <Dialog>
            <DialogTrigger asChild>{trigger}</DialogTrigger>
            <DialogContent className="flex max-h-[90vh] flex-col gap-0 overflow-hidden p-0 sm:max-w-3xl">
                <div className="border-b border-border p-6 pb-4">
                    <DialogTitle className="text-lg">Hasil cek AI</DialogTitle>
                    <DialogDescription className="mt-1">Seberapa kenal AI dengan buku ini, dan apa saja yang perlu dicek sebelum ringkasan terbit.</DialogDescription>
                </div>

                <div className="grid gap-6 overflow-y-auto p-6">
                    {knowledge && (
                        <div
                            className={cn(
                                'flex gap-3 rounded-2xl p-4 text-sm leading-relaxed ring-1',
                                knowledge === 'low' ? 'bg-rose-50 text-rose-900 ring-rose-200' : knowledge === 'medium' ? 'bg-amber-50 text-amber-900 ring-amber-200' : 'bg-emerald-50 text-emerald-900 ring-emerald-200',
                            )}
                        >
                            {knowledge === 'high' ? <ShieldCheck className="mt-0.5 size-4 shrink-0" aria-hidden /> : <TriangleAlert className="mt-0.5 size-4 shrink-0" aria-hidden />}
                            <div>
                                <p className="font-semibold">{KNOWLEDGE_LABELS[knowledge]}</p>
                                <p className="mt-0.5">{KNOWLEDGE_DESCRIPTIONS[knowledge]}</p>
                            </div>
                        </div>
                    )}

                    {draft.flagged_phrases.length > 0 && (
                        <Section icon={CircleAlert} title="Frasa klise yang masih ada">
                            <p className="text-sm text-muted-foreground">AI sudah diminta menghapusnya, tapi frasa ini masih muncul. Ganti dengan kalimat yang lebih langsung.</p>
                            <div className="flex flex-wrap gap-2">
                                {draft.flagged_phrases.map((phrase) => (
                                    <Badge key={phrase} variant="orange" className="rounded-full">
                                        {phrase}
                                    </Badge>
                                ))}
                            </div>
                        </Section>
                    )}

                    <Section icon={ListChecks} title={`Klaim yang perlu dicek (${checked.size}/${draft.claims.length})`}>
                        {draft.claims.length === 0 ? (
                            <p className="text-sm text-muted-foreground">AI tidak menyebut nama, angka, atau kisah spesifik yang perlu dicek.</p>
                        ) : (
                            <ul className="grid gap-2">
                                {draft.claims.map((claim, index) => (
                                    <li key={claim}>
                                        <label className="flex cursor-pointer gap-3 rounded-xl bg-background p-3 text-sm leading-relaxed">
                                            <Checkbox checked={checked.has(index)} onCheckedChange={(value) => toggle(index, value === true)} className="mt-0.5" />
                                            <span className={cn(checked.has(index) && 'text-muted-foreground line-through')}>{claim}</span>
                                        </label>
                                    </li>
                                ))}
                            </ul>
                        )}
                        <p className="text-xs text-muted-foreground">Centang hanya untuk membantu kamu memeriksa; tidak disimpan.</p>
                    </Section>

                    {profile && (
                        <Section icon={BookOpenCheck} title="Yang AI ketahui tentang buku ini">
                            <div className="grid gap-4 rounded-2xl bg-background p-4 text-sm leading-relaxed">
                                <p>
                                    <span className="text-muted-foreground">Jenis buku: </span>
                                    {BOOK_TYPE_LABELS[profile.book_type] ?? profile.book_type}
                                </p>
                                {profile.thesis && (
                                    <div>
                                        <p className="font-medium">Gagasan utama</p>
                                        <p className="mt-1 text-muted-foreground">{profile.thesis}</p>
                                    </div>
                                )}
                                {profile.structure.length > 0 && (
                                    <div>
                                        <p className="font-medium">Alur buku</p>
                                        <ol className="mt-1 grid list-decimal gap-1 pl-5 text-muted-foreground">
                                            {profile.structure.map((item) => (
                                                <li key={item.part}>
                                                    <span className="text-foreground">{item.part}</span> — {item.idea}
                                                </li>
                                            ))}
                                        </ol>
                                    </div>
                                )}
                                {profile.key_concepts.length > 0 && (
                                    <div>
                                        <p className="font-medium">Konsep kunci</p>
                                        <ul className="mt-1 grid gap-1 text-muted-foreground">
                                            {profile.key_concepts.map((concept) => (
                                                <li key={concept.term}>
                                                    <strong className="text-foreground">{concept.term}</strong>: {concept.meaning}
                                                </li>
                                            ))}
                                        </ul>
                                    </div>
                                )}
                                {profile.author_examples.length > 0 && (
                                    <div>
                                        <p className="font-medium">Contoh dari penulis</p>
                                        <ul className="mt-1 grid list-disc gap-1 pl-5 text-muted-foreground">
                                            {profile.author_examples.map((example) => (
                                                <li key={example}>{example}</li>
                                            ))}
                                        </ul>
                                    </div>
                                )}
                                {profile.famous_quotes.length > 0 && (
                                    <div>
                                        <p className="flex items-center gap-1.5 font-medium">
                                            <Quote className="size-3.5" aria-hidden />
                                            Kutipan terkenal
                                        </p>
                                        <ul className="mt-1 grid gap-1 text-muted-foreground italic">
                                            {profile.famous_quotes.map((quote) => (
                                                <li key={quote}>“{quote}”</li>
                                            ))}
                                        </ul>
                                    </div>
                                )}
                                {profile.uncertain.length > 0 && (
                                    <div>
                                        <p className="font-medium">AI tidak yakin soal</p>
                                        <ul className="mt-1 grid list-disc gap-1 pl-5 text-muted-foreground">
                                            {profile.uncertain.map((item) => (
                                                <li key={item}>{item}</li>
                                            ))}
                                        </ul>
                                    </div>
                                )}
                            </div>
                        </Section>
                    )}
                </div>

                <div className="flex justify-end border-t border-border p-4">
                    <DialogClose asChild>
                        <Button type="button" variant="outline" className="rounded-full shadow-none">
                            Tutup
                        </Button>
                    </DialogClose>
                </div>
            </DialogContent>
        </Dialog>
    );
}
