import { Link, usePage } from '@inertiajs/react';
import { Mail, MapPin, MessageCircle, Phone } from 'lucide-react';
import type { ReactNode } from 'react';
import { SiteBrand } from '@/components/marketing/site-header';
import { SOCIAL_LABELS, SocialIcon } from '@/components/marketing/social-icon';
import { home } from '@/routes';
import blog from '@/routes/blog';
import pages from '@/routes/pages';
import type { PublicFooter } from '@/types';

const DEFAULT_ABOUT =
    'Ringkasan buku terbaik dalam teks dan audio, dengan Libbi untuk bertanya tentang isinya. Tersedia dalam bahasa Indonesia, English, dan Melayu.';

type FooterLink = { label: string; href: string; internal?: boolean };

/**
 * A WhatsApp number from the settings shown the Indonesian way, such as +62 812-3456-7890.
 */
export function formatWhatsApp(number: string): string {
    const local = number.startsWith('62')
        ? number.slice(2)
        : number.replace(/^0/, '');
    const groups = [
        local.slice(0, 3),
        local.slice(3, 7),
        local.slice(7),
    ].filter(Boolean);

    return `+62 ${groups.join('-')}`;
}

function FooterColumn({
    title,
    links,
}: {
    title: string;
    links: FooterLink[];
}) {
    return (
        <div>
            <h3 className="text-xs font-bold tracking-[0.14em] text-[#0e1b16] uppercase">
                {title}
            </h3>
            <ul className="mt-5 flex flex-col gap-3.5 text-[15px] text-[#56665f]">
                {links.map((link) => (
                    <li key={link.label}>
                        {link.internal ? (
                            <Link
                                href={link.href}
                                className="transition-colors hover:text-primary"
                            >
                                {link.label}
                            </Link>
                        ) : (
                            <a
                                href={link.href}
                                className="transition-colors hover:text-primary"
                            >
                                {link.label}
                            </a>
                        )}
                    </li>
                ))}
            </ul>
        </div>
    );
}

function ContactRow({
    href,
    icon,
    children,
    external = false,
}: {
    href: string;
    icon: ReactNode;
    children: ReactNode;
    external?: boolean;
}) {
    return (
        <a
            href={href}
            target={external ? '_blank' : undefined}
            rel={external ? 'noopener noreferrer' : undefined}
            className="group flex items-center gap-3 text-[15px] text-[#3d4a44] transition-colors hover:text-primary"
        >
            <span className="flex size-9 flex-none items-center justify-center rounded-xl bg-white text-primary shadow-[0_6px_16px_-10px_rgba(1,64,43,0.5)] ring-1 ring-[#e3e8ee] transition-colors group-hover:bg-primary group-hover:text-white">
                {icon}
            </span>
            {children}
        </a>
    );
}

/**
 * Footer of the public website: about text, contact, social links, and the site's pages.
 */
