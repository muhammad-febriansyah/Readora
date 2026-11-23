import { Badge } from '@/components/ui/badge';
import { BOOK_STATUS_LABELS } from '@/lib/admin';
import { CONTENT_STATUS_TONES } from '@/lib/badge-tones';

export function StatusBadge({ status }: { status: 'draft' | 'published' }) {
    return (
        <Badge variant={CONTENT_STATUS_TONES[status]} className="rounded-full">
            {BOOK_STATUS_LABELS[status]}
        </Badge>
    );
}
