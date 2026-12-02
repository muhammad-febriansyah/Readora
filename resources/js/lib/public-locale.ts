import { usePage } from '@inertiajs/react';

/**
 * Languages of the public website. The server picks one (SetPublicLocale) and shares it as the
 * `locale` prop; each page keeps its copy in a dictionary per language under resources/js/lang/public.
 */
export const PUBLIC_LOCALES = ['id', 'en', 'ms'] as const;

export type PublicLocale = (typeof PUBLIC_LOCALES)[number];

export const PUBLIC_LOCALE_LABELS: Record<PublicLocale, string> = {
    id: 'Indonesia',
    en: 'English',
    ms: 'Melayu',
};

const INTL_LOCALES: Record<PublicLocale, string> = {
    id: 'id-ID',
    en: 'en-GB',
    ms: 'ms-MY',
};

export function isPublicLocale(value: unknown): value is PublicLocale {
    return (
        typeof value === 'string' &&
        (PUBLIC_LOCALES as readonly string[]).includes(value)
    );
}

/**
 * The language the server picked for this page, Indonesian when none was shared.
 */
export function usePublicLocale(): PublicLocale {
    const locale = usePage<{ locale?: string }>().props.locale;

    return isPublicLocale(locale) ? locale : 'id';
}

/**
 * The copy of a dictionary in the page's language.
 */
export function useCopy<T>(copy: Record<PublicLocale, T>): T {
    return copy[usePublicLocale()];
}

/**
 * The locale string for Intl formatters and toLocaleString, such as "id-ID".
 */
export function intlLocale(locale: PublicLocale): string {
    return INTL_LOCALES[locale];
}

/**
 * A date such as "2 Desember 2026" in the page's language.
 */
export function formatLongDate(
    value: string | Date,
    locale: PublicLocale,
): string {
    return new Intl.DateTimeFormat(intlLocale(locale), {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(new Date(value));
}

/**
 * The same address in another language. The language is always written in the link, so switching
 * back to Indonesian also replaces the language remembered in the cookie.
 */
export function localeHref(url: string, locale: PublicLocale): string {
    const address = new URL(url, 'http://readora.local');
    address.searchParams.set('locale', locale);
    address.searchParams.delete('page');

    return `${address.pathname}${address.search}${address.hash}`;
}
