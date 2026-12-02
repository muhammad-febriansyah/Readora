import {
    Check,
    Facebook,
    Link2,
    Linkedin,
    MessageCircle,
    Send,
    Share2,
    Twitter,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import type { ReactNode } from 'react';
import { useClipboard } from '@/hooks/use-clipboard';
import { shellCopy } from '@/lang/public/shell';
import { useCopy } from '@/lib/public-locale';
import { cn } from '@/lib/utils';

type ShareTarget = {
    label: string;
    icon: ReactNode;
    tone: string;
    href: (url: string, title: string) => string;
};

const TARGETS: ShareTarget[] = [
    {
        label: 'WhatsApp',
        icon: <MessageCircle className="size-[18px]" />,
        tone: 'hover:bg-[#25d366] hover:text-white',
        href: (url, title) =>
            `https://wa.me/?text=${encodeURIComponent(`${title} ${url}`)}`,
    },
    {
        label: 'Facebook',
        icon: <Facebook className="size-[18px]" />,
        tone: 'hover:bg-[#1877f2] hover:text-white',
        href: (url) =>
            `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(url)}`,
    },
    {
        label: 'X',
        icon: <Twitter className="size-[18px]" />,
        tone: 'hover:bg-[#0e1b16] hover:text-white',
        href: (url, title) =>
            `https://x.com/intent/post?text=${encodeURIComponent(title)}&url=${encodeURIComponent(url)}`,
    },
    {
        label: 'LinkedIn',
        icon: <Linkedin className="size-[18px]" />,
        tone: 'hover:bg-[#0a66c2] hover:text-white',
        href: (url) =>
            `https://www.linkedin.com/sharing/share-offsite/?url=${encodeURIComponent(url)}`,
    },
    {
        label: 'Telegram',
        icon: <Send className="size-[18px]" />,
        tone: 'hover:bg-[#229ed9] hover:text-white',
        href: (url, title) =>
            `https://t.me/share/url?url=${encodeURIComponent(url)}&text=${encodeURIComponent(title)}`,
    },
];

/**
 * Buttons that share the current page to social media, copy its link, or open the phone's share sheet.
 */
export function ShareButtons({
    title,
    size = 'md',
    className,
}: {
    title: string;
    size?: 'sm' | 'md';
    className?: string;
}) {
    const [copied, copy] = useClipboard();
    const text = useCopy(shellCopy).share;
    const [url, setUrl] = useState('');
    const [canShareNatively, setCanShareNatively] = useState(false);
    const buttonSize = size === 'sm' ? 'size-9' : 'size-11';

    useEffect(() => {
        setUrl(window.location.href.split('#')[0]);
        setCanShareNatively(typeof navigator.share === 'function');
    }, []);

    function shareNatively(): void {
        void navigator.share({ title, url }).catch(() => undefined);
    }

    return (
        <div className={cn('flex flex-wrap items-center gap-2', className)}>
            {TARGETS.map((target) => (
                <a
                    key={target.label}
                    href={url ? target.href(url, title) : '#'}
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label={text.shareTo(target.label)}
                    title={text.shareTo(target.label)}
                    className={cn(
                        'flex items-center justify-center rounded-full bg-white text-[#3d4a44] ring-1 ring-[#e3e8ee] transition hover:-translate-y-0.5 hover:ring-transparent',
                        buttonSize,
                        target.tone,
                    )}
                >
                    {target.icon}
                </a>
            ))}
            <button
                type="button"
                onClick={() => void copy(url)}
                aria-label={text.copyLink}
                title={text.copyLink}
                className={cn(
                    'flex items-center justify-center rounded-full ring-1 transition hover:-translate-y-0.5',
                    buttonSize,
                    copied
                        ? 'bg-primary text-white ring-primary'
                        : 'bg-white text-[#3d4a44] ring-[#e3e8ee] hover:bg-[#e6f2ed] hover:text-primary',
                )}
            >
                {copied ? (
                    <Check className="size-[18px]" />
                ) : (
                    <Link2 className="size-[18px]" />
                )}
            </button>
            {canShareNatively && (
                <button
                    type="button"
                    onClick={shareNatively}
                    className={cn(
                        'inline-flex items-center gap-2 rounded-full bg-primary px-4 text-sm font-semibold text-white transition-colors hover:bg-[#01402b] md:hidden',
                        size === 'sm' ? 'h-9' : 'h-11',
                    )}
                >
                    <Share2 className="size-4" />
                    {text.share}
                </button>
            )}
            <span aria-live="polite" className="sr-only">
                {copied ? text.copied : ''}
            </span>
        </div>
    );
}
