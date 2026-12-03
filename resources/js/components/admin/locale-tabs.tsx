import { LocaleFlag } from '@/components/locale-flag';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import type { AdminLocaleOption, ContentLocale } from '@/types';

type LocaleTabsProps = {
    locales: AdminLocaleOption[];
    value: ContentLocale;
    onValueChange: (locale: ContentLocale) => void;
    errorLocales?: ContentLocale[];
};

export function LocaleTabs({ locales, value, onValueChange, errorLocales = [] }: LocaleTabsProps) {
    return (
        <ToggleGroup
            type="single"
            value={value}
            onValueChange={(nextLocale) => {
                if (nextLocale) {
                    onValueChange(nextLocale as ContentLocale);
                }
            }}
            aria-label="Bahasa konten"
            className="flex-wrap justify-start gap-2"
        >
            {locales.map((locale) => (
                <ToggleGroupItem
                    key={locale.value}
                    value={locale.value}
                    className="h-9 flex-none gap-2 rounded-full! bg-background px-4 font-medium text-muted-foreground hover:bg-accent hover:text-accent-foreground data-[state=on]:bg-primary data-[state=on]:text-primary-foreground"
                >
                    <LocaleFlag locale={locale.value} />
                    {locale.label}
                    {errorLocales.includes(locale.value) && <span className="size-2 rounded-full bg-destructive" aria-label="Ada kesalahan" />}
                </ToggleGroupItem>
            ))}
        </ToggleGroup>
    );
}
