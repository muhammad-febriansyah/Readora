import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { shellCopy } from '@/lang/public/shell';
import { useCopy } from '@/lib/public-locale';
import { cn } from '@/lib/utils';
import type { PublicFooter } from '@/types';

export const APPLE_ICON = (
    <svg
        width="26"
        height="26"
        viewBox="0 0 24 24"
        fill="currentColor"
        aria-hidden="true"
    >
        <path d="M16.4 12.6c0-2.2 1.8-3.3 1.9-3.4-1-1.5-2.6-1.7-3.2-1.7-1.4-.1-2.7.8-3.4.8-.7 0-1.8-.8-2.9-.8-1.5 0-2.9.9-3.7 2.2-1.6 2.7-.4 6.8 1.1 9 .8 1.1 1.7 2.3 2.8 2.2 1.1 0 1.6-.7 2.9-.7 1.4 0 1.7.7 2.9.7 1.2 0 2-1.1 2.7-2.2.9-1.3 1.2-2.5 1.2-2.6 0 0-2.3-.9-2.3-3.5ZM14.2 6c.6-.7 1-1.8.9-2.8-.9 0-2 .6-2.6 1.3-.6.7-1.1 1.7-.9 2.7 1 .1 2-.5 2.6-1.2Z" />
    </svg>
);

/** The Google Play mark in its own four colors. */
export const PLAY_ICON = (
    <svg width="24" height="26" viewBox="0 0 24 26" aria-hidden="true">
        <path
            d="M1.1.6 13.4 13 1.1 25.4c-.4-.3-.6-.8-.6-1.4V2c0-.6.2-1.1.6-1.4Z"
            fill="#4285F4"
        />
        <path
            d="M17.5 8.9 13.4 13 1.1.6c.3-.3.9-.4 1.5-.1l14.9 8.4Z"
            fill="#34A853"
        />
        <path
            d="M17.5 17.1 2.6 25.5c-.6.3-1.2.2-1.5-.1L13.4 13l4.1 4.1Z"
            fill="#EA4335"
        />
        <path
            d="m22.2 11.6-4.7-2.7-4.1 4.1 4.1 4.1 4.7-2.7c1-.6 1-2.2 0-2.8Z"
            fill="#FBBC04"
        />
    </svg>
);

function StoreBadge({
    url,
    icon,
    store,
    availableLabel,
    comingSoonLabel,
}: {
    url: string | null;
    icon: ReactNode;
    store: string;
    availableLabel: string;
    comingSoonLabel: string;
}) {
    const content = (
        <>
            {icon}
            <span>
                {url ? availableLabel : comingSoonLabel}
                <b className="block text-base">{store}</b>
            </span>
        </>
    );
    const classes =
        'flex h-[58px] items-center gap-3 rounded-2xl bg-black px-5 text-left text-[13px] text-white ring-1 ring-white/20';

    if (!url) {
        return <div className={classes}>{content}</div>;
    }

    return (
        <a
            href={url}
            target="_blank"
            rel="noopener noreferrer"
            className={cn(
                classes,
                'transition hover:-translate-y-0.5 hover:ring-white/50',
            )}
        >
            {content}
        </a>
    );
}

/**
 * App Store and Google Play badges. Each links to its store once an admin sets the link in the
 * settings, and says it is coming soon until then.
 */
export function StoreBadges({ className }: { className?: string }) {
    const stores = usePage<{ footer?: PublicFooter }>().props.footer?.stores;
    const copy = useCopy(shellCopy).stores;

    return (
        <div className={cn('flex flex-wrap justify-center gap-3', className)}>
            <StoreBadge
                url={stores?.ios ?? null}
                icon={APPLE_ICON}
                store="App Store"
                availableLabel={copy.appStore}
                comingSoonLabel={copy.comingSoon}
            />
            <StoreBadge
                url={stores?.android ?? null}
                icon={PLAY_ICON}
                store="Google Play"
                availableLabel={copy.googlePlay}
                comingSoonLabel={copy.comingSoon}
            />
        </div>
    );
}
