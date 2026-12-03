<?php

namespace App\Enums;

enum SettingGroup: string
{
    case General = 'general';
    case Contact = 'contact';
    case Apps = 'apps';
    case Branding = 'branding';
    case Seo = 'seo';
    case Social = 'social';
    case Ai = 'ai';
    case Content = 'content';

    /**
     * Default values, used until an admin saves the group.
     *
     * @return array<string, mixed>
     */
    public function defaults(): array
    {
        return match ($this) {
            self::General => [
                'site_name' => config('app.name'),
                'tagline' => null,
                'description' => null,
                'contact_phone' => null,
                'address' => null,
                'footer_text' => null,
            ],
            self::Contact => [
                'email' => null,
                'whatsapp' => null,
            ],
            self::Apps => [
                'google_play_url' => null,
                'app_store_url' => null,
            ],
            self::Branding => [
                'logo' => null,
                'favicon' => null,
            ],
            self::Seo => [
                'meta_title' => null,
                'meta_description' => null,
                'meta_keywords' => null,
                'og_image' => null,
                'google_analytics_id' => null,
                'google_site_verification' => null,
                'allow_indexing' => true,
            ],
            self::Social => [
                'instagram' => null,
                'tiktok' => null,
                'youtube' => null,
                'facebook' => null,
                'x' => null,
                'linkedin' => null,
                'telegram' => null,
            ],
            self::Ai => [
                'openai_organization' => null,
                'openai_project' => null,
                'voice_enabled' => false,
                'tts_model' => 'gpt-realtime-2.1-mini',
                'voice_id' => 'marin',
                'voice_en' => 'marin',
                'voice_ms' => 'marin',
                'voice_instructions' => null,
                'assistant_enabled' => false,
                'text_model' => 'gpt-6-luna',
                'assistant_daily_limit' => 20,
                'writing_style' => 'casual',
                'writing_guidelines' => null,
            ],
            self::Content => [
                'languages' => ['id', 'en', 'ms'],
                'default_locale' => 'id',
                'summary_durations' => [3, 5, 10],
                'words_per_minute' => 150,
            ],
        };
    }

    /**
     * Fields that hold a path on the public disk.
     *
     * @return list<string>
     */
    public function fileFields(): array
    {
        return match ($this) {
            self::Branding => ['logo', 'favicon'],
            self::Seo => ['og_image'],
            default => [],
        };
    }

    /**
     * Fields submitted as checkboxes, which are absent from the request when unchecked.
     *
     * @return list<string>
     */
    public function booleanFields(): array
    {
        return match ($this) {
            self::Branding => ['remove_logo', 'remove_favicon'],
            self::Seo => ['allow_indexing', 'remove_og_image'],
            self::Ai => ['voice_enabled', 'assistant_enabled'],
            default => [],
        };
    }
}
