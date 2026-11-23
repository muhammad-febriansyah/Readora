<?php

use App\Actions\Books\SyncRingkasPahamBooksAction;
use App\Models\Book;
use App\Models\Category;
use App\Models\SubCategory;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;

it('stores every book across all pages and waits one second between requests', function () {
    Sleep::fake();
    fakeRingkasPahamCatalog(228);

    $summary = app(SyncRingkasPahamBooksAction::class)->handle();

    expect($summary)
        ->fetched->toBe(228)
        ->upserted->toBe(228)
        ->skipped->toBe(0)
        ->pages->toBe(3);
    expect(Book::count())->toBe(228);
    $this->assertDatabaseHas('books', [
        'slug' => 'book-0228',
        'title' => 'Book 228',
        'rating_count' => 120,
        'tier' => 'premium',
    ]);
    expect(Book::firstWhere('slug', 'book-0001'))
        ->rating->toBe('4.50')
        ->is_featured->toBeTrue()
        ->is_popular->toBeFalse()
        ->tags->toBe(['bisnis', 'produktivitas']);
    expect(Book::firstWhere('slug', 'book-0001'))
        ->source_created_at->toIso8601ZuluString()->toBe('2026-01-15T08:30:00Z');
    Http::assertSentCount(3);
    Sleep::assertSequence([Sleep::for(1)->second(), Sleep::for(1)->second()]);
});

it('does not create duplicates when the sync runs twice', function () {
    Sleep::fake();
    fakeRingkasPahamCatalog(228);
    app(SyncRingkasPahamBooksAction::class)->handle();
    Book::where('slug', 'book-0001')->update(['title' => 'Stale title']);

    app(SyncRingkasPahamBooksAction::class)->handle();

    expect(Book::count())->toBe(228);
    expect(Book::where('slug', 'book-0001')->value('title'))->toBe('Book 1');
});

it('requests only published books with the catalog columns and anon key, ordered by slug', function () {
    Sleep::fake();
    fakeRingkasPahamCatalog(228);

    app(SyncRingkasPahamBooksAction::class)->handle();

    Http::assertSent(fn (Request $request): bool => str_starts_with($request->url(), 'https://ringkaspaham.test/rest/v1/books?'));
    Http::assertNotSent(fn (Request $request): bool => $request['select'] !== 'slug,title,author,main_category,sub_category,rating,rating_count,is_featured,is_popular,tags,tier,created_at'
        || $request['published'] !== 'eq.true'
        || $request['order'] !== 'slug.asc'
        || $request->header('apikey') !== ['test-anon-key']
        || $request->header('Authorization') !== ['Bearer test-anon-key']);
    Http::assertSent(fn (Request $request): bool => (int) $request['limit'] === 100 && (int) $request['offset'] === 200);
});

it('requests the whole catalog again on every sync', function () {
    Sleep::fake();
    fakeRingkasPahamCatalog(5);
    app(SyncRingkasPahamBooksAction::class)->handle();

    $summary = app(SyncRingkasPahamBooksAction::class)->handle();

    expect($summary)->fetched->toBe(5);
    Http::assertSentCount(2);
    Http::assertNotSent(fn (Request $request): bool => isset($request['updated_at']));
});

it('fetches the whole catalog when no books are stored yet', function () {
    Sleep::fake();
    fakeRingkasPahamCatalog(5);

    $summary = app(SyncRingkasPahamBooksAction::class)->handle();

    expect($summary)->fetched->toBe(5);
    expect(Book::count())->toBe(5);
});

it('keeps existing books that are not in the fetched catalog', function () {
    Sleep::fake();
    Book::factory()->create();
    fakeRingkasPahamCatalog(5);

    $summary = app(SyncRingkasPahamBooksAction::class)->handle();

    expect($summary)->fetched->toBe(5);
    expect(Book::count())->toBe(6);
});

it('skips rows that are missing required fields', function () {
    Sleep::fake();
    config([
        'services.ringkaspaham.url' => 'https://ringkaspaham.test/rest/v1',
        'services.ringkaspaham.anon_key' => 'test-anon-key',
    ]);
    Http::preventStrayRequests();
    Http::fake(['ringkaspaham.test/rest/v1/books*' => Http::response([
        ['slug' => 'atomic-habits', 'title' => 'Atomic Habits', 'main_category' => 'Non-Fiksi'],
        ['slug' => 'no-category', 'title' => 'No Category', 'main_category' => null],
    ])]);

    $summary = app(SyncRingkasPahamBooksAction::class)->handle();

    expect($summary)->fetched->toBe(2)->upserted->toBe(1)->skipped->toBe(1);
    $this->assertDatabaseHas('books', ['slug' => 'atomic-habits', 'author' => null]);
    $this->assertDatabaseMissing('books', ['slug' => 'no-category']);
});

