export type BadgeTone = 'success' | 'warning' | 'danger' | 'info' | 'violet' | 'orange' | 'teal' | 'neutral';

export const CONTENT_STATUS_TONES: Record<string, BadgeTone> = {
    draft: 'neutral',
    published: 'success',
};

export const ORDER_STATUS_TONES: Record<string, BadgeTone> = {
    pending: 'warning',
    paid: 'success',
    expired: 'neutral',
    failed: 'danger',
    refunded: 'orange',
};

export const REFUND_STATUS_TONES: Record<string, BadgeTone> = {
    pending: 'warning',
    approved: 'success',
    rejected: 'danger',
};

export const WITHDRAWAL_STATUS_TONES: Record<string, BadgeTone> = {
    pending: 'warning',
    paid: 'success',
    rejected: 'danger',
};

export const AFFILIATE_STATUS_TONES: Record<string, BadgeTone> = {
    pending: 'warning',
    active: 'success',
    suspended: 'danger',
};

export const AUDIO_STATUS_TONES: Record<string, BadgeTone> = {
    pending: 'warning',
    processing: 'info',
    ready: 'success',
    failed: 'danger',
    stale: 'orange',
};

export const DEEP_DIVE_STATUS_TONES: Record<string, BadgeTone> = {
    queued: 'warning',
    generating: 'info',
    draft: 'neutral',
    published: 'success',
    failed: 'danger',
};

export const ROLE_TONES: Record<string, BadgeTone> = {
    admin: 'violet',
    user: 'info',
};

export const MEMBERSHIP_STATUS_TONES: Record<string, BadgeTone> = {
    active: 'success',
    scheduled: 'info',
    expired: 'neutral',
    revoked: 'danger',
};

export const LOCALE_TONES: Record<string, BadgeTone> = {
    id: 'teal',
    en: 'info',
    ms: 'violet',
};
