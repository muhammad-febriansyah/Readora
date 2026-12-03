import type { AdminLocaleOption } from './admin-books';
import type { AdminListFilters } from './admin-master';
import type { Paginated } from './book';
import type { ContentLocale } from './settings';

export type LocalizedValues = Partial<Record<ContentLocale, string>>;

export type AdminBanner = {
    id: number;
    placement: string;
    title: LocalizedValues;
    body: LocalizedValues;
    display_title: string | null;
    image_url: string | null;
    link_url: string | null;
    is_active: boolean;
    starts_at: string | null;
    ends_at: string | null;
    sort_order: number;
};

export type AdminBannersPageProps = {
    banners: Paginated<AdminBanner>;
    filters: AdminListFilters;
    pageSizes: number[];
};

export type AdminBannerFormProps = {
    banner: AdminBanner | null;
    locales: AdminLocaleOption[];
    placements: string[];
};

export type AdminAnnouncementRow = {
    id: number;
    title: string | null;
    body: string | null;
    readers_count: number;
    published_at: string | null;
};

export type AdminAnnouncementsPageProps = {
    announcements: Paginated<AdminAnnouncementRow>;
    filters: AdminListFilters;
    pageSizes: number[];
    locales: AdminLocaleOption[];
    /** Whether Firebase is set up, so announcements can also go out as push notifications. */
    pushReady: boolean;
};

export type AdminCommentRow = {
    id: number;
    body: string;
    book: { id: number; title: string };
    author: { id: number; name: string; email: string };
    is_hidden: boolean;
    photos: { id: number; url: string; is_pending: boolean }[];
    reports_count: number;
    reports: AdminCommentReport[];
    created_at: string | null;
};

export type AdminCommentReport = {
    id: number;
    reason: string;
    reporter: string | null;
    created_at: string | null;
};

export type AdminCommentsPageProps = {
    comments: Paginated<AdminCommentRow>;
    filters: AdminListFilters & { state: 'reported' | 'photos' | 'visible' | 'hidden' | null };
    pageSizes: number[];
};

export type AdminAiReportReason = 'wrong' | 'inappropriate' | 'unhelpful' | 'other';

export type AdminAiReportRow = {
    id: number;
    reason: AdminAiReportReason;
    note: string | null;
    question: string | null;
    answer: string;
    book: { id: number; title: string } | null;
    reporter: { id: number; name: string };
    created_at: string | null;
};

export type AdminAiReportsPageProps = {
    reports: Paginated<AdminAiReportRow>;
    filters: AdminListFilters & { reason: AdminAiReportReason | null };
    pageSizes: number[];
};

export type SummaryReportStatus = 'open' | 'resolved' | 'dismissed';

export type AdminSummaryReportRow = {
    id: number;
    book: { id: number; title: string };
    summary: { id: number; duration_minutes: number };
    locale: { value: string; label: string };
    chapter: { position: number; title: string } | null;
    category: { value: string; label: string };
    message: string | null;
    reporter: { name: string; email: string } | null;
    status: SummaryReportStatus;
    admin_note: string | null;
    resolver: string | null;
    created_at: string | null;
    resolved_at: string | null;
};

export type AdminSummaryReportsPageProps = {
    reports: Paginated<AdminSummaryReportRow>;
    filters: AdminListFilters & { status: SummaryReportStatus | null; category: string | null };
    pageSizes: number[];
    categories: { value: string; label: string }[];
};

export type AdminTestimonial = {
    id: number;
    name: string;
    role: LocalizedValues;
    quote: LocalizedValues;
    display_role: string | null;
    display_quote: string | null;
    avatar_url: string | null;
    rating: number | null;
    is_active: boolean;
    sort_order: number;
};

export type AdminTestimonialsPageProps = {
    testimonials: Paginated<AdminTestimonial>;
    filters: AdminListFilters;
    pageSizes: number[];
};

export type AdminTestimonialFormProps = {
    testimonial: AdminTestimonial | null;
    locales: AdminLocaleOption[];
};

export type AdminOption = { value: string; label: string };

export type AdminFaq = {
    id: number;
    category: AdminOption;
    question: LocalizedValues;
    answer: LocalizedValues;
    display_question: string | null;
    is_active: boolean;
    sort_order: number;
};

export type AdminFaqsPageProps = {
    faqs: Paginated<AdminFaq>;
    filters: AdminListFilters & { category: string | null };
    pageSizes: number[];
    categories: AdminOption[];
};

export type AdminFaqFormProps = {
    faq: AdminFaq | null;
    locales: AdminLocaleOption[];
    categories: AdminOption[];
};

export type AdminAppScreenshot = {
    id: number;
    title: LocalizedValues;
    caption: LocalizedValues;
    display_title: string;
    display_caption: string | null;
    image_url: string;
    is_active: boolean;
    sort_order: number;
};

export type AdminAppScreenshotsPageProps = {
    screenshots: Paginated<AdminAppScreenshot>;
    filters: AdminListFilters;
    pageSizes: number[];
};

export type AdminAppScreenshotFormProps = {
    screenshot: AdminAppScreenshot | null;
    locales: AdminLocaleOption[];
};

export type AdminVoiceSample = {
    voice: string;
    style: string;
    style_label: string;
    url: string;
};

export type AdminVoiceSampleLocale = {
    value: ContentLocale;
    label: string;
    current_voice: string | null;
    samples: AdminVoiceSample[];
};

export type AdminVoiceSamplesPageProps = {
    locales: AdminVoiceSampleLocale[];
    voices: { value: string; label: string; description: string }[];
};
