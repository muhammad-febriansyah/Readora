import { cn } from '@/lib/utils';

/**
 * App Store and Google Play badges. The apps are not released yet, so they are labels, not links.
 */
export function StoreBadges({ className }: { className?: string }) {
    return (
        <div className={cn('flex flex-wrap justify-center gap-3', className)}>
            <div className="flex h-[58px] items-center gap-3 rounded-2xl bg-white/10 px-5 text-left text-[13px] text-white">
                <svg
                    width="26"
                    height="26"
                    viewBox="0 0 24 24"
                    fill="currentColor"
                    aria-hidden="true"
                >
                    <path d="M16.4 12.6c0-2.2 1.8-3.3 1.9-3.4-1-1.5-2.6-1.7-3.2-1.7-1.4-.1-2.7.8-3.4.8-.7 0-1.8-.8-2.9-.8-1.5 0-2.9.9-3.7 2.2-1.6 2.7-.4 6.8 1.1 9 .8 1.1 1.7 2.3 2.8 2.2 1.1 0 1.6-.7 2.9-.7 1.4 0 1.7.7 2.9.7 1.2 0 2-1.1 2.7-2.2.9-1.3 1.2-2.5 1.2-2.6 0 0-2.3-.9-2.3-3.5ZM14.2 6c.6-.7 1-1.8.9-2.8-.9 0-2 .6-2.6 1.3-.6.7-1.1 1.7-.9 2.7 1 .1 2-.5 2.6-1.2Z" />
                </svg>
                <span>
                    Segera hadir di<b className="block text-base">App Store</b>
                </span>
            </div>
            <div className="flex h-[58px] items-center gap-3 rounded-2xl bg-white/10 px-5 text-left text-[13px] text-white">
                <svg
                    width="24"
                    height="24"
                    viewBox="0 0 24 24"
                    fill="currentColor"
                    aria-hidden="true"
                >
                    <path d="M4 3.5v17l9.3-8.5L4 3.5Zm10.7 9.8L6.6 21l11-6.2-2.9-1.5Zm0-2.6 2.9-1.5L6.6 3l8.1 7.7Zm4.3.5-1.9-1.1-3.1 2.9 3.1 2.9 1.9-1.1c.8-.5.8-1.6 0-2.1Z" />
                </svg>
                <span>
                    Segera hadir di
                    <b className="block text-base">Google Play</b>
                </span>
            </div>
        </div>
    );
}
