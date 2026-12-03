import { usePage } from '@inertiajs/react';
import { ArrowUp, ArrowUpRight, Mail, MessageCircle, X } from 'lucide-react';
import { useEffect, useId, useRef, useState } from 'react';
import type { ReactNode } from 'react';
import { shellCopy } from '@/lang/public/shell';
import { useCopy } from '@/lib/public-locale';
import { cn } from '@/lib/utils';
import type { PublicFooter } from '@/types';

function prefersReducedMotion(): boolean {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

/**
 * Round "back to top" button with its label running around the edge.
 */
function ScrollToTop({ visible }: { visible: boolean }) {
    const pathId = useId().replace(/:/g, '');
    const copy = useCopy(shellCopy).floating;

    return (
        <button
            type="button"
            aria-label={copy.backToTop}
            tabIndex={visible ? 0 : -1}
            onClick={() =>
                window.scrollTo({
                    top: 0,
                    behavior: prefersReducedMotion() ? 'auto' : 'smooth',
                })
            }
            className={cn(
                'group relative flex size-16 items-center justify-center rounded-full bg-white shadow-[0_14px_30px_-14px_rgba(14,27,22,0.45)] ring-1 ring-[#e3e8ee] transition-all duration-300',
                visible
                    ? 'translate-y-0 opacity-100'
                    : 'pointer-events-none translate-y-3 opacity-0',
            )}
        >
            <svg
                viewBox="0 0 64 64"
                aria-hidden="true"
                className="mk-spin-slow absolute inset-0 size-full text-[#0e1b16]"
            >
                <defs>
                    <path
                        id={pathId}
                        d="M32,32 m-24,0 a24,24 0 1,1 48,0 a24,24 0 1,1 -48,0"
                    />
                </defs>
                <text className="fill-current text-[6.5px] font-bold uppercase">
                    <textPath
                        href={`#${pathId}`}
                        textLength="148"
                        lengthAdjust="spacing"
                    >
                        {copy.backToTopRing}
                    </textPath>
                </text>
            </svg>
            <span className="flex size-8 items-center justify-center rounded-full bg-primary text-white transition-transform group-hover:-translate-y-0.5">
                <ArrowUp className="size-4" strokeWidth={2.5} />
            </span>
        </button>
    );
}

function ContactOption({
    href,
    icon,
    title,
    subtitle,
    tone,
    external = false,
}: {
    href: string;
    icon: ReactNode;
    title: string;
    subtitle: string;
    tone: string;
    external?: boolean;
}) {
    return (
        <a
            href={href}
            target={external ? '_blank' : undefined}
            rel={external ? 'noopener noreferrer' : undefined}
            className="group flex items-center gap-3 rounded-2xl px-3 py-3 transition-colors hover:bg-[#f7f8fd]"
        >
            <span
                className={cn(
                    'flex size-11 flex-none items-center justify-center rounded-full text-white',
                    tone,
                )}
            >
                {icon}
            </span>
            <span className="min-w-0 flex-1">
                <b className="block text-[15px] text-[#0e1b16]">{title}</b>
                <span className="block truncate text-[13px] text-[#56665f]">
                    {subtitle}
                </span>
            </span>
            <ArrowUpRight className="size-4 flex-none text-[#a7b5ae] transition-colors group-hover:text-primary" />
        </a>
    );
}

/**
 * Floating buttons on the public website: back to top, and a contact panel for WhatsApp and email
 * when the admin has filled them in.
 */
export function FloatingActions() {
    const footer = usePage<{ footer?: PublicFooter }>().props.footer;
    const copy = useCopy(shellCopy).floating;
    const [scrolled, setScrolled] = useState(false);
    const [open, setOpen] = useState(false);
    const panelRef = useRef<HTMLDivElement>(null);
    const panelId = useId();
    const hasContact = Boolean(footer?.whatsapp || footer?.contact_email);

    useEffect(() => {
        const update = () => setScrolled(window.scrollY > 600);

        update();
        window.addEventListener('scroll', update, { passive: true });

        return () => window.removeEventListener('scroll', update);
    }, []);

    useEffect(() => {
        if (!open) {
            return;
        }

        const closeOnEscape = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                setOpen(false);
            }
        };
        const closeOnOutsideClick = (event: PointerEvent) => {
            if (
                panelRef.current &&
                !panelRef.current.contains(event.target as Node)
            ) {
                setOpen(false);
            }
        };

        document.addEventListener('keydown', closeOnEscape);
        document.addEventListener('pointerdown', closeOnOutsideClick);

        return () => {
            document.removeEventListener('keydown', closeOnEscape);
            document.removeEventListener('pointerdown', closeOnOutsideClick);
        };
    }, [open]);

    return (
        <div className="fixed right-4 bottom-4 z-50 flex flex-col items-end gap-3 sm:right-6 sm:bottom-6">
            <ScrollToTop visible={scrolled} />

            {hasContact && footer && (
                <div ref={panelRef} className="relative">
                    <div
                        id={panelId}
                        role="dialog"
                        aria-label={copy.panel}
                        className={cn(
                            'absolute right-0 bottom-full mb-3 w-[300px] origin-bottom-right rounded-3xl bg-white p-2 shadow-[0_30px_60px_-24px_rgba(14,27,22,0.45)] ring-1 ring-[#e3e8ee] transition-all duration-200',
                            open
                                ? 'scale-100 opacity-100'
                                : 'pointer-events-none scale-95 opacity-0',
                        )}
                    >
                        <div className="border-b border-[#eef1f4] px-3 pt-3 pb-3.5">
                            <b className="block text-base text-[#0e1b16]">
                                {copy.helpTitle}
                            </b>
                            <span className="mt-1 flex items-center gap-2 text-[13px] text-[#56665f]">
                                <span className="size-2 rounded-full bg-[#22c55e]" />
                                {copy.helpStatus}
                            </span>
                        </div>
                        <div className="flex flex-col py-1">
                            {footer.whatsapp && (
                                <ContactOption
                                    href={`https://wa.me/${footer.whatsapp}?text=${encodeURIComponent(copy.whatsappGreeting)}`}
                                    icon={<MessageCircle className="size-5" />}
                                    title={copy.whatsappTitle}
                                    subtitle={copy.whatsappSubtitle}
                                    tone="bg-[#25d366]"
                                    external
                                />
                            )}
                            {footer.contact_email && (
                                <ContactOption
                                    href={`mailto:${footer.contact_email}`}
                                    icon={<Mail className="size-5" />}
                                    title={copy.emailTitle}
                                    subtitle={footer.contact_email}
                                    tone="bg-primary"
                                />
                            )}
                        </div>
                    </div>

                    <button
                        type="button"
                        aria-expanded={open}
                        aria-controls={panelId}
                        aria-label={open ? copy.close : copy.open}
                        onClick={() => setOpen((value) => !value)}
                        className="relative flex size-14 items-center justify-center rounded-full bg-primary text-white shadow-[0_16px_32px_-12px_rgba(1,96,64,0.7)] ring-4 ring-[#016040]/15 transition-transform hover:scale-105"
                    >
                        {open ? (
                            <X className="size-6" />
                        ) : (
                            <MessageCircle className="size-6" />
                        )}
                        {!open && (
                            <span className="absolute top-0.5 right-0.5 size-3.5 rounded-full border-2 border-white bg-[#22c55e]" />
                        )}
                    </button>
                </div>
            )}
        </div>
    );
}
