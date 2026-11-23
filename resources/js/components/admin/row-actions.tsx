import type { InertiaLinkProps } from '@inertiajs/react';
import { Link } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import { MoreHorizontal } from 'lucide-react';
import type { ReactNode } from 'react';
import { Fragment, useRef, useState } from 'react';
import { ConfirmDialog } from '@/components/admin/confirm-dialog';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { DropdownMenu, DropdownMenuContent, DropdownMenuGroup, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';

type RowActionConfirm = {
    title: string;
    description: string;
    confirmLabel: string;
    confirmIcon?: LucideIcon;
    confirmVariant?: 'default' | 'destructive';
    onConfirm: () => void;
};

export type RowAction = {
    label: string;
    icon: LucideIcon;
    isDestructive?: boolean;
    isDisabled?: boolean;
} & (
    | { href: NonNullable<InertiaLinkProps['href']> }
    | { onSelect: () => void }
    | { confirm: RowActionConfirm }
    | { dialog: (close: () => void) => ReactNode; dialogClassName?: string }
);

type RowActionsProps = {
    label: string;
    actions: (RowAction | false | null)[];
};

const DESTRUCTIVE_ITEM_STYLES = 'text-destructive focus:bg-destructive/10 focus:text-destructive [&_svg]:text-destructive!';

/**
 * The three-dot menu used for every row action. Dialogs live outside the menu so they survive it closing.
 */
export function RowActions({ label, actions }: RowActionsProps) {
    const visibleActions = actions.filter((action): action is RowAction => Boolean(action));
    const triggerRef = useRef<HTMLButtonElement>(null);
    const isOpeningDialog = useRef(false);
    const [openDialogLabel, setOpenDialogLabel] = useState<string | null>(null);

    if (visibleActions.length === 0) {
        return null;
    }

    function openDialog(actionLabel: string): void {
        isOpeningDialog.current = true;
        setOpenDialogLabel(actionLabel);
    }

    function closeDialog(): void {
        setOpenDialogLabel(null);
    }

    function restoreFocus(event: Event): void {
        event.preventDefault();
        triggerRef.current?.focus();
    }

    return (
        <div className="flex justify-end">
            <DropdownMenu modal={false}>
                <DropdownMenuTrigger asChild>
                    <Button ref={triggerRef} type="button" variant="ghost" size="icon" aria-label={label}>
                        <MoreHorizontal />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent
                    align="end"
                    className="min-w-44"
                    onCloseAutoFocus={(event) => {
                        if (isOpeningDialog.current) {
                            event.preventDefault();
                            isOpeningDialog.current = false;
                        }
                    }}
                >
                    <DropdownMenuGroup>
                        {visibleActions.map((action, index) => {
                            const Icon = action.icon;
                            const itemClassName = cn('cursor-pointer', action.isDestructive && DESTRUCTIVE_ITEM_STYLES);
                            const needsSeparator = action.isDestructive && index > 0 && !visibleActions[index - 1].isDestructive;

                            return (
                                <Fragment key={action.label}>
                                    {needsSeparator && <DropdownMenuSeparator />}
                                    {'href' in action ? (
                                        <DropdownMenuItem asChild disabled={action.isDisabled} className={itemClassName}>
                                            <Link href={action.href}>
                                                <Icon />
                                                {action.label}
                                            </Link>
                                        </DropdownMenuItem>
                                    ) : (
                                        <DropdownMenuItem
                                            disabled={action.isDisabled}
                                            className={itemClassName}
                                            onSelect={() => {
                                                if ('onSelect' in action) {
                                                    action.onSelect();
                                                } else {
                                                    openDialog(action.label);
                                                }
                                            }}
                                        >
                                            <Icon />
                                            {action.label}
                                        </DropdownMenuItem>
                                    )}
                                </Fragment>
                            );
                        })}
                    </DropdownMenuGroup>
                </DropdownMenuContent>
            </DropdownMenu>

            {visibleActions.map((action) => {
                const isOpen = openDialogLabel === action.label;

                if ('confirm' in action) {
                    return <ConfirmDialog key={action.label} {...action.confirm} isOpen={isOpen} onOpenChange={(open) => !open && closeDialog()} onCloseAutoFocus={restoreFocus} />;
                }

                if ('dialog' in action) {
                    return (
                        <Dialog key={action.label} open={isOpen} onOpenChange={(open) => !open && closeDialog()}>
                            <DialogContent className={action.dialogClassName} onCloseAutoFocus={restoreFocus}>
                                {action.dialog(closeDialog)}
                            </DialogContent>
                        </Dialog>
                    );
                }

                return null;
            })}
        </div>
    );
}
