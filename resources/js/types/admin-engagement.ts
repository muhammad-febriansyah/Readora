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
};

export type AdminCommentRow = {
    id: number;
    body: string;
    book: { id: number; title: string };
    author: { id: number; name: string; email: string };
    is_hidden: boolean;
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
    filters: AdminListFilters & { state: 'reported' | 'visible' | 'hidden' | null };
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
