import { usePage } from '@inertiajs/react';
import { ArrowUpRight, QrCode } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { ReactElement, ReactNode } from 'react';
import { APPLE_ICON, PLAY_ICON } from '@/components/marketing/store-badges';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { shellCopy } from '@/lang/public/shell';
import { useCopy } from '@/lib/public-locale';
import { cn } from '@/lib/utils';
import type { PublicFooter } from '@/types';

type Store = {
    key: 'ios' | 'android';
    name: string;
    devices: string;
    icon: ReactNode;
    url: string | null;
};

/**
 * A download button that opens the two app stores instead of jumping down the page. A store
 * without a link yet shows "Segera hadir". On a phone, the store of that phone comes first.
 */
export function DownloadMenu({
    children,
    qrHref,
    align = 'end',
}: {
    children: ReactElement;
    qrHref: string;
    align?: 'start' | 'center' | 'end';
}) {
    const copy = useCopy(shellCopy).downloadMenu;
    const stores = usePage<{ footer?: PublicFooter }>().props.footer?.stores;
    const [isAndroid, setIsAndroid] = useState(false);
    const [open, setOpen] = useState(false);

    useEffect(() => {
        setIsAndroid(/android/i.test(window.navigator.userAgent));
    }, []);

    const apple: Store = {
        key: 'ios',
        name: 'App Store',
        devices: copy.iosDevices,
        icon: APPLE_ICON,
        url: stores?.ios ?? null,
    };
    const play: Store = {
        key: 'android',
        name: 'Google Play',
        devices: copy.androidDevices,
        icon: PLAY_ICON,
        url: stores?.android ?? null,
    };
    const ordered = isAndroid ? [play, apple] : [apple, play];

    return (
        <Popover open={open} onOpenChange={setOpen}>
            <PopoverTrigger asChild>{children}</PopoverTrigger>
            <PopoverContent
                align={align}
                sideOffset={10}
                className="z-[60] w-[min(330px,calc(100vw-32px))] rounded-3xl border-0 p-3 shadow-[0_24px_60px_-24px_rgba(14,27,22,0.45)]"
            >
                <div className="px-2 pt-1 pb-3">
                    <p className="text-[15px] font-bold text-[#0e1b16]">
                        {copy.title}
                    </p>
                    <p className="text-[13px] text-[#56665f]">
                        {copy.subtitle}
                    </p>
                </div>
                <div className="grid gap-1.5">
                    {ordered.map((store) => (
                        <StoreOption
                            key={store.key}
                            store={store}
                            comingSoon={copy.comingSoon}
                        />
                    ))}
                </div>
                <a
                    href={qrHref}
                    onClick={() => setOpen(false)}
                    className="mt-2 hidden items-center gap-2 rounded-2xl px-3 py-2.5 text-[13px] font-medium text-[#56665f] transition-colors hover:bg-[#f7f8fd] hover:text-primary lg:flex"
                >
                    <QrCode className="size-4" />
                    {copy.qr}
                </a>
            </PopoverContent>
        </Popover>
    );
}

function StoreOption({
    store,
    comingSoon,
}: {
    store: Store;
    comingSoon: string;
}) {
    const content = (
        <>
            <span className="flex size-11 shrink-0 items-center justify-center rounded-xl bg-black text-white">
                {store.icon}
            </span>
            <span className="min-w-0 flex-1">
                <b className="block text-[15px] text-[#0e1b16]">{store.name}</b>
                <span className="block text-[12.5px] leading-snug text-[#56665f]">
                    {store.devices}
                </span>
            </span>
            {store.url ? (
                <ArrowUpRight className="size-[18px] shrink-0 text-[#56665f] transition-colors group-hover:text-primary" />
            ) : (
                <span className="shrink-0 rounded-full bg-[#f1f3f6] px-2.5 py-1 text-[11.5px] font-semibold text-[#56665f]">
                    {comingSoon}
                </span>
            )}
        </>
    );
    const classes =
        'group flex items-center gap-3 rounded-2xl p-2.5 text-left transition-colors';

    if (!store.url) {
        return (
            <div aria-disabled="true" className={cn(classes, 'opacity-70')}>
                {content}
            </div>
        );
    }

    return (
        <a
            href={store.url}
            target="_blank"
            rel="noopener noreferrer"
            className={cn(classes, 'hover:bg-[#f7f8fd]')}
        >
            {content}
        </a>
    );
}
