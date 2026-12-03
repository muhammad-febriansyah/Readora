import { Form } from '@inertiajs/react';
import { Ban, Check, X } from 'lucide-react';
import { approve, reject } from '@/actions/App/Http/Controllers/Admin/RefundRequestController';
import { TextareaField } from '@/components/admin/setting-fields';
import { Button } from '@/components/ui/button';
import { DialogClose, DialogDescription, DialogFooter, DialogTitle } from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { ADMIN_FIELD_STYLES, formatRupiah } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminRefundRow } from '@/types';

export function RefundDecisionContent({ refund, decision, onDone }: { refund: AdminRefundRow; decision: 'approve' | 'reject'; onDone: () => void }) {
    const isApproval = decision === 'approve';
    const formDefinition = isApproval ? approve.form(refund.id) : reject.form(refund.id);

    return (
        <>
            <DialogTitle>{isApproval ? 'Setujui refund?' : 'Tolak refund?'}</DialogTitle>
            <DialogDescription>
                {isApproval
                    ? `Transfer ${formatRupiah(refund.total)} secara manual dulu. Setelah disetujui, akses atau token AI dari order ${refund.order_number} dicabut.`
                    : `Akses atau token AI dari order ${refund.order_number} tetap milik pengguna.`}
            </DialogDescription>
            <Form {...formDefinition} options={{ preserveScroll: true }} onSuccess={onDone} className={cn('grid gap-4', ADMIN_FIELD_STYLES)}>
                {({ processing, errors }) => (
                    <>
                        <TextareaField
                            name="admin_note"
                            label="Catatan"
                            error={errors.admin_note ?? errors.refund}
                            required={!isApproval}
                            maxLength={1000}
                            rows={3}
                            placeholder={isApproval ? 'Contoh: sudah ditransfer ke BCA' : 'Alasan penolakan'}
                        />
                        <DialogFooter className="gap-2">
                            <DialogClose asChild>
                                <Button type="button" variant="secondary">
                                    <X />
                                    Batal
                                </Button>
                            </DialogClose>
                            <Button type="submit" variant={isApproval ? 'default' : 'destructive'} disabled={processing}>
                                {processing ? <Spinner /> : isApproval ? <Check /> : <Ban />}
                                {isApproval ? 'Sudah ditransfer, setujui' : 'Tolak refund'}
                            </Button>
                        </DialogFooter>
                    </>
                )}
            </Form>
        </>
    );
}
