<?php

use App\Enums\BookStatus;
use App\Enums\ContentLocale;
use App\Enums\ContentPageType;
use App\Enums\FaqCategory;
use App\Enums\SettingGroup;
use App\Models\Book;
use App\Models\ContentPage;
use App\Models\ContentPageTranslation;
use App\Models\Faq;
use App\Models\MembershipPlan;
use App\Models\Testimonial;
use App\Repositories\SettingRepository;
use Inertia\Testing\AssertableInertia as Assert;

function landingPost(string $slug, bool $published = true, ?string $publishedAt = null): ContentPage
{
    $post = ContentPage::query()->create([
        'type' => ContentPageType::Blog,
        'slug' => $slug,
        'is_published' => $published,
        'published_at' => $publishedAt ?? now(),
    ]);
    ContentPageTranslation::query()->create([
        'content_page_id' => $post->id,
        'locale' => ContentLocale::Indonesian,
        'title' => 'Judul '.$slug,
        'body' => '<p>Isi</p>',
    ]);

    return $post;
}

test('guests see the landing page instead of the login', function () {
    $this->get(route('home'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('landing'));
});

test('the landing page shows active plans in their order', function () {
    MembershipPlan::factory()->create(['name' => 'Tahunan', 'sort_order' => 2, 'price' => 399000, 'compare_at_price' => 588000]);
    MembershipPlan::factory()->create(['name' => 'Bulanan', 'sort_order' => 1, 'price' => 49000]);
    MembershipPlan::factory()->create(['name' => 'Lama', 'sort_order' => 0, 'is_active' => false]);

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->has('plans', 2)
        ->where('plans.0.name', 'Bulanan')
        ->where('plans.1.name', 'Tahunan')
        ->where('plans.1.compare_at_price', 588000));
});

test('testimonials and FAQs are shown in Indonesian, falling back to another language', function () {
    Testimonial::query()->create(['name' => 'Ayu', 'quote' => ['id' => 'Bagus sekali', 'en' => 'Great'], 'is_active' => true]);
    Testimonial::query()->create(['name' => 'Ben', 'quote' => ['en' => 'Only English'], 'is_active' => true, 'sort_order' => 1]);
    Testimonial::query()->create(['name' => 'Hidden', 'quote' => ['id' => 'Tidak tampil'], 'is_active' => false]);
    Faq::query()->create(['category' => FaqCategory::General, 'question' => ['id' => 'Apa itu Libbi?'], 'answer' => ['id' => 'Asisten AI.'], 'is_active' => true]);
    Faq::query()->create(['category' => FaqCategory::General, 'question' => ['id' => 'Tanpa jawaban?'], 'answer' => ['id' => null], 'is_active' => true]);

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->has('testimonials', 2)
        ->where('testimonials.0.quote', 'Bagus sekali')
        ->where('testimonials.1.quote', 'Only English')
        ->has('faqs', 1)
        ->where('faqs.0.question', 'Apa itu Libbi?'));
});

test('the landing page shows the three newest published posts', function () {
    landingPost('lama', publishedAt: now()->subDays(3)->toDateTimeString());
    landingPost('baru', publishedAt: now()->toDateTimeString());
    landingPost('kemarin', publishedAt: now()->subDay()->toDateTimeString());
    landingPost('lusa', publishedAt: now()->subDays(2)->toDateTimeString());
    landingPost('draf', published: false);

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->has('posts', 3)
        ->where('posts.0.slug', 'baru')
        ->where('posts.1.slug', 'kemarin')
        ->where('posts.2.slug', 'lusa'));
});

test('the shelf shows covers of published books before the rest and skips books without a cover', function () {
    Book::factory()->create(['title' => 'Draft', 'status' => BookStatus::Draft, 'is_featured' => true, 'cover_image_path' => 'covers/draft.png']);
    Book::factory()->create(['title' => 'Published', 'status' => BookStatus::Published, 'cover_image_path' => 'covers/published.png']);
    Book::factory()->create(['title' => 'No cover', 'status' => BookStatus::Published, 'cover_image_path' => null]);

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->has('shelf', 2)
        ->where('shelf.0.title', 'Published')
        ->where('shelf.1.title', 'Draft')
        ->missing('shelf.0.cover_image_path'));
});

test('the price comparison puts the yearly single-account plan next to the configured services', function () {
    config(['readora.price_comparison.competitors' => [
        ['name' => 'Layanan Lain', 'price' => 1200000, 'period' => 'tahun', 'features' => ['indonesian' => false, 'local_content' => false, 'audio' => true, 'one_time' => false], 'note' => null],
    ]]);
    MembershipPlan::factory()->create(['name' => 'Bulanan', 'price' => 49000, 'duration_days' => 30]);
    MembershipPlan::factory()->create(['name' => 'Tahunan', 'price' => 399000, 'duration_days' => 365]);
    MembershipPlan::factory()->create(['name' => 'Keluarga', 'price' => 899000, 'duration_days' => null, 'seats' => 4]);

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->where('comparison.readora.plan', 'Tahunan')
        ->where('comparison.readora.price', 399000)
        ->where('comparison.readora.period', 'tahun')
        ->where('comparison.readora.features.one_time', true)
        ->where('comparison.competitors.0.name', 'Layanan Lain'));
});

test('a single-account plan paid once is compared before a yearly one', function () {
    MembershipPlan::factory()->create(['name' => 'Tahunan', 'price' => 399000, 'duration_days' => 365]);
    MembershipPlan::factory()->create(['name' => 'Selamanya', 'price' => 99500, 'duration_days' => null]);

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->where('comparison.readora.plan', 'Selamanya')
        ->where('comparison.readora.period', null));
});

test('the price comparison is hidden without other services or plans', function () {
    MembershipPlan::factory()->create();
    config(['readora.price_comparison.competitors' => []]);

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('comparison', null));

    config(['readora.price_comparison.competitors' => [['name' => 'Lain', 'price' => 1, 'period' => 'tahun', 'features' => [], 'note' => null]]]);
    MembershipPlan::query()->delete();

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('comparison', null));
});

test('the footer shows the contact and only the social links the admin filled in', function () {
    $settings = app(SettingRepository::class);
    $settings->save(SettingGroup::General, ['footer_text' => 'Ringkasan buku untuk semua.']);
    $settings->save(SettingGroup::Contact, ['email' => 'halo@readora.id', 'whatsapp' => '+6281234567890']);
    $settings->save(SettingGroup::Social, ['instagram' => 'https://instagram.com/readora', 'tiktok' => '']);

    $this->get(route('blog.index'))->assertInertia(fn (Assert $page) => $page
        ->where('footer.about', 'Ringkasan buku untuk semua.')
        ->where('footer.contact_email', 'halo@readora.id')
        ->where('footer.whatsapp', '6281234567890')
        ->where('footer.social', [['network' => 'instagram', 'url' => 'https://instagram.com/readora']]));
});
