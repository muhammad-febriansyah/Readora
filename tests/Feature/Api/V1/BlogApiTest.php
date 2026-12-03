<?php

use App\Enums\ContentLocale;
use App\Enums\ContentPageType;
use App\Models\ContentPage;
use App\Models\ContentPageTranslation;

beforeEach(fn () => $this->withHeader('Accept-Language', 'id'));

function blogPost(string $slug, string $body, ?string $publishedAt = null): ContentPage
{
    $post = ContentPage::query()->create([
        'type' => ContentPageType::Blog,
        'slug' => $slug,
        'is_published' => true,
        'published_at' => $publishedAt ?? now(),
    ]);
    ContentPageTranslation::query()->create([
        'content_page_id' => $post->id,
        'locale' => ContentLocale::Indonesian,
        'title' => 'Judul '.$slug,
        'excerpt' => 'Ringkas',
        'body' => $body,
    ]);

    return $post;
}

test('blog posts tell how long they take to read', function () {
    // 399 words, plus two joined by a non-breaking space: 401 words only when it splits them.
    blogPost('panjang', '<p>'.str_repeat('kata ', 399).'</p><h2>Sub&nbsp;judul</h2>', now()->toDateTimeString());
    blogPost('pendek', '<p>Dua kata</p>', now()->subDay()->toDateTimeString());

    $this->getJson('/api/v1/blog')
        ->assertOk()
        ->assertJsonPath('data.0.slug', 'panjang')
        ->assertJsonPath('data.0.reading_minutes', 3)
        ->assertJsonPath('data.1.reading_minutes', 1);

    $this->getJson('/api/v1/blog/panjang')
        ->assertOk()
        ->assertJsonPath('data.reading_minutes', 3)
        ->assertJsonPath('data.title', 'Judul panjang');
});
