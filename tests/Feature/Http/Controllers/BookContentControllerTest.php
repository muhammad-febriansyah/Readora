<?php

use App\Enums\ContentLocale;
use App\Models\Author;
use App\Models\AuthorTranslation;
use App\Models\Book;
use App\Models\BookTranslation;
use Illuminate\Support\Facades\Http;

it('serves local content for a book managed by an admin', function () {
    Http::preventStrayRequests();
    $book = Book::factory()->create(['managed_at' => now()]);
    BookTranslation::factory()->for($book)->create(['locale' => ContentLocale::English, 'overview' => 'English overview']);
    BookTranslation::factory()->for($book)->create([
        'locale' => ContentLocale::Indonesian,
        'overview' => 'Ringkasan Indonesia',
        'learning_points' => ['Poin satu'],
    ]);
    $author = Author::factory()->create();
    $book->authors()->attach($author, ['position' => 0]);
    AuthorTranslation::factory()->for($author)->create(['locale' => ContentLocale::English, 'bio' => 'English bio']);
    AuthorTranslation::factory()->for($author)->create(['locale' => ContentLocale::Indonesian, 'bio' => 'Bio penulis']);

    $this->getJson(route('books.content', $book->slug))->assertOk()->assertExactJson([
        'overview' => 'Ringkasan Indonesia',
        'youll_learn' => ['Poin satu'],
        'author_bio' => 'Bio penulis',
    ]);
});

it('does not cache a failed upstream content request', function () {
    config([
        'services.ringkaspaham.url' => 'https://ringkaspaham.test/rest/v1',
        'services.ringkaspaham.anon_key' => 'test-anon-key',
    ]);
    Http::preventStrayRequests();
    Http::fakeSequence('ringkaspaham.test/rest/v1/rpc/*')
        ->push(status: 404)
        ->push(['book_overview' => 'Isi', 'youll_learn' => ['Poin'], 'author_bio' => 'Bio']);
    $book = Book::factory()->create();

    $this->getJson(route('books.content', $book->slug))->assertStatus(502);

    $this->getJson(route('books.content', $book->slug))->assertOk()->assertJsonPath('overview', 'Isi');
});
