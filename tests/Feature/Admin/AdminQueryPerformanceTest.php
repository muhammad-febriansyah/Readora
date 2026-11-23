<?php

use App\Enums\AudioStatus;
use App\Enums\ContentLocale;
use App\Models\Book;
use App\Models\BookTranslation;
use App\Models\Summary;
use App\Models\SummaryAudio;
use App\Models\SummaryTranslation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

function bookWithContent(int $firstDuration): Book
{
    $book = Book::factory()->create();
    BookTranslation::factory()->for($book)->create(['locale' => ContentLocale::Indonesian]);
    BookTranslation::factory()->for($book)->create(['locale' => ContentLocale::English]);

    foreach ([$firstDuration, $firstDuration + 1] as $minutes) {
        $summary = Summary::factory()->for($book)->create(['duration_minutes' => $minutes]);
        $translation = SummaryTranslation::factory()->for($summary)->create(['locale' => ContentLocale::Indonesian]);
        SummaryAudio::factory()->for($translation, 'translation')->create(['status' => AudioStatus::Failed]);
    }

    return $book;
}

function queriesFor(string $url): int
{
    test()->get($url)->assertOk();

    DB::flushQueryLog();
    DB::enableQueryLog();
    test()->get($url)->assertOk();
    $queryCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    return $queryCount;
}

test('the admin book list query count does not grow with more books', function () {
    $this->actingAs(User::factory()->admin()->create());
    bookWithContent(3);

    $baseline = queriesFor(route('admin.books.index'));

    foreach ([10, 20, 30, 40] as $firstDuration) {
        bookWithContent($firstDuration);
    }

    expect(queriesFor(route('admin.books.index')))->toBe($baseline);
});

test('the book editor query count does not grow with more summaries', function () {
    $this->actingAs(User::factory()->admin()->create());
    $book = bookWithContent(3);

    $baseline = queriesFor(route('admin.books.edit', $book));

    foreach ([10, 20, 30] as $minutes) {
        $summary = Summary::factory()->for($book)->create(['duration_minutes' => $minutes]);
        $translation = SummaryTranslation::factory()->for($summary)->create(['locale' => ContentLocale::English]);
        SummaryAudio::factory()->ready()->for($translation, 'translation')->create();
    }

    expect(queriesFor(route('admin.books.edit', $book)))->toBe($baseline);
});

test('admins can sort the book list and choose a page size', function () {
    $this->actingAs(User::factory()->admin()->create());
    Book::factory()->create(['author' => 'Andi']);
    Book::factory()->create(['author' => 'Zainal']);
    Book::factory()->create(['author' => 'Maya']);

    $this->get(route('admin.books.index', ['sort' => 'author', 'direction' => 'desc', 'per_page' => 10]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('books.data.0.author', 'Zainal')
            ->where('books.data.2.author', 'Andi')
            ->where('books.per_page', 10)
            ->where('filters.sort', 'author')
            ->where('filters.direction', 'desc')
            ->where('filters.per_page', 10));
});

test('the book list rejects unsupported sort and page size values', function (array $query, string $invalidField) {
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('admin.books.index', $query))->assertSessionHasErrors($invalidField);
})->with([
    'unknown column' => [['sort' => 'cover_image_path'], 'sort'],
    'sql in sort' => [['sort' => 'title; drop table books'], 'sort'],
    'unknown direction' => [['direction' => 'sideways'], 'direction'],
    'oversized page' => [['per_page' => 5000], 'per_page'],
]);
