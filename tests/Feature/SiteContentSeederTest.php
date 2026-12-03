<?php

use App\Enums\ContentLocale;
use App\Enums\ContentPageType;
use App\Enums\SettingGroup;
use App\Models\AppScreenshot;
use App\Models\ContentPage;
use App\Models\ContentPageTranslation;
use App\Models\Faq;
use App\Models\Testimonial;
use App\Models\User;
use App\Repositories\SettingRepository;
use Database\Seeders\SiteContentSeeder;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Run the seeder the way it runs on the live site, where db:seed needs --force.
 */
function seedSiteContent(TestCase $test): void
{
    $test->artisan('db:seed', ['--class' => SiteContentSeeder::class, '--force' => true])->assertSuccessful();
}

beforeEach(function () {
    Storage::fake('public');
    $this->app->detectEnvironment(fn (): string => 'production');
});

test('the site content seeder fills a live site with pages, FAQs, posts, and screenshots but no demo data', function () {
    seedSiteContent($this);

    $pages = ContentPage::query()->where('type', ContentPageType::Page)->withCount('translations')->get();
    $posts = ContentPage::query()->where('type', ContentPageType::Blog)->get();
    $screenshots = AppScreenshot::query()->orderBy('sort_order')->get();

    expect($pages->pluck('slug')->sort()->values()->all())->toBe(['privacy', 'refund', 'tentang', 'terms'])
        ->and($pages->every(fn (ContentPage $page): bool => $page->translations_count === 3))->toBeTrue()
        ->and($posts)->toHaveCount(15)
        ->and($posts->sum('views_count'))->toBe(0)
        ->and($screenshots)->toHaveCount(6)
        ->and($screenshots->first()->titleIn('id'))->toBe('Rekomendasi untukmu')
        ->and($screenshots->first()->titleIn('en'))->toBe('Picked for you')
        ->and(User::query()->count())->toBe(0)
        ->and(Testimonial::query()->count())->toBe(0)
        ->and(Faq::query()->count())->toBe(10);
    $screenshots->each(fn (AppScreenshot $screenshot) => Storage::disk('public')->assertExists($screenshot->image_path));
});

test('the site content seeder fills the true site settings but leaves made-up contact details out', function () {
    $settings = app(SettingRepository::class);
    $settings->save(SettingGroup::General, ['tagline' => 'Tagline dari admin']);

    seedSiteContent($this);

    $footer = $settings->publicFooter();
    expect($settings->group(SettingGroup::General)['tagline'])->toBe('Tagline dari admin')
        ->and($settings->group(SettingGroup::Seo)['meta_title'])->toBe('Readora: Ringkasan Buku dalam Teks dan Audio')
        ->and($footer['about'])->toStartWith('Ringkasan buku dalam teks dan audio')
        ->and($footer['contact_email'])->toBe('halo@readora.id')
        ->and($footer['whatsapp'])->toBeNull()
        ->and($footer['phone'])->toBeNull()
        ->and($footer['address'])->toBeNull()
        ->and($footer['social'])->toBe([]);
});

test('running the site content seeder again keeps what an admin changed', function () {
    seedSiteContent($this);

    $post = ContentPage::query()->where('type', ContentPageType::Blog)->firstOrFail();
    ContentPageTranslation::query()->where('content_page_id', $post->id)->where('locale', ContentLocale::Indonesian)->update(['title' => 'Judul dari admin']);
    $post->forceFill(['views_count' => 42])->save();
    AppScreenshot::query()->where('sort_order', '>', 1)->delete();

    seedSiteContent($this);

    expect($post->fresh()->translations()->where('locale', ContentLocale::Indonesian)->value('title'))->toBe('Judul dari admin')
        ->and($post->fresh()->views_count)->toBe(42)
        ->and(ContentPage::query()->where('type', ContentPageType::Blog)->count())->toBe(15)
        ->and(AppScreenshot::query()->count())->toBe(1);
});
