import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';
import type { PublicFooter } from '@/types';

const APPLE_ICON = (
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

const PLAY_ICON = (
    <svg
        width="24"
        height="24"
        viewBox="0 0 24 24"
        fill="currentColor"
        aria-hidden="true"
    >
        <path d="M4 3.5v17l9.3-8.5L4 3.5Zm10.7 9.8L6.6 21l11-6.2-2.9-1.5Zm0-2.6 2.9-1.5L6.6 3l8.1 7.7Zm4.3.5-1.9-1.1-3.1 2.9 3.1 2.9 1.9-1.1c.8-.5.8-1.6 0-2.1Z" />
    </svg>
);

function StoreBadge({
    url,
    icon,
    store,
    availableLabel,
}: {
    url: string | null;
    icon: ReactNode;
    store: string;
    availableLabel: string;
}) {
    const content = (
        <>
            {icon}
            <span>
                {url ? availableLabel : 'Segera hadir di'}
                <b className="block text-base">{store}</b>
            </span>
        </>
    );
    const classes =
        'flex h-[58px] items-center gap-3 rounded-2xl px-5 text-left text-[13px] text-white';

    if (!url) {
        return <div className={cn(classes, 'bg-white/10')}>{content}</div>;
    }

    return (
        <a
            href={url}
            target="_blank"
            rel="noopener noreferrer"
            className={cn(
                classes,
                'bg-black/40 ring-1 ring-white/25 transition hover:-translate-y-0.5 hover:bg-black/60',
            )}
        >
            {content}
        </a>
    );
}

/**
 * App Store and Google Play badges. Each links to its store once an admin sets the link in the
 * settings, and says "Segera hadir" until then.
 */
export function StoreBadges({ className }: { className?: string }) {
    const stores = usePage<{ footer?: PublicFooter }>().props.footer?.stores;

    return (
        <div className={cn('flex flex-wrap justify-center gap-3', className)}>
            <StoreBadge
                url={stores?.ios ?? null}
                icon={APPLE_ICON}
                store="App Store"
                availableLabel="Unduh di"
            />
            <StoreBadge
                url={stores?.android ?? null}
                icon={PLAY_ICON}
                store="Google Play"
                availableLabel="Dapatkan di"
            />
        </div>
    );
}
