<?php

use App\Enums\ContentLocale;
use App\Enums\ContentPageType;
use App\Models\ContentPage;
use App\Models\ContentPageTranslation;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<string, string>  $bodies  Body per locale code.
 */
function websitePost(string $slug, array $bodies = ['id' => '<p>Isi</p>'], ContentPageType $type = ContentPageType::Blog, bool $published = true, ?string $publishedAt = null): ContentPage
{
    $post = ContentPage::query()->create([
        'type' => $type,
        'slug' => $slug,
        'is_published' => $published,
        'published_at' => $publishedAt ?? now(),
    ]);

    foreach ($bodies as $locale => $body) {
        ContentPageTranslation::query()->create([
            'content_page_id' => $post->id,
            'locale' => ContentLocale::from($locale),
            'title' => "Judul {$slug} {$locale}",
            'excerpt' => 'Ringkas',
            'body' => $body,
        ]);
    }

    return $post;
}

test('the blog lists published posts in the requested language, newest first', function () {
    websitePost('lama', ['id' => '<p>Isi</p>', 'en' => '<p>Body</p>'], publishedAt: now()->subDay()->toDateTimeString());
    websitePost('baru', ['en' => '<p>Body</p>']);
    websitePost('indonesia-saja');
    websitePost('draf', ['en' => '<p>Body</p>'], published: false);
    websitePost('halaman', ['en' => '<p>Body</p>'], type: ContentPageType::Page);

    $this->get(route('blog.index', ['locale' => 'en']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('blog/index')
            ->has('posts.data', 2)
            ->where('posts.data.0.slug', 'baru')
            ->where('posts.data.0.title', 'Judul baru en')
            ->where('posts.data.1.slug', 'lama')
            ->where('posts.data.1.locales', ['id', 'en'])
            ->where('filters', ['search' => null, 'locale' => 'en']));
});

test('the blog search matches the title in the language', function () {
    websitePost('kebiasaan-membaca');
    websitePost('flashcard');

    $this->get(route('blog.index', ['locale' => 'id', 'search' => 'kebiasaan']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('posts.data', 1)
            ->where('posts.data.0.slug', 'kebiasaan-membaca')
            ->where('filters.search', 'kebiasaan'));
});

test('the blog rejects a search longer than 100 characters', function () {
    $this->get(route('blog.index', ['search' => str_repeat('a', 101)]))->assertSessionHasErrors('search');
});

test('a post shows its body with anchored headings and the other newest posts', function () {
    websitePost('lain');
    websitePost('utama', ['id' => '<p>Pembuka</p><h2>Pilih waktu</h2><p>Isi</p><h2>Pilih waktu</h2>']);

    $this->get(route('blog.show', ['slug' => 'utama', 'locale' => 'id']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('blog/show')
            ->where('post.title', 'Judul utama id')
            ->where('post.locale', 'id')
            ->where('headings', [['id' => 'pilih-waktu', 'text' => 'Pilih waktu'], ['id' => 'pilih-waktu-2', 'text' => 'Pilih waktu']])
            ->where('post.body', '<p>Pembuka</p><h2 id="pilih-waktu">Pilih waktu</h2><p>Isi</p><h2 id="pilih-waktu-2">Pilih waktu</h2>')
            ->has('related', 1)
            ->where('related.0.slug', 'lain'));
});

test('a post falls back to another language when it has no translation in the requested one', function () {
    websitePost('english', ['en' => '<p>Body</p>']);

    $this->get(route('blog.show', ['slug' => 'english', 'locale' => 'ms']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('post.locale', 'en')
            ->where('post.locales', ['en']));
});

test('a post body is sanitized before it reaches the page', function () {
    $post = websitePost('aman');
    $post->translations()->update(['body' => '<p onclick="steal()">Isi</p><script>alert(1)</script>']);

    $this->get(route('blog.show', 'aman'))
        ->assertInertia(fn (Assert $page) => $page->where('post.body', '<p>Isi</p>'));
});

test('unpublished posts and pages are not shown as blog posts', function () {
    websitePost('draf', published: false);
    websitePost('tentang', type: ContentPageType::Page);

    $this->get(route('blog.show', 'draf'))->assertNotFound();
    $this->get(route('blog.show', 'tentang'))->assertNotFound();
});

test('static pages are shown at their own address and blog posts are not', function () {
    websitePost('tentang', ['id' => '<p>Kebijakan</p>'], type: ContentPageType::Page);
    websitePost('artikel');

    $this->get(route('pages.show', 'tentang'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('page')
            ->where('page.title', 'Judul tentang id')
            ->where('page.body', '<p>Kebijakan</p>'));

    $this->get(route('pages.show', 'artikel'))->assertNotFound();
});

test('the blog shows seven posts a page', function () {
    foreach (range(1, 8) as $day) {
        websitePost("post-{$day}", publishedAt: now()->subDays($day)->toDateTimeString());
    }

    $this->get(route('blog.index', ['locale' => 'id']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('posts.data', 7)
            ->where('posts.current_page', 1)
            ->where('posts.last_page', 2));

    $this->get(route('blog.index', ['locale' => 'id', 'page' => 2]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('posts.data', 1)
            ->where('posts.data.0.slug', 'post-8'));
});

test('a post counts each reader once per session without changing its last update', function () {
    $post = websitePost('dibaca');
    $post->forceFill(['updated_at' => now()->subWeek()])->saveQuietly();
    $updatedAt = $post->fresh()->updated_at;

    $this->get(route('blog.show', 'dibaca'))
        ->assertInertia(fn (Assert $page) => $page->where('post.views_count', 1));
    $this->get(route('blog.show', ['slug' => 'dibaca', 'locale' => 'id']))
        ->assertInertia(fn (Assert $page) => $page->where('post.views_count', 1));

    expect($post->fresh())
        ->views_count->toBe(1)
        ->updated_at->toEqual($updatedAt);

    $this->flushSession();
    $this->get(route('blog.show', 'dibaca'));

    expect($post->fresh()->views_count)->toBe(2);
});

test('the blog list starts in the site language instead of the browser language', function () {
    websitePost('indonesia');

    $this->withHeader('Accept-Language', 'en')
        ->get(route('blog.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.locale', 'id')
            ->has('posts.data', 1));
});
