import { LocaleFlag } from '@/components/locale-flag';
import { Badge } from '@/components/ui/badge';
import { LOCALE_TONES } from '@/lib/badge-tones';

export function LocaleBadge({ locale }: { locale: string }) {
    return (
        <Badge variant={LOCALE_TONES[locale] ?? 'neutral'} className="gap-1.5 rounded-full uppercase">
            <LocaleFlag locale={locale} className="h-2.5 w-3.5" />
            {locale}
        </Badge>
    );
}
