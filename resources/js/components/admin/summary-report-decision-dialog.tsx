import { Form } from '@inertiajs/react';
import { Check, ShieldX, X } from 'lucide-react';
import { dismiss, resolve } from '@/actions/App/Http/Controllers/Admin/SummaryReportController';
import { TextareaField } from '@/components/admin/setting-fields';
import { Button } from '@/components/ui/button';
import { DialogClose, DialogDescription, DialogFooter, DialogTitle } from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { ADMIN_FIELD_STYLES } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminSummaryReportRow } from '@/types';

export function SummaryReportDecisionContent({ report, decision, onDone }: { report: AdminSummaryReportRow; decision: 'resolve' | 'dismiss'; onDone: () => void }) {
    const isResolve = decision === 'resolve';
    const formDefinition = isResolve ? resolve.form(report.id) : dismiss.form(report.id);

    return (
        <>
            <DialogTitle>{isResolve ? 'Tandai laporan selesai?' : 'Abaikan laporan?'}</DialogTitle>
            <DialogDescription>
                {isResolve
                    ? `Pastikan ringkasan "${report.book.title}" (${report.locale.label}, ${report.summary.duration_minutes} menit) sudah diperbaiki.`
                    : 'Laporan ditutup tanpa perubahan pada ringkasan.'}
            </DialogDescription>
            <Form {...formDefinition} options={{ preserveScroll: true }} onSuccess={onDone} className={cn('grid gap-4', ADMIN_FIELD_STYLES)}>
                {({ processing, errors }) => (
                    <>
                        <TextareaField
                            name="admin_note"
                            label="Catatan internal"
                            error={errors.admin_note}
                            maxLength={1000}
                            rows={3}
                            placeholder={isResolve ? 'Contoh: typo di bab 2 sudah diperbaiki' : 'Contoh: isi sudah sesuai buku'}
                        />
                        <DialogFooter className="gap-2">
                            <DialogClose asChild>
                                <Button type="button" variant="secondary">
                                    <X />
                                    Batal
                                </Button>
                            </DialogClose>
                            <Button type="submit" variant={isResolve ? 'default' : 'destructive'} disabled={processing}>
                                {processing ? <Spinner /> : isResolve ? <Check /> : <ShieldX />}
                                {isResolve ? 'Tandai selesai' : 'Abaikan laporan'}
                            </Button>
                        </DialogFooter>
                    </>
                )}
            </Form>
        </>
    );
}
