export type ShelfBook = {
    title: string;
    author: string | null;
    cover_url: string;
};

export type PublicPlan = {
    id: number;
    name: string;
    description: string | null;
    price: number;
    compare_at_price: number | null;
    seats: number;
    duration_days: number | null;
};

export type PublicTestimonial = {
    id: number;
    name: string;
    role: string | null;
    quote: string;
    avatar_url: string | null;
};

export type PublicFaq = {
    id: number;
    question: string;
    answer: string;
};

export type PostCard = {
    slug: string;
    title: string;
    excerpt: string | null;
    reading_minutes: number;
    cover_url: string | null;
    published_at: string | null;
    views_count: number;
    locales: string[];
};

export type LocaleOption = {
    value: string;
    label: string;
};

export type ArticleHeading = {
    id: string;
    text: string;
};

export type BlogPost = PostCard & {
    body: string;
    locale: string;
};

export type StaticPage = {
    slug: string;
    title: string;
    excerpt: string | null;
    body: string;
    locale: string;
    locales: string[];
    updated_at: string | null;
};

export type ComparisonFeatures = {
    indonesian: boolean | null;
    local_content: boolean | null;
    audio: boolean | null;
    one_time: boolean | null;
};

export type PriceComparison = {
    checked_at: string | null;
    readora: {
        plan: string;
        price: number;
        period: string | null;
        features: ComparisonFeatures;
    };
    competitors: {
        name: string;
        price: number;
        period: string | null;
        features: ComparisonFeatures;
        note: string | null;
    }[];
};

export type PublicFooter = {
    about: string | null;
    contact_email: string | null;
    whatsapp: string | null;
    phone: string | null;
    address: string | null;
    social: { network: string; url: string }[];
    stores: { android: string | null; ios: string | null };
};

export type LandingCategory = {
    name: string;
    count: number;
};

export type StoreQrCodes = {
    android: string | null;
    ios: string | null;
};

export type SampleSummary = {
    book: { title: string; author: string | null; cover_url: string | null };
    duration_minutes: number;
    word_count: number;
    key_points: string[];
    chapter_count: number;
    chapter: { title: string; content: string };
    audio: { url: string; duration_seconds: number | null } | null;
};

export type PublicAppScreenshot = {
    id: number;
    title: string;
    caption: string | null;
    image_url: string;
};
