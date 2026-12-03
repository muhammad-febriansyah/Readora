/**
 * Badge colors for every status and label in the admin.
 *
 * Rules: values inside one group never share a color, and groups that sit side by side in the
 * same table (for example content status, voice status, and language) use different hues.
 * The same meaning keeps the same color everywhere (published = emerald, failed = rose, …).
 */
export type BadgeTone =
    | 'success'
    | 'emerald'
    | 'teal'
    | 'cyan'
    | 'sky'
    | 'info'
    | 'indigo'
    | 'violet'
    | 'purple'
    | 'pink'
    | 'rose'
    | 'danger'
    | 'orange'
    | 'amber'
    | 'warning'
    | 'lime'
    | 'neutral'
    | 'stone';

export const CONTENT_STATUS_TONES: Record<string, BadgeTone> = {
    draft: 'stone',
    published: 'emerald',
};

export const AUDIO_STATUS_TONES: Record<string, BadgeTone> = {
    pending: 'amber',
    processing: 'sky',
    ready: 'teal',
    failed: 'rose',
    stale: 'orange',
};

export const DEEP_DIVE_STATUS_TONES: Record<string, BadgeTone> = {
    queued: 'amber',
    generating: 'sky',
    draft: 'stone',
    published: 'emerald',
    failed: 'rose',
};

export const SUMMARY_DRAFT_TONES: Record<string, BadgeTone> = {
    generating: 'sky',
    ready: 'cyan',
    applied: 'indigo',
    failed: 'rose',
};

/** How well the AI knew the book before writing a summary draft. */
export const AI_KNOWLEDGE_TONES: Record<string, BadgeTone> = {
    high: 'emerald',
    medium: 'amber',
    low: 'rose',
};

export const ORDER_STATUS_TONES: Record<string, BadgeTone> = {
    pending: 'warning',
    paid: 'success',
    expired: 'neutral',
    failed: 'danger',
    refunded: 'purple',
};

export const REFUND_STATUS_TONES: Record<string, BadgeTone> = {
    pending: 'warning',
    approved: 'success',
    rejected: 'danger',
};

export const AI_TOKEN_TRANSACTION_TONES: Record<string, BadgeTone> = {
    purchase: 'success',
    usage: 'sky',
    usage_return: 'teal',
    refund_hold: 'warning',
    refund_release: 'indigo',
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

export const MEMBERSHIP_STATUS_TONES: Record<string, BadgeTone> = {
    active: 'success',
    scheduled: 'indigo',
    expired: 'neutral',
    revoked: 'danger',
};

export const ROLE_TONES: Record<string, BadgeTone> = {
    admin: 'violet',
    user: 'info',
};

/** Account state on the users list, shown next to role and membership. */
export const ACCOUNT_STATUS_TONES: Record<'active' | 'inactive', BadgeTone> = {
    active: 'teal',
    inactive: 'rose',
};

/** Whether a user currently has a membership, shown next to role and account state. */
export const MEMBER_TONES: Record<'member' | 'free', BadgeTone> = {
    member: 'success',
    free: 'stone',
};

/** Generic on/off switch for banners, plans, coupons, testimonials, FAQs, and similar records. */
export const ACTIVE_TONES: Record<'active' | 'inactive', BadgeTone> = {
    active: 'success',
    inactive: 'neutral',
};

export const LOCALE_TONES: Record<string, BadgeTone> = {
    id: 'rose',
    en: 'info',
    ms: 'amber',
};

export const SUMMARY_REPORT_STATUS_TONES: Record<string, BadgeTone> = {
    open: 'warning',
    resolved: 'success',
    dismissed: 'neutral',
};

export const SUMMARY_REPORT_CATEGORY_TONES: Record<string, BadgeTone> = {
    typo: 'cyan',
    inaccurate: 'danger',
    incomplete: 'orange',
    translation: 'indigo',
    audio: 'violet',
    other: 'stone',
};

export const FAQ_CATEGORY_TONES: Record<string, BadgeTone> = {
    general: 'sky',
    membership: 'purple',
};

export const COMMENT_VISIBILITY_TONES: Record<'visible' | 'hidden', BadgeTone> = {
    visible: 'emerald',
    hidden: 'orange',
};

export const COMMENT_REPORTS_TONES: Record<'reported' | 'clean', BadgeTone> = {
    reported: 'danger',
    clean: 'neutral',
};

export const HTTP_METHOD_TONES: Record<string, BadgeTone> = {
    POST: 'success',
    PUT: 'info',
    PATCH: 'indigo',
    DELETE: 'danger',
};

export const SETUP_STATE_TONES: Record<'ready' | 'missing', BadgeTone> = {
    ready: 'success',
    missing: 'warning',
};
