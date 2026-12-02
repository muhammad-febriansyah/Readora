<?php

namespace Database\Seeders;

use App\Enums\ContentLocale;
use App\Enums\ContentPageType;
use App\Models\ContentPage;
use Illuminate\Database\Seeder;

/**
 * The static pages of the website in every content language. Safe in production: a translation
 * is only written while it is missing or still holds seeded text, so pages an admin wrote stay.
 */
class StaticPageSeeder extends Seeder
{
    use StaticPageContent;

    public function run(): void
    {
        foreach ($this->staticPages() as $slug => $translations) {
            $page = ContentPage::query()->firstOrCreate(['type' => ContentPageType::Page, 'slug' => $slug], ['is_published' => true, 'published_at' => now()]);

            foreach ($translations as $locale => $translation) {
                $existing = $page->translations()->where('locale', $locale)->first();
                $isSeeded = $existing === null
                    || str_contains($existing->body, 'Teks contoh untuk pengembangan')
                    || str_starts_with($existing->body, self::PAGE_OPENINGS[$slug][$locale]);

                if ($isSeeded) {
                    $page->translations()->updateOrCreate(['locale' => ContentLocale::from($locale)], $translation);
                }
            }

            if (! $page->is_published) {
                $page->update(['is_published' => true, 'published_at' => $page->published_at ?? now()]);
            }
        }
    }
}
