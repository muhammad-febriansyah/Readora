<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Website content that may go to production: the site settings, the static pages, the FAQs, the
 * blog posts, and the app screenshots. It only fills in what is missing, so running it on a live
 * site never overwrites what an admin wrote. Phone, WhatsApp, address, social links, testimonials,
 * and readers are not part of it.
 *
 * php artisan db:seed --class=SiteContentSeeder --force
 */
class SiteContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(SiteSettingSeeder::class);
        $this->call(StaticPageSeeder::class);
        $this->call(FaqSeeder::class);
        $this->callWith(BlogPostSeeder::class, ['onlyMissing' => true]);
        $this->call(AppScreenshotSeeder::class);
    }
}
