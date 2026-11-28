import { Form, Link, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { FileText, Plus, Trash2 } from 'lucide-react';
import { destroy, store } from '@/actions/App/Http/Controllers/Admin/SummaryController';
import { edit as editTranslation } from '@/actions/App/Http/Controllers/Admin/SummaryTranslationController';
import { RowActions } from '@/components/admin/row-actions';
import { StatusBadge } from '@/components/admin/status-badge';
import { DataTable } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { ADMIN_FIELD_STYLES, AUDIO_STATUS_LABELS } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminBook, AdminLocaleOption, AdminSummaryCell, AdminSummaryRow } from '@/types';

type SummaryMatrixProps = {
    book: AdminBook;
    summaries: AdminSummaryRow[];
    locales: AdminLocaleOption[];
    durationOptions: number[];
};

function CellContent({ cell }: { cell?: AdminSummaryCell }) {
    if (!cell) {
        return (
            <span className="inline-flex items-center gap-1 text-muted-foreground">
                <Plus className="size-3.5" aria-hidden="true" />
                Buat
            </span>
        );
    }

    return (
        <span className="flex flex-col gap-1">
            <StatusBadge status={cell.status} />
            <span className="text-xs text-muted-foreground">{cell.word_count.toLocaleString('id-ID')} kata</span>
            <span className="text-xs text-muted-foreground">Voice: {cell.audio_status ? AUDIO_STATUS_LABELS[cell.audio_status] : 'belum ada'}</span>
        </span>
    );
}

export function SummaryMatrix({ book, summaries, locales, durationOptions }: SummaryMatrixProps) {
    const savedLocales = locales.filter((locale) => book.saved_locales.includes(locale.value));
    const existingDurations = summaries.map((summary) => summary.duration_minutes);
    const availableDurations = durationOptions.filter((minutes) => !existingDurations.includes(minutes));

    const columns: ColumnDef<AdminSummaryRow>[] = [
        {
            id: 'duration',
            header: 'Durasi',
            meta: { headerClassName: 'w-28', cellClassName: 'align-top pt-4 font-semibold' },
            cell: ({ row: { original: summary } }) => `${summary.duration_minutes} menit`,
        },
        ...savedLocales.map(
            (locale): ColumnDef<AdminSummaryRow> => ({
                id: locale.value,
                header: locale.label,
                meta: { cellClassName: 'min-w-36 p-1.5 align-top whitespace-normal' },
                cell: ({ row: { original: summary } }) => (
                    <Link
                        href={editTranslation({ book: book.id, summary: summary.id, locale: locale.value })}
                        aria-label={`Ringkasan ${summary.duration_minutes} menit bahasa ${locale.label}`}
                        className="card-clean block min-h-20 bg-background! p-3"
                    >
                        <CellContent cell={summary.translations[locale.value]} />
                    </Link>
                ),
            }),
        ),
        {
            id: 'actions',
            header: () => <span className="sr-only">Aksi</span>,
            meta: { headerClassName: 'w-10', cellClassName: 'w-10 p-1 align-top pt-3 text-center' },
            cell: ({ row: { original: summary } }) => (
                <RowActions
                    label={`Aksi durasi ${summary.duration_minutes} menit`}
                    actions={[
                        {
                            label: 'Hapus durasi',
                            icon: Trash2,
                            isDestructive: true,
                            confirm: {
                                title: `Hapus durasi ${summary.duration_minutes} menit?`,
                                description: 'Teks dan voice di semua bahasa untuk durasi ini akan terhapus permanen.',
                                confirmLabel: 'Hapus durasi',
                                onConfirm: () => router.delete(destroy.url({ book: book.id, summary: summary.id }), { preserveScroll: true }),
                            },
                        },
                    ]}
                />
            ),
        },
    ];

    function addDuration(minutes: number): void {
        router.post(store.url(book.id), { duration_minutes: minutes }, { preserveScroll: true });
    }

    return (
        <section className={cn('min-w-0 rounded-2xl bg-card p-5 sm:p-6', ADMIN_FIELD_STYLES)}>
            <h2 className="text-base font-semibold">Ringkasan</h2>
            <p className="mt-0.5 mb-5 text-sm text-muted-foreground">Tambah durasi, lalu pilih kotak bahasa untuk menulis teksnya.</p>

            {savedLocales.length === 0 ? (
                <EmptyState icon={FileText} title="Belum bisa menambah ringkasan" description="Simpan buku dulu untuk mulai menambahkan ringkasan." />
            ) : (
                <>
                    <div className="mb-5 flex flex-wrap items-start gap-2">
                        {availableDurations.map((minutes) => (
                            <Button key={minutes} type="button" variant="outline" className="h-11 rounded-full bg-card shadow-none" onClick={() => addDuration(minutes)}>
                                <Plus />
                                {minutes} menit
                            </Button>
                        ))}

                        <Form {...store.form(book.id)} options={{ preserveScroll: true }} resetOnSuccess className="flex flex-col gap-1">
                            {({ processing, errors }) => (
                                <>
                                    <div className="flex gap-2">
                                        <Input name="duration_minutes" type="number" min={1} max={120} required placeholder="Menit lain" aria-label="Durasi lain dalam menit" className="w-32" />
                                        <Button type="submit" variant="secondary" disabled={processing} className="h-11 rounded-full shadow-none">
                                            <Plus />
                                            Tambah
                                        </Button>
                                    </div>
                                    <InputError message={errors.duration_minutes} />
                                </>
                            )}
                        </Form>
                    </div>

                    <DataTable
                        columns={columns}
                        data={summaries}
                        getRowId={(summary) => String(summary.id)}
                        label="Ringkasan per durasi dan bahasa"
                        rowClassName="hover:bg-transparent"
                        empty={<EmptyState icon={FileText} title="Belum ada durasi" description="Pilih durasi di atas untuk memulai." />}
                    />
                </>
            )}
        </section>
    );
}
