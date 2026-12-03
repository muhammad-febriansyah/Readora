import { useId } from 'react';
import { cn } from '@/lib/utils';

type LocaleFlagProps = {
    locale: string;
    className?: string;
};

/**
 * Small inline SVG flags for the content languages. SVG keeps them identical on every OS,
 * unlike flag emoji, which Windows shows as letters.
 */
export function LocaleFlag({ locale, className }: LocaleFlagProps) {
    const id = useId().replace(/:/g, '');
    const classes = cn('inline-block h-3.5 w-5 shrink-0 overflow-hidden rounded-[3px] ring-1 ring-black/10', className);

    if (locale === 'id') {
        return (
            <svg viewBox="0 0 30 20" className={classes} aria-hidden="true">
                <rect width="30" height="10" fill="#E70011" />
                <rect y="10" width="30" height="10" fill="#FFFFFF" />
            </svg>
        );
    }

    if (locale === 'en') {
        return (
            <svg viewBox="0 0 60 30" preserveAspectRatio="xMidYMid slice" className={classes} aria-hidden="true">
                <clipPath id={`${id}-s`}>
                    <path d="M0,0 v30 h60 v-30 z" />
                </clipPath>
                <clipPath id={`${id}-t`}>
                    <path d="M30,15 h30 v15 z v15 h-30 z h-30 v-15 z v-15 h30 z" />
                </clipPath>
                <g clipPath={`url(#${id}-s)`}>
                    <path d="M0,0 v30 h60 v-30 z" fill="#012169" />
                    <path d="M0,0 L60,30 M60,0 L0,30" stroke="#FFFFFF" strokeWidth="6" />
                    <path d="M0,0 L60,30 M60,0 L0,30" clipPath={`url(#${id}-t)`} stroke="#C8102E" strokeWidth="4" />
                    <path d="M30,0 v30 M0,15 h60" stroke="#FFFFFF" strokeWidth="10" />
                    <path d="M30,0 v30 M0,15 h60" stroke="#C8102E" strokeWidth="6" />
                </g>
            </svg>
        );
    }

    if (locale === 'ms') {
        return (
            <svg viewBox="0 0 28 14" preserveAspectRatio="xMidYMid slice" className={classes} aria-hidden="true">
                {Array.from({ length: 14 }, (_, stripe) => (
                    <rect key={stripe} y={stripe} width="28" height="1" fill={stripe % 2 === 0 ? '#CC0001' : '#FFFFFF'} />
                ))}
                <rect width="14" height="8" fill="#010066" />
                <circle cx="5.2" cy="4" r="2.9" fill="#FFCC00" />
                <circle cx="6.1" cy="4" r="2.4" fill="#010066" />
                <polygon points="10,1.6 10.55,3.25 12.3,3.25 10.9,4.25 11.4,5.9 10,4.9 8.6,5.9 9.1,4.25 7.7,3.25 9.45,3.25" fill="#FFCC00" />
            </svg>
        );
    }

    return null;
}
