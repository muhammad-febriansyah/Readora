import { usePage } from '@inertiajs/react';
import { Check, ChevronDown } from 'lucide-react';
import { LocaleFlag } from '@/components/locale-flag';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { shellCopy } from '@/lang/public/shell';
import {
    localeHref,
    PUBLIC_LOCALE_LABELS,
    PUBLIC_LOCALES,
    usePublicLocale,
} from '@/lib/public-locale';
import { cn } from '@/lib/utils';

/**
 * Flag button that opens the three website languages. Each one is a plain link with ?locale=, so
 * crawlers can follow it too, and the server remembers the choice.
 */
export function LanguageSwitcher({ className }: { className?: string }) {
    const { url } = usePage();
    const current = usePublicLocale();

    return (
        <DropdownMenu modal={false}>
            <DropdownMenuTrigger
                aria-label={`${shellCopy[current].language}: ${PUBLIC_LOCALE_LABELS[current]}`}
                className={cn(
                    'inline-flex h-11 items-center gap-2 rounded-full bg-[#f7f8fd] px-3.5 text-sm font-semibold text-[#0e1b16] transition-colors outline-none hover:text-primary focus-visible:ring-2 focus-visible:ring-primary/40 sm:h-12 sm:px-4',
                    className,
                )}
            >
                <LocaleFlag locale={current} className="h-4 w-6" />
                <span className="hidden uppercase xl:inline">{current}</span>
                <ChevronDown className="size-4 opacity-60" />
            </DropdownMenuTrigger>
            <DropdownMenuContent
                align="end"
                className="w-44 rounded-2xl border-0 p-1.5 shadow-[0_20px_50px_-20px_rgba(14,27,22,0.35)]"
            >
                {PUBLIC_LOCALES.map((locale) => (
                    <DropdownMenuItem
                        key={locale}
                        asChild
                        className="rounded-xl px-3 py-2.5"
                    >
                        <a
                            href={localeHref(url, locale)}
                            hrefLang={locale}
                            aria-current={
                                locale === current ? 'true' : undefined
                            }
                            className="flex items-center gap-3 font-medium"
                        >
                            <LocaleFlag locale={locale} className="h-4 w-6" />
                            <span className="flex-1">
                                {PUBLIC_LOCALE_LABELS[locale]}
                            </span>
                            {locale === current && (
                                <Check className="size-4 text-primary" />
                            )}
                        </a>
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
