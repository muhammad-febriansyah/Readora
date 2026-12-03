import { Badge } from '@/components/ui/badge';
import { ORDER_STATUS_LABELS, REFUND_STATUS_LABELS } from '@/lib/admin';
import { ACTIVE_TONES, ORDER_STATUS_TONES, REFUND_STATUS_TONES } from '@/lib/badge-tones';
import type { OrderStatus, RefundStatus } from '@/types';

export function OrderStatusBadge({ status }: { status: OrderStatus }) {
    return (
        <Badge variant={ORDER_STATUS_TONES[status]} className="rounded-full">
            {ORDER_STATUS_LABELS[status]}
        </Badge>
    );
}

export function RefundStatusBadge({ status }: { status: RefundStatus }) {
    return (
        <Badge variant={REFUND_STATUS_TONES[status]} className="rounded-full">
            {REFUND_STATUS_LABELS[status]}
        </Badge>
    );
}

export function ActiveBadge({ isActive }: { isActive: boolean }) {
    return (
        <Badge variant={ACTIVE_TONES[isActive ? 'active' : 'inactive']} className="rounded-full">
            {isActive ? 'Aktif' : 'Nonaktif'}
        </Badge>
    );
}