it('falls back to safe defaults when optional metadata is missing or malformed', function () {
    Sleep::fake();
    config([
        'services.ringkaspaham.url' => 'https://ringkaspaham.test/rest/v1',
        'services.ringkaspaham.anon_key' => 'test-anon-key',
    ]);
    Http::preventStrayRequests();
    Http::fake(['ringkaspaham.test/rest/v1/books*' => Http::response([
        ['slug' => 'deep-work', 'title' => 'Deep Work', 'main_category' => 'Non-Fiksi', 'rating' => 'n/a', 'rating_count' => null, 'is_featured' => null, 'tags' => 'not-a-list', 'tier' => '', 'created_at' => 'yesterday-ish'],
    ])]);

    app(SyncRingkasPahamBooksAction::class)->handle();

    expect(Book::firstWhere('slug', 'deep-work'))
        ->rating->toBeNull()
        ->rating_count->toBe(0)
        ->is_featured->toBeFalse()
        ->is_popular->toBeFalse()
        ->tags->toBeNull()
        ->tier->toBeNull()
        ->source_created_at->toBeNull();
});

it('stores categories and sub categories in their own tables without duplicates', function () {
    Sleep::fake();
    config([
        'services.ringkaspaham.url' => 'https://ringkaspaham.test/rest/v1',
        'services.ringkaspaham.anon_key' => 'test-anon-key',
    ]);
    Http::preventStrayRequests();
    Http::fake(['ringkaspaham.test/rest/v1/books*' => Http::response([
        ['slug' => 'atomic-habits', 'title' => 'Atomic Habits', 'main_category' => 'Growth', 'sub_category' => 'Psychology'],
        ['slug' => 'thinking-fast', 'title' => 'Thinking Fast', 'main_category' => 'Growth', 'sub_category' => 'Psychology'],
        ['slug' => 'sapiens', 'title' => 'Sapiens', 'main_category' => 'Culture', 'sub_category' => 'Psychology'],
        ['slug' => 'no-sub-category', 'title' => 'No Sub', 'main_category' => 'Culture', 'sub_category' => ''],
    ])]);

    app(SyncRingkasPahamBooksAction::class)->handle();
    app(SyncRingkasPahamBooksAction::class)->handle();

    expect(Category::count())->toBe(2);
    expect(SubCategory::count())->toBe(2);
    $atomicHabits = Book::firstWhere('slug', 'atomic-habits');
    $sapiens = Book::firstWhere('slug', 'sapiens');
    expect($atomicHabits->category->name)->toBe('Growth');
    expect($atomicHabits->subCategory)->name->toBe('Psychology')->category_id->toBe($atomicHabits->category_id);
    expect(Book::firstWhere('slug', 'thinking-fast')->sub_category_id)->toBe($atomicHabits->sub_category_id);
    expect($sapiens->sub_category_id)->not->toBe($atomicHabits->sub_category_id);
    expect(Book::firstWhere('slug', 'no-sub-category')->sub_category_id)->toBeNull();
});

it('keeps a downloaded cover path when the book is synced again', function () {
    Sleep::fake();
    fakeRingkasPahamCatalog(1);
    app(SyncRingkasPahamBooksAction::class)->handle();
    Book::where('slug', 'book-0001')->update(['cover_image_path' => 'covers/book-0001.jpg']);

    app(SyncRingkasPahamBooksAction::class)->handle();

    expect(Book::where('slug', 'book-0001')->value('cover_image_path'))->toBe('covers/book-0001.jpg');
});

it('retries server errors three times then logs and throws', function () {
    Sleep::fake();
    Log::spy();
    config([
        'services.ringkaspaham.url' => 'https://ringkaspaham.test/rest/v1',
        'services.ringkaspaham.anon_key' => 'test-anon-key',
    ]);
    Http::preventStrayRequests();
    Http::fake(['ringkaspaham.test/rest/v1/books*' => Http::response(status: 503)]);

    expect(fn () => app(SyncRingkasPahamBooksAction::class)->handle())->toThrow(RequestException::class);

    Http::assertSentCount(3);
    Sleep::assertSequence([Sleep::usleep(2_000_000), Sleep::usleep(2_000_000)]);
    Log::shouldHaveReceived('error')->once()->withArgs(fn (string $message, array $context): bool => $context['status'] === 503 && $context['offset'] === 0);
    expect(Book::count())->toBe(0);
});

it('does not retry client errors', function () {
    Sleep::fake();
    config([
        'services.ringkaspaham.url' => 'https://ringkaspaham.test/rest/v1',
        'services.ringkaspaham.anon_key' => 'test-anon-key',
    ]);
    Http::preventStrayRequests();
    Http::fake(['ringkaspaham.test/rest/v1/books*' => Http::response(status: 401)]);

    expect(fn () => app(SyncRingkasPahamBooksAction::class)->handle())->toThrow(RequestException::class);

    Http::assertSentCount(1);
});
