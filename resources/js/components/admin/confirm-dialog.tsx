import type { LucideIcon } from 'lucide-react';
import { Check, Trash2, X } from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogTitle, DialogTrigger } from '@/components/ui/dialog';

type ConfirmDialogProps = {
    trigger?: ReactNode;
    isOpen?: boolean;
    onOpenChange?: (open: boolean) => void;
    onCloseAutoFocus?: (event: Event) => void;
    title: string;
    description: string;
    confirmLabel: string;
    confirmIcon?: LucideIcon;
    confirmVariant?: 'default' | 'destructive';
    onConfirm: () => void;
};

export function ConfirmDialog({ trigger, isOpen, onOpenChange, onCloseAutoFocus, title, description, confirmLabel, confirmIcon, confirmVariant = 'destructive', onConfirm }: ConfirmDialogProps) {
    const [internalOpen, setInternalOpen] = useState(false);
    const open = isOpen ?? internalOpen;
    const setOpen = onOpenChange ?? setInternalOpen;
    const ConfirmIcon = confirmIcon ?? (confirmVariant === 'destructive' ? Trash2 : Check);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            {trigger && <DialogTrigger asChild>{trigger}</DialogTrigger>}
            <DialogContent onCloseAutoFocus={onCloseAutoFocus}>
                <DialogTitle>{title}</DialogTitle>
                <DialogDescription>{description}</DialogDescription>
                <DialogFooter className="gap-2">
                    <DialogClose asChild>
                        <Button type="button" variant="secondary">
                            <X />
                            Batal
                        </Button>
                    </DialogClose>
                    <Button
                        type="button"
                        variant={confirmVariant}
                        onClick={() => {
                            setOpen(false);
                            onConfirm();
                        }}
                    >
                        <ConfirmIcon />
                        {confirmLabel}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
