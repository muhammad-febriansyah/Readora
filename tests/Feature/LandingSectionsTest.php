<?php

use App\Enums\BookAccessLevel;
use App\Enums\BookStatus;
use App\Enums\ContentLocale;
use App\Enums\SettingGroup;
use App\Models\Book;
use App\Models\Category;
use App\Models\ContentPage;
use App\Models\Summary;
use App\Models\SummaryAudio;
use App\Models\SummaryChapter;
use App\Models\SummaryTranslation;
use App\Repositories\SettingRepository;
use Inertia\Testing\AssertableInertia as Assert;

function publishedSummary(BookAccessLevel $access, string $title, int $minutes = 5): SummaryTranslation
{
    $book = Book::factory()->create(['title' => $title, 'status' => BookStatus::Published, 'access_level' => $access]);
    $translation = SummaryTranslation::factory()->published()
        ->for(Summary::factory()->for($book)->create(['duration_minutes' => $minutes]))
        ->create(['locale' => ContentLocale::Indonesian, 'word_count' => 750, 'key_points' => ['Mulai dari <strong>kecil</strong>', '<script>x</script>Ulangi setiap hari']]);
    SummaryChapter::factory()->for($translation, 'translation')->create(['position' => 1, 'title' => 'Bab pembuka', 'content' => '<p>Isi bab satu.</p><script>alert(1)</script>']);
    SummaryChapter::factory()->for($translation, 'translation')->create(['position' => 2, 'title' => 'Bab dua']);

    return $translation;
}

test('the landing page lets visitors try the first chapter of a free summary only', function () {
    publishedSummary(BookAccessLevel::Premium, 'Buku Premium');
    $free = publishedSummary(BookAccessLevel::Free, 'Buku Gratis');
    SummaryAudio::factory()->ready()->for($free, 'translation')->create(['file_path' => 'summary-audio/gratis.mp3', 'duration_seconds' => 300]);

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->where('sample.book.title', 'Buku Gratis')
        ->where('sample.chapter.title', 'Bab pembuka')
        ->where('sample.chapter.content', '<p>Isi bab satu.</p>')
        ->where('sample.key_points', ['Mulai dari <strong>kecil</strong>', 'Ulangi setiap hari'])
        ->where('sample.chapter_count', 2)
        ->where('sample.audio.duration_seconds', 300)
        ->where('sample.audio.url', fn (string $url): bool => str_contains($url, 'signature=')));
});

test('the landing page has no sample when no free summary is published', function () {
    publishedSummary(BookAccessLevel::Premium, 'Buku Premium');

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('sample', null));
});

test('categories count only the books readers can open, the fullest first', function () {
    $finance = Category::factory()->create(['name' => 'Finance & Investing']);
    $fiction = Category::factory()->create(['name' => 'Fiction']);
    publishedSummary(BookAccessLevel::Free, 'Buku Keuangan 1')->summary->book->update(['category_id' => $finance->id]);
    publishedSummary(BookAccessLevel::Premium, 'Buku Keuangan 2')->summary->book->update(['category_id' => $finance->id]);
    Book::factory()->for($finance)->create(['status' => BookStatus::Published]);
    Book::factory()->for($fiction)->create(['status' => BookStatus::Draft]);

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->where('categories.0', ['name' => 'Finance & Investing', 'count' => 2])
        ->where('categories.1', ['name' => 'Fiction', 'count' => 0]));
});

test('the preview catalog of local development counts every book in a category', function () {
    config(['readora.preview_catalog' => true]);
    $fiction = Category::factory()->create(['name' => 'Fiction']);
    Book::factory()->count(3)->for($fiction)->create(['status' => BookStatus::Draft]);

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->where('categories.0', ['name' => 'Fiction', 'count' => 3]));
});

test('store QR codes only exist for stores with a link', function () {
    app(SettingRepository::class)->save(SettingGroup::Apps, ['google_play_url' => 'https://play.google.com/store/apps/details?id=id.readora.app']);

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->where('storeQrCodes.ios', null)
        ->where('storeQrCodes.android', fn (string $src): bool => str_starts_with($src, 'data:image/svg+xml;base64,')));
});

test('public pages print the SEO settings and structured data on the server', function () {
    $settings = app(SettingRepository::class);
    $settings->save(SettingGroup::Seo, ['meta_title' => 'Readora: Ringkasan Buku', 'meta_description' => 'Baca inti buku dalam 5 menit.', 'meta_keywords' => 'ringkasan buku']);
    $settings->save(SettingGroup::Contact, ['email' => 'halo@readora.id']);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('<title>Readora: Ringkasan Buku</title>', false)
        ->assertSee('<meta name="description" content="Baca inti buku dalam 5 menit.">', false)
        ->assertSee('<meta property="og:title" content="Readora: Ringkasan Buku">', false)
        ->assertSee('<meta name="robots" content="index, follow">', false)
        ->assertSee('"@type":"Organization"', false)
        ->assertSee('"email":"halo@readora.id"', false);
});

test('a blog post is described as a BlogPosting and cannot break out of its script tag', function () {
    $post = ContentPage::query()->create(['type' => 'blog', 'slug' => 'aman', 'is_published' => true, 'published_at' => now()]);
    $post->translations()->create(['locale' => 'id', 'title' => 'Judul </script><script>alert(1)</script>', 'excerpt' => 'Ringkas', 'body' => '<p>Isi</p>']);

    $this->get(route('blog.show', 'aman'))
        ->assertOk()
        ->assertSee('"@type":"BlogPosting"', false)
        ->assertSee('<meta property="og:type" content="article">', false)
        ->assertDontSee('</script><script>alert(1)</script>', false);
});

test('pages ask search engines not to index them when indexing is turned off', function () {
    app(SettingRepository::class)->save(SettingGroup::Seo, ['allow_indexing' => false]);

    $this->get(route('blog.index'))->assertSee('<meta name="robots" content="noindex, nofollow">', false);
});
