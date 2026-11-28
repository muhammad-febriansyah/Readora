<?php

use App\Enums\AudioStatus;
use App\Enums\ContentLocale;
use App\Models\Book;
use App\Models\BookTranslation;
use App\Models\Summary;
use App\Models\SummaryAudio;
use App\Models\SummaryChapter;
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

/**
 * Run a partial Inertia reload for the given props and return the decoded props with the SQL it ran.
 *
 * @return array{props: array<string, mixed>, queries: list<string>}
 */
function partialReload(string $url, string $component, string $only): array
{
    $version = test()->get($url)->assertOk()->viewData('page')['version'];

    DB::flushQueryLog();
    DB::enableQueryLog();
    $props = test()
        ->withHeaders([
            'X-Inertia' => 'true',
            'X-Inertia-Version' => (string) $version,
            'X-Inertia-Partial-Component' => $component,
            'X-Inertia-Partial-Data' => $only,
        ])
        ->get($url)
        ->assertOk()
        ->json('props');
    $queries = array_column(DB::getQueryLog(), 'query');
    DB::disableQueryLog();

    return ['props' => $props, 'queries' => $queries];
}

test('polling the deep dive reports on the book editor does not reload the book, summaries, or options', function () {
    $this->actingAs(User::factory()->admin()->create());
    $book = bookWithContent(3);

    ['props' => $props, 'queries' => $queries] = partialReload(route('admin.books.edit', $book), 'admin/books/edit', 'deepDives');

    expect($props)->toHaveKey('deepDives')->not->toHaveKeys(['book', 'summaries', 'categories', 'locales']);
    expect(collect($queries)->filter(fn (string $sql): bool => preg_match('/from [`"](book_translations|summaries|summary_translations|categories|sub_categories)[`"]/', $sql) === 1))->toBeEmpty();
});

test('polling the audio status on the summary editor does not reload the chapter text', function () {
    $this->actingAs(User::factory()->admin()->create());
    $book = Book::factory()->create();
    BookTranslation::factory()->for($book)->create(['locale' => ContentLocale::Indonesian]);
    $summary = Summary::factory()->for($book)->create();
    $translation = SummaryTranslation::factory()->for($summary)->create(['locale' => ContentLocale::Indonesian]);
    SummaryChapter::factory()->for($translation, 'translation')->create(['position' => 1]);
    SummaryAudio::factory()->for($translation, 'translation')->create(['status' => AudioStatus::Processing]);

    ['props' => $props, 'queries' => $queries] = partialReload(route('admin.books.summaries.translations.edit', [$book, $summary, 'id']), 'admin/summaries/edit', 'translation');

    expect($props)->not->toHaveKey('savedChapters')
        ->and($props['translation']['audio_in_progress'])->toBeTrue()
        ->and($props['translation'])->not->toHaveKey('chapters');
    expect(collect($queries)->filter(fn (string $sql): bool => str_contains($sql, 'summary_chapters')))->toBeEmpty();
});

test('the summary editor sends the saved chapters in chapter order', function () {
    $this->actingAs(User::factory()->admin()->create());
    $book = Book::factory()->create();
    BookTranslation::factory()->for($book)->create(['locale' => ContentLocale::Indonesian]);
    $summary = Summary::factory()->for($book)->create();
    $translation = SummaryTranslation::factory()->for($summary)->create(['locale' => ContentLocale::Indonesian]);
    SummaryChapter::factory()->for($translation, 'translation')->create(['position' => 2, 'title' => 'Bab dua', 'content' => '<p>Dua</p>']);
    SummaryChapter::factory()->for($translation, 'translation')->create(['position' => 1, 'title' => 'Bab satu', 'content' => '<p>Satu</p>']);

    $this->get(route('admin.books.summaries.translations.edit', [$book, $summary, 'id']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('savedChapters', [
                ['title' => 'Bab satu', 'content' => '<p>Satu</p>'],
                ['title' => 'Bab dua', 'content' => '<p>Dua</p>'],
            ]));
});

test('searching the activity log reloads only the rows and filters, not the admin and action options', function () {
    $this->actingAs(User::factory()->admin()->create(['name' => 'Admin Satu']));

    ['props' => $props, 'queries' => $queries] = partialReload(route('admin.activity.index', ['search' => 'buku']), 'admin/activity/index', 'activities,filters');

    expect($props)->toHaveKeys(['activities', 'filters'])->not->toHaveKeys(['admins', 'actions', 'notificationCount']);
    expect(collect($queries)->filter(fn (string $sql): bool => str_contains($sql, 'from "users" where "role"')))->toBeEmpty();
});
