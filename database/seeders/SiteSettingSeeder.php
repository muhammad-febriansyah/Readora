<?php

namespace Database\Seeders;

use App\Enums\SettingGroup;
use App\Repositories\SettingRepository;
use Illuminate\Database\Seeder;

/**
 * The site settings that are true for the live site: tagline, description, footer text, contact
 * email, and SEO tags. Safe in production: only empty values are filled, so what an admin set stays.
 * Phone, WhatsApp, address, social links, store links, and the logo are left for the admin.
 */
class SiteSettingSeeder extends Seeder
{
    public function run(): void
    {
        self::fillMissing([
            SettingGroup::General->value => [
                'tagline' => 'Read more. Know more. Grow more.',
                'description' => 'Ringkasan buku terbaik dalam 3, 5, dan 10 menit, dalam teks dan audio, dengan Libbi untuk bertanya tentang isinya.',
                'footer_text' => 'Ringkasan buku dalam teks dan audio untuk pembaca yang sibuk. Tersedia dalam bahasa Indonesia, English, dan Melayu.',
            ],
            SettingGroup::Contact->value => [
                'email' => 'halo@readora.id',
            ],
            SettingGroup::Seo->value => [
                'meta_title' => 'Readora: Ringkasan Buku dalam Teks dan Audio',
                'meta_description' => 'Baca dan dengarkan inti buku terbaik dalam 3, 5, atau 10 menit. Tersedia dalam bahasa Indonesia, English, dan Melayu.',
                'meta_keywords' => 'ringkasan buku, audiobook, buku bisnis, pengembangan diri, keuangan pribadi, readora',
            ],
        ]);
    }

    /**
     * Save each value whose setting is still empty.
     *
     * @param  array<string, array<string, string>>  $values  Values per setting group.
     */
    public static function fillMissing(array $values): void
    {
        $settings = app(SettingRepository::class);

        foreach ($values as $group => $groupValues) {
            $settingGroup = SettingGroup::from($group);
            $current = $settings->group($settingGroup);
            $missing = array_filter($groupValues, fn (string $value, string $key): bool => blank($current[$key] ?? null), ARRAY_FILTER_USE_BOTH);

            if ($missing !== []) {
                $settings->save($settingGroup, $missing);
            }
        }
    }
}
