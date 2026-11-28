import type { BookTier, Paginated } from './book';
import type { ContentLocale } from './settings';

export type AdminLocaleOption = {
    value: ContentLocale;
    label: string;
};

export type AdminCategoryOption = {
    id: number;
    name: string;
    sub_categories: { id: number; name: string }[];
};

export type AdminBookRow = {
    id: number;
    title: string;
    author: string | null;
    cover_url: string | null;
    category: string;
    status: 'draft' | 'published';
    access_level: 'free' | 'premium';
    locales: ContentLocale[];
    summaries_count: number;
    updated_at: string | null;
};

export type AdminBookFilters = {
    search: string | null;
    category: number | null;
    status: 'draft' | 'published' | null;
    sort: 'title' | 'author' | 'status' | 'updated_at' | null;
    direction: 'asc' | 'desc';
    per_page: number;
};

export type AdminBooksPageProps = {
    books: Paginated<AdminBookRow>;
    categories: { id: number; name: string }[];
    filters: AdminBookFilters;
    pageSizes: number[];
};

export type AdminNotification = {
    key: string;
    type: 'setup' | 'voice_failed' | 'voice_stale';
    title: string;
    description: string;
    url: string;
    occurred_at: string | null;
};

export type DashboardRecentBook = {
    id: number;
    title: string;
    author: string | null;
    cover_url: string | null;
    status: 'draft' | 'published';
    updated_at: string | null;
};

export type DashboardOverview = {
    books: { total: number; published: number; draft: number };
    summaries: { published: number; draft: number };
    voice: { ready: number; failed: number; stale: number; is_configured: boolean };
    users: number;
    sales: { revenue: number; paid_orders: number; active_members: number; pending_refunds: number };
    active_readers_7d: number;
    popular_books: { id: number; title: string; readers: number }[];
    recent_books: DashboardRecentBook[];
};

export type AdminBookTranslation = {
    title: string;
    overview: string | null;
    learning_points: string;
    target_readers: string;
    author_bio: string | null;
    tags: string;
};

export type AdminRelatedBook = {
    id: number;
    title: string;
    author: string | null;
};

export type AdminBook = {
    id: number;
    slug: string;
    title: string;
    author: string | null;
    category_id: number;
    sub_category_id: number | null;
    tier: BookTier | string | null;
    status: 'draft' | 'published';
    access_level: 'free' | 'premium';
    is_featured: boolean;
    is_popular: boolean;
    rating: string | null;
    rating_count: number;
    cover_url: string | null;
    translations: Partial<Record<ContentLocale, AdminBookTranslation>>;
    saved_locales: ContentLocale[];
    related_books: AdminRelatedBook[];
};

export type AdminSummaryCell = {
    status: 'draft' | 'published';
    word_count: number;
    audio_status: 'pending' | 'processing' | 'ready' | 'failed' | 'stale' | null;
};

export type AdminSummaryRow = {
    id: number;
    duration_minutes: number;
    translations: Partial<Record<ContentLocale, AdminSummaryCell>>;
};

export type AdminSummaryEditorProps = {
    book: { id: number; title: string };
    summary: { id: number; duration_minutes: number };
    locale: AdminLocaleOption;
    translation: {
        exists: boolean;
        status: 'draft' | 'published';
        audio_status: AdminSummaryCell['audio_status'];
        audio_error: string | null;
        audio_duration: number | null;
        audio_in_progress: boolean;
        audio_url: string | null;
        chapters: { title: string; content: string }[];
    };
    wordsPerMinute: number;
    voiceRequired: boolean;
    voiceReady: boolean;
};
