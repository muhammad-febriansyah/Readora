<?php

namespace App\Services;

use App\Enums\SettingGroup;
use App\Repositories\SettingRepository;

/**
 * Meta tags and structured data for the public website, built from the SEO settings.
 * The page template prints them on the server, so link previews and crawlers see them without JavaScript.
 *
 * @phpstan-type Seo array{
 *     title: string,
 *     description: ?string,
 *     image: ?string,
 *     url: string,
 *     type: string,
 *     robots: string,
 *     keywords: ?string,
 *     verification: ?string,
 *     site_name: string,
 *     locale: string,
 *     json_ld: list<array<string, mixed>>,
 * }
 */
class PublicSeo
{
    public function __construct(private SettingRepository $settings) {}

    /**
     * Meta tags for one page. Without a title the page uses the site's meta title.
     *
     * @param  list<array<string, mixed>>  $jsonLd
     * @return Seo
     */
    public function page(?string $title = null, ?string $description = null, ?string $image = null, string $type = 'website', string $locale = 'id', array $jsonLd = []): array
    {
        $seo = $this->settings->forAdmin(SettingGroup::Seo);
        $general = $this->settings->group(SettingGroup::General);
        $siteName = $this->settings->branding()['name'];

        return [
            'title' => $title !== null ? "{$title} - {$siteName}" : ($this->text($seo['meta_title']) ?? $siteName),
            'description' => $this->text($description) ?? $this->text($seo['meta_description']) ?? $this->text($general['description']),
            'image' => $image ?? $seo['og_image_url'] ?? $this->settings->branding()['logo_url'],
            'url' => url()->current(),
            'type' => $type,
            'robots' => ($seo['allow_indexing'] ?? true) ? 'index, follow' : 'noindex, nofollow',
            'keywords' => $this->text($seo['meta_keywords']),
            'verification' => $this->text($seo['google_site_verification']),
            'site_name' => $siteName,
            'locale' => match ($locale) {
                'en' => 'en_US',
                'ms' => 'ms_MY',
                default => 'id_ID',
            },
            'json_ld' => $jsonLd,
        ];
    }

    /**
     * The company behind the site, with its logo, social accounts, and contact email.
     *
     * @return array<string, mixed>
     */
    public function organization(): array
    {
        $footer = $this->settings->publicFooter();

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $this->settings->branding()['name'],
            'url' => url('/'),
            'logo' => $this->settings->branding()['logo_url'],
            'email' => $footer['contact_email'],
            'sameAs' => array_column($footer['social'], 'url') ?: null,
        ], fn (mixed $value): bool => $value !== null);
    }

    /**
     * @return array<string, mixed>
     */
    public function website(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => $this->settings->branding()['name'],
            'url' => url('/'),
            'inLanguage' => ['id', 'en', 'ms'],
        ];
    }

    /**
     * A blog post as a BlogPosting.
     *
     * @return array<string, mixed>
     */
    public function article(string $title, ?string $description, ?string $image, ?string $publishedAt, ?string $updatedAt, string $locale): array
    {
        $publisher = [
            '@type' => 'Organization',
            'name' => $this->settings->branding()['name'],
            'logo' => array_filter(['@type' => 'ImageObject', 'url' => $this->settings->branding()['logo_url']]),
        ];

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => $title,
            'description' => $description,
            'image' => $image,
            'datePublished' => $publishedAt,
            'dateModified' => $updatedAt ?? $publishedAt,
            'inLanguage' => $locale,
            'mainEntityOfPage' => url()->current(),
            'author' => $publisher,
            'publisher' => $publisher,
        ], fn (mixed $value): bool => $value !== null);
    }

    private function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
