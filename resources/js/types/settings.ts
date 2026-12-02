export type SiteBranding = {
    logo_url: string | null;
    favicon_url: string | null;
};

export type GeneralSettings = {
    site_name: string;
    tagline: string | null;
    description: string | null;
    contact_phone: string | null;
    address: string | null;
    footer_text: string | null;
};

export type SeoSettings = {
    meta_title: string | null;
    meta_description: string | null;
    meta_keywords: string | null;
    og_image_url: string | null;
    google_analytics_id: string | null;
    google_site_verification: string | null;
    allow_indexing: boolean;
};

export type SocialSettings = {
    instagram: string | null;
    tiktok: string | null;
    youtube: string | null;
    facebook: string | null;
    x: string | null;
    linkedin: string | null;
    telegram: string | null;
};

export type AppsSettings = {
    google_play_url: string | null;
    app_store_url: string | null;
};

export type ContactSettings = {
    email: string | null;
    whatsapp: string | null;
};

export type AiSettings = {
    has_openai_api_key: boolean;
    openai_api_key_hint: string | null;
    openai_organization: string | null;
    openai_project: string | null;
    voice_enabled: boolean;
    tts_model: string;
    voice_id: string;
    voice_en: string;
    voice_ms: string;
    voice_instructions: string | null;
    assistant_enabled: boolean;
    text_model: string;
    assistant_daily_limit: number;
    writing_style:
        | 'casual'
        | 'semi_formal'
        | 'formal'
        | 'storytelling'
        | 'inspirational';
    writing_guidelines: string | null;
};

export type ContentLocale = 'id' | 'en' | 'ms';

export type ContentSettings = {
    languages: ContentLocale[];
    default_locale: ContentLocale;
    summary_durations: string;
    words_per_minute: number;
};

export type SiteSettingsPageProps =
    | { group: 'general'; settings: GeneralSettings }
    | { group: 'contact'; settings: ContactSettings }
    | { group: 'apps'; settings: AppsSettings }
    | { group: 'branding'; settings: SiteBranding }
    | { group: 'seo'; settings: SeoSettings }
    | { group: 'social'; settings: SocialSettings }
    | { group: 'ai'; settings: AiSettings }
    | { group: 'content'; settings: ContentSettings };

export type SettingGroupKey = SiteSettingsPageProps['group'];
