import { Badge } from '@/components/ui/badge';
import { LOCALE_TONES } from '@/lib/badge-tones';

export function LocaleBadge({ locale }: { locale: string }) {
    return (
        <Badge variant={LOCALE_TONES[locale] ?? 'neutral'} className="rounded-full uppercase">
            {locale}
        </Badge>
    );
}
