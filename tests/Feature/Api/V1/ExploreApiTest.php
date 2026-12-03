<?php

use App\Enums\AudioStatus;
use App\Enums\BookAccessLevel;
use App\Enums\BookStatus;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\SavedBook;
use App\Models\Summary;
use App\Models\SummaryAudio;
use App\Models\SummaryTranslation;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\Fluent\AssertableJson;

beforeEach(fn () => $this->withHeader('Accept-Language', 'id'));

/**
 * @param  array<string, mixed>  $attributes
 */
function exploreBook(array $attributes = [], ?AudioStatus $audio = null): Book
{
    $book = Book::factory()->create(['status' => BookStatus::Published, ...$attributes]);
    $translation = SummaryTranslation::factory()->published()->create(['summary_id' => Summary::factory()->for($book)->create()->id, 'locale' => 'id']);

    if ($audio !== null) {
        SummaryAudio::factory()->create(['summary_translation_id' => $translation->id, 'status' => $audio, 'file_path' => 'audio/test.mp3']);
    }

    return $book;
}

test('explore lists topics, rows, and authors of readable books', function () {
    $large = Category::factory()->create(['name' => 'Bisnis']);
    $small = Category::factory()->create(['name' => 'Fiksi']);
    $popular = exploreBook(['category_id' => $large->id, 'rating_count' => 900]);
    $free = exploreBook(['category_id' => $large->id, 'rating_count' => 5, 'access_level' => BookAccessLevel::Free]);
    $audio = exploreBook(['category_id' => $small->id, 'rating_count' => 10], AudioStatus::Ready);
    Book::factory()->create(['category_id' => $small->id]);
    $author = Author::factory()->create(['name' => 'Rani Penulis']);
    $author->books()->attach([$popular->id => ['position' => 0], $free->id => ['position' => 0]]);

    $this->getJson(route('api.v1.explore'))
        ->assertOk()
        ->assertJson(fn (AssertableJson $json) => $json
            ->where('data.topics.0', ['id' => $large->id, 'name' => 'Bisnis', 'books_count' => 2])
            ->where('data.topics.1.books_count', 1)
            ->where('data.popular.0.slug', $popular->slug)
            ->where('data.free.0.slug', $free->slug)
            ->has('data.free', 1)
            ->where('data.audio.0.slug', $audio->slug)
            ->has('data.audio', 1)
            ->where('data.authors.0.name', 'Rani Penulis')
            ->where('data.authors.0.books_count', 2)
            ->etc());
});

test('drafts and other languages stay out of explore', function () {
    Book::factory()->create();
    exploreBook();

    $this->withHeader('Accept-Language', 'en')
        ->getJson(route('api.v1.explore'))
        ->assertJsonPath('data.topics', [])
        ->assertJsonPath('data.popular', []);
});

test('books can be filtered to those with audio', function () {
    $audio = exploreBook(audio: AudioStatus::Ready);
    exploreBook(audio: AudioStatus::Processing);
    exploreBook();

    $this->getJson(route('api.v1.books.index', ['audio' => 1]))
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.slug', $audio->slug);
});

test('the book list tells members what they saved', function () {
    $saved = exploreBook(['title' => 'A']);
    exploreBook(['title' => 'B']);
    $user = User::factory()->create();
    SavedBook::query()->create(['user_id' => $user->id, 'book_id' => $saved->id]);

    $this->getJson(route('api.v1.books.index', ['sort' => 'title']))->assertJsonMissingPath('data.0.is_saved');

    $this->actingAs($user, 'sanctum')
        ->getJson(route('api.v1.books.index', ['sort' => 'title']))
        ->assertJsonPath('data.0.is_saved', true)
        ->assertJsonPath('data.1.is_saved', false);
});

test('authors can be searched and have readable books', function () {
    $author = Author::factory()->create(['name' => 'Walter Contoh']);
    $author->books()->attach(exploreBook()->id, ['position' => 0]);
    $other = Author::factory()->create(['name' => 'Seth Contoh']);
    $other->books()->attach(exploreBook()->id, ['position' => 0]);
    Author::factory()->create(['name' => 'Walter Tanpa Buku']);

    $this->getJson(route('api.v1.authors.index', ['search' => 'walter']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.slug', $author->slug);
});

test('authors come with the covers of their most popular readable books', function () {
    $author = Author::factory()->create(['name' => 'Walter Contoh']);
    $books = [
        exploreBook(['cover_image_path' => 'covers/ketiga.webp', 'rating_count' => 10]),
        exploreBook(['cover_image_path' => 'covers/pertama.webp', 'rating_count' => 900]),
        exploreBook(['cover_image_path' => 'covers/kedua.webp', 'rating_count' => 50]),
        exploreBook(['cover_image_path' => 'covers/keempat.webp', 'rating_count' => 1]),
        exploreBook(['cover_image_path' => null, 'rating_count' => 5000]),
        Book::factory()->create(['cover_image_path' => 'covers/draf.webp', 'rating_count' => 9000]),
    ];
    $author->books()->attach(collect($books)->mapWithKeys(fn (Book $book): array => [$book->id => ['position' => 0]])->all());
    $expected = collect(['pertama', 'kedua', 'ketiga'])->map(fn (string $name): string => Storage::disk('public')->url("covers/{$name}.webp"))->all();

    $this->getJson(route('api.v1.authors.index'))->assertOk()->assertJsonPath('data.0.covers', $expected);
    $this->getJson(route('api.v1.authors.show', $author))->assertOk()->assertJsonPath('data.covers', $expected);
    $this->getJson(route('api.v1.explore'))->assertOk()->assertJsonPath('data.authors.0.covers', $expected);
});

test('explore keeps book authors when it is served from the cache', function () {
    // Production caches serialize values and refuse to restore objects.
    config(['cache.stores.array.serialize' => true]);
    Cache::forgetDriver('array');
    $book = exploreBook();
    $book->authors()->attach(Author::factory()->create(['name' => 'Rani Penulis']), ['position' => 0]);
    $user = User::factory()->create();

    foreach (range(1, 2) as $visit) {
        $this->actingAs($user, 'sanctum')
            ->getJson(route('api.v1.explore'))
            ->assertOk()
            ->assertJsonPath('data.popular.0.authors.0.name', 'Rani Penulis');
    }
});
