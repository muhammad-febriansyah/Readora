import type { AdminListFilters } from './admin-master';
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
    tags: string;
};

export type AdminRelatedPreview = {
    locale: ContentLocale | null;
    books: { id: number; title: string; author: string | null; cover_url: string | null }[];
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
    has_published_summary: boolean;
    author_profiles: { id: number; name: string; bios: Partial<Record<ContentLocale, string>> }[];
};

export type AdminSummaryCell = {
    status: 'draft' | 'published';
    word_count: number;
    audio_status: 'pending' | 'processing' | 'ready' | 'failed' | 'stale' | null;
};

export type AdminSummaryDraftCell = {
    status: AdminSummaryDraft['status'];
    is_running: boolean;
    error_message: string | null;
};

export type AdminSummaryRow = {
    id: number;
    duration_minutes: number;
    translations: Partial<Record<ContentLocale, AdminSummaryCell>>;
    drafts: Partial<Record<ContentLocale, AdminSummaryDraftCell>>;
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
    };
    /** The saved chapters, kept out of `translation` so the audio poll does not reload them. */
    savedChapters: { title: string; content: string }[];
    savedClosing: { key_points: string[]; reflection: string | null };
    draft: AdminSummaryDraft | null;
    aiReady: boolean;
    writingStyles: { value: string; label: string }[];
    defaultWritingStyle: string;
    autoChapterCount: number;
    chapterLimits: { min: number; max: number };
    wordsPerMinute: number;
    voiceRequired: boolean;
    voiceReady: boolean;
};

export type AdminSummaryDraft = {
    status: 'queued' | 'generating' | 'ready' | 'applied' | 'failed';
    is_running: boolean;
    notes: string | null;
    chapter_count: number | null;
    style: string | null;
    chapters: { title: string; content: string }[];
    key_points: string[];
    reflection: string | null;
    knowledge: AiKnowledge | null;
    claims: string[];
    flagged_phrases: string[];
    profile: AiBookProfile | null;
    error_message: string | null;
    updated_at: string | null;
};

export type AiKnowledge = 'high' | 'medium' | 'low';

/** What the AI said it knows about a book before writing its summaries. */
export type AiBookProfile = {
    knowledge: AiKnowledge;
    book_type: string;
    thesis: string;
    structure: { part: string; idea: string }[];
    key_concepts: { term: string; meaning: string }[];
    author_examples: string[];
    famous_quotes: string[];
    uncertain: string[];
};

export type AdminBookSetupProps = {
    book: { id: number; title: string; cover_url: string | null; author: string | null };
    locales: { value: ContentLocale; label: string; title: string | null; voice: string | null; style: string | null; default_voice: string }[];
    durationOptions: number[];
    existingDurations: number[];
    wordsPerMinute: number;
    aiReady: boolean;
    voiceReady: boolean;
    writingStyles: { value: string; label: string }[];
    defaultWritingStyle: string;
    chapterLimits: { min: number; max: number; min_words: number };
    depths: { value: string; label: string; words: number }[];
    narrationVoices: { value: string; label: string; description: string }[];
    narrationStyles: { value: string; label: string }[];
};

export type AdminSummaryLibraryRow = {
    id: number;
    book: { id: number; title: string; author: string | null; cover_url: string | null; status: 'draft' | 'published' };
    summary_id: number;
    duration_minutes: number;
    locale: { value: ContentLocale; label: string };
    status: 'draft' | 'published';
    word_count: number;
    audio_status: AdminSummaryCell['audio_status'];
    audio_in_progress: boolean;
    draft: { status: AdminSummaryDraft['status']; is_running: boolean } | null;
    updated_at: string | null;
};

export type AdminBookWithoutSummaryRow = {
    id: number;
    title: string;
    author: string | null;
    cover_url: string | null;
    status: 'draft' | 'published';
    has_translation: boolean;
    ai_running: boolean;
};

export type AdminSummaryLibraryProps = {
    filters: AdminListFilters & {
        view: 'summaries' | 'missing';
        status: 'draft' | 'published' | null;
        locale: ContentLocale | null;
        duration: number | string | null;
        voice: string | null;
    };
    pageSizes: number[];
    counts: { total: number; published: number; draft: number; voice_ready: number; missing_books: number };
    durations: number[];
    voiceReady: boolean;
    categories: { value: string; label: string }[];
    summaries: Paginated<AdminSummaryLibraryRow> | null;
    books: Paginated<AdminBookWithoutSummaryRow> | null;
};