export function SiteFooter({ faqHref }: { faqHref?: string }) {
    const footer = usePage<{ footer?: PublicFooter }>().props.footer;
    const homeUrl = home.url();
    const productLinks: FooterLink[] = [
        { label: 'Fitur', href: `${homeUrl}#fitur` },
        { label: 'Cara kerja', href: `${homeUrl}#cara` },
        { label: 'Harga', href: `${homeUrl}#harga` },
        { label: 'Bandingkan', href: `${homeUrl}#banding` },
        { label: 'Program afiliasi', href: `${homeUrl}#afiliasi` },
    ];
    const resourceLinks: FooterLink[] = [
        {
            label: 'Tentang kami',
            href: pages.show.url('tentang'),
            internal: true,
        },
        { label: 'Blog', href: blog.index.url(), internal: true },
        ...(faqHref ? [{ label: 'FAQ', href: faqHref }] : []),
        { label: 'Unduh aplikasi', href: `${homeUrl}#unduh` },
    ];
    const legalLinks: FooterLink[] = [
        {
            label: 'Kebijakan privasi',
            href: pages.show.url('privacy'),
            internal: true,
        },
        {
            label: 'Syarat layanan',
            href: pages.show.url('terms'),
            internal: true,
        },
        {
            label: 'Kebijakan refund',
            href: pages.show.url('refund'),
            internal: true,
        },
    ];

    const hasContact = Boolean(
        footer?.contact_email ||
        footer?.whatsapp ||
        footer?.phone ||
        footer?.address,
    );

    return (
        <footer className="relative mt-20 overflow-hidden border-t border-[#e3e8ee] bg-gradient-to-b from-white to-[#eef6f1]">
            <div
                aria-hidden="true"
                className="pointer-events-none absolute -top-40 -left-40 size-[480px] rounded-full bg-[radial-gradient(circle,rgba(142,230,189,0.35),transparent_65%)]"
            />
            <div
                aria-hidden="true"
                className="pointer-events-none absolute -right-32 -bottom-48 size-[520px] rounded-full bg-[radial-gradient(circle,rgba(245,165,36,0.12),transparent_65%)]"
            />

            <div className="relative mx-auto max-w-[1200px] px-5 pt-16 pb-8 sm:px-8 sm:pt-20">
                <div className="grid gap-10 sm:grid-cols-2 lg:grid-cols-[minmax(0,1.3fr)_repeat(3,minmax(0,0.8fr))_minmax(0,1.3fr)] lg:gap-8">
                    <div className="flex flex-col gap-6">
                        <SiteBrand />
                        <p className="max-w-sm text-[15px] leading-relaxed text-[#56665f]">
                            {footer?.about ?? DEFAULT_ABOUT}
                        </p>

                        {footer && footer.social.length > 0 && (
                            <div>
                                <h3 className="text-xs font-bold tracking-[0.14em] text-[#56665f] uppercase">
                                    Ikuti kami
                                </h3>
                                <div className="mt-3 flex flex-wrap gap-2">
                                    {footer.social.map((item) => (
                                        <a
                                            key={item.network}
                                            href={item.url}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            aria-label={
                                                SOCIAL_LABELS[item.network] ??
                                                item.network
                                            }
                                            className="flex size-10 items-center justify-center rounded-full bg-white text-[#3d4a44] ring-1 ring-[#e3e8ee] transition hover:-translate-y-0.5 hover:bg-primary hover:text-white hover:ring-primary"
                                        >
                                            <SocialIcon
                                                network={item.network}
                                                className="size-[18px]"
                                            />
                                        </a>
                                    ))}
                                </div>
                            </div>
                        )}
                    </div>

                    <FooterColumn title="Produk" links={productLinks} />
                    <FooterColumn title="Sumber" links={resourceLinks} />
                    <FooterColumn title="Legal" links={legalLinks} />
                    {footer && hasContact && (
                        <div>
                            <h3 className="text-xs font-bold tracking-[0.14em] text-[#0e1b16] uppercase">
                                Kontak
                            </h3>
                            <div className="mt-5 flex flex-col gap-3">
                                {footer.contact_email && (
                                    <ContactRow
                                        href={`mailto:${footer.contact_email}`}
                                        icon={<Mail className="size-4" />}
                                    >
                                        {footer.contact_email}
                                    </ContactRow>
                                )}
                                {footer.whatsapp && (
                                    <ContactRow
                                        href={`https://wa.me/${footer.whatsapp}`}
                                        icon={
                                            <MessageCircle className="size-4" />
                                        }
                                        external
                                    >
                                        {formatWhatsApp(footer.whatsapp)}
                                    </ContactRow>
                                )}
                                {footer.phone && (
                                    <ContactRow
                                        href={`tel:${footer.phone.replace(/[^0-9+]/g, '')}`}
                                        icon={<Phone className="size-4" />}
                                    >
                                        {footer.phone}
                                    </ContactRow>
                                )}
                                {footer.address && (
                                    <ContactRow
                                        href={`https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(footer.address)}`}
                                        icon={<MapPin className="size-4" />}
                                        external
                                    >
                                        <span>{footer.address}</span>
                                    </ContactRow>
                                )}
                            </div>
                        </div>
                    )}
                </div>

                <p
                    aria-hidden="true"
                    className="pointer-events-none mt-16 bg-gradient-to-b from-[#016040]/15 to-transparent bg-clip-text text-center text-[min(19vw,220px)] leading-[0.8] font-bold tracking-[-0.06em] text-transparent select-none"
                >
                    Readora
                </p>

                <div className="mt-2 flex flex-col gap-3 border-t border-[#dbe7e1] pt-6 text-[13px] text-[#56665f] sm:flex-row sm:items-center sm:justify-between">
                    <span>
                        © {new Date().getFullYear()} Readora. Semua hak
                        dilindungi.
                    </span>
                    <span>Read more. Know more. Grow more.</span>
                </div>
            </div>
        </footer>
    );
}
