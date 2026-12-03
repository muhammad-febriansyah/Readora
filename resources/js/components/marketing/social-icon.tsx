import {
    Facebook,
    Globe,
    Instagram,
    Linkedin,
    Send,
    Twitter,
    Youtube,
} from 'lucide-react';

export const SOCIAL_LABELS: Record<string, string> = {
    instagram: 'Instagram',
    tiktok: 'TikTok',
    youtube: 'YouTube',
    facebook: 'Facebook',
    x: 'X',
    linkedin: 'LinkedIn',
    telegram: 'Telegram',
};

/**
 * Icon for a social network from the site settings.
 */
export function SocialIcon({
    network,
    className,
}: {
    network: string;
    className?: string;
}) {
    switch (network) {
        case 'instagram':
            return <Instagram className={className} />;
        case 'youtube':
            return <Youtube className={className} />;
        case 'facebook':
            return <Facebook className={className} />;
        case 'x':
            return <Twitter className={className} />;
        case 'linkedin':
            return <Linkedin className={className} />;
        case 'telegram':
            return <Send className={className} />;
        case 'tiktok':
            return (
                <svg
                    viewBox="0 0 24 24"
                    fill="currentColor"
                    aria-hidden="true"
                    className={className}
                >
                    <path d="M16.6 5.82A4.28 4.28 0 0 1 15.54 3h-3.09v12.4a2.59 2.59 0 0 1-2.59 2.5c-1.42 0-2.6-1.16-2.6-2.6 0-1.72 1.66-3.01 3.37-2.48V9.66c-3.45-.46-6.47 2.22-6.47 5.64 0 3.33 2.76 5.7 5.69 5.7 3.14 0 5.69-2.55 5.69-5.7V9.01a7.35 7.35 0 0 0 4.3 1.38V7.3s-1.88.09-3.24-1.48Z" />
                </svg>
            );
        default:
            return <Globe className={className} />;
    }
}
