<?php

use App\Enums\BookStatus;
use App\Enums\ContentLocale;
use App\Enums\OrderStatus;
use App\Models\Book;
use App\Models\BookComment;
use App\Models\BookTranslation;
use App\Models\Order;
use App\Models\ReadingProgress;
use App\Models\SavedBook;
use App\Models\SearchLog;
use App\Models\Summary;
use App\Models\SummaryTranslation;
use App\Models\User;
use App\Models\UserLocation;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withHeader('Accept-Language', 'id');
    $this->travelTo(now()->setDate(2026, 11, 28)->setTime(12, 0));
});

function paidOrder(int $total, string $paidAt, ?User $user = null): Order
{
    return Order::factory()->create([
        'user_id' => ($user ?? User::factory()->create())->id,
        'total' => $total,
        'status' => OrderStatus::Paid,
        'paid_at' => $paidAt,
    ]);
}

test('non admins cannot open analytics', function (string $routeName) {
    $this->actingAs(User::factory()->create())->get(route($routeName))->assertForbidden();
})->with(['admin.analytics.overview', 'admin.analytics.books', 'admin.analytics.search', 'admin.analytics.locations', 'admin.activity.index']);

test('revenue is grouped per day with totals and the change from the previous period', function () {
    paidOrder(100000, '2026-11-28 09:00:00');
    paidOrder(50000, '2026-11-28 20:00:00');
    paidOrder(70000, '2026-11-22 10:00:00');
    paidOrder(999000, '2026-11-21 23:00:00');
    paidOrder(110000, '2026-11-18 10:00:00');
    Order::factory()->create(['status' => OrderStatus::Refunded, 'total' => 500000, 'paid_at' => '2026-11-27 10:00:00']);
    Order::factory()->create(['status' => OrderStatus::Pending, 'total' => 400000]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.analytics.overview', ['period' => '7d']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/analytics/overview')
            ->where('period', '7d')
            ->where('granularity', 'day')
            ->missing('revenue')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->has('revenue.series', 7)
                ->where('revenue.series.0', ['date' => '2026-11-22', 'revenue' => 70000, 'orders' => 1])
                ->where('revenue.series.6', ['date' => '2026-11-28', 'revenue' => 150000, 'orders' => 2])
                ->where('revenue.total', 220000)
                ->where('revenue.orders', 3)
                ->where('revenue.average_order', 73333)
                ->where('revenue.previous_total', 1109000)
                ->where('revenue.change_percent', -80.2)));
});

test('a twelve month period is grouped per month', function () {
    paidOrder(100000, '2026-11-02 10:00:00');
    paidOrder(40000, '2026-11-20 10:00:00');
    paidOrder(25000, '2025-12-01 08:00:00');
    paidOrder(90000, '2025-11-30 08:00:00');

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.analytics.overview', ['period' => '12m']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('granularity', 'month')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->has('revenue.series', 12)
                ->where('revenue.series.0', ['date' => '2025-12', 'revenue' => 25000, 'orders' => 1])
                ->where('revenue.series.11', ['date' => '2026-11', 'revenue' => 140000, 'orders' => 2])
                ->where('revenue.total', 165000)));
});

test('the funnel follows readers who signed up in the period', function () {
    $signedUpThisWeek = ['created_at' => now()->subDays(3)];
    User::factory()->create($signedUpThisWeek);
    $orderedOnly = User::factory()->create($signedUpThisWeek);
    $buyer = User::factory()->create($signedUpThisWeek);
    User::factory()->admin()->create($signedUpThisWeek);
    $earlyBuyer = User::factory()->create(['created_at' => now()->subDays(60)]);

    Order::factory()->create(['user_id' => $orderedOnly->id, 'status' => OrderStatus::Expired]);
    paidOrder(100000, now()->toDateTimeString(), $buyer);
    paidOrder(100000, now()->toDateTimeString(), $earlyBuyer);

    $this->actingAs(User::factory()->admin()->create(['created_at' => now()->subYear()]))
        ->get(route('admin.analytics.overview', ['period' => '7d']))
        ->assertInertia(fn (Assert $page) => $page
            ->missing('funnel')
            ->loadDeferredProps(fn (Assert $reload) => $reload->where('funnel', ['registered' => 3, 'ordered' => 2, 'paid' => 1])));
});

test('an unknown period is rejected', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.analytics.overview', ['period' => '5y']))
        ->assertSessionHasErrors('period');
});

test('book statistics count unique readers, completions, listeners, saves and visible comments', function () {
    $book = Book::factory()->create(['title' => 'Atomic Habits', 'status' => BookStatus::Published]);
    BookTranslation::factory()->for($book)->create(['locale' => ContentLocale::Indonesian]);
    $summary = Summary::factory()->for($book)->create();
    $indonesian = SummaryTranslation::factory()->published()->for($summary)->create(['locale' => ContentLocale::Indonesian]);
    $english = SummaryTranslation::factory()->published()->for($summary)->create(['locale' => ContentLocale::English]);
    [$reader, $finisher, $listener] = User::factory()->count(3)->create();

    ReadingProgress::query()->create(['user_id' => $reader->id, 'summary_translation_id' => $indonesian->id, 'last_read_at' => now()]);
    ReadingProgress::query()->create(['user_id' => $finisher->id, 'summary_translation_id' => $indonesian->id, 'completed_at' => now(), 'last_read_at' => now()]);
    ReadingProgress::query()->create(['user_id' => $finisher->id, 'summary_translation_id' => $english->id, 'completed_at' => now(), 'last_read_at' => now()]);
    ReadingProgress::query()->create(['user_id' => $listener->id, 'summary_translation_id' => $english->id, 'last_audio_second' => 40, 'last_read_at' => now()]);
    SavedBook::query()->create(['user_id' => $reader->id, 'book_id' => $book->id]);
    BookComment::query()->create(['user_id' => $reader->id, 'book_id' => $book->id, 'body' => 'Bagus']);
    BookComment::query()->create(['user_id' => $listener->id, 'book_id' => $book->id, 'body' => 'Spam', 'is_hidden' => true]);
    Book::factory()->create(['title' => 'Belum Dibaca']);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.analytics.books'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/analytics/books')
            ->has('books.data', 2)
            ->where('books.data.0.title', 'Atomic Habits')
            ->where('books.data.0.readers_count', 3)
            ->where('books.data.0.completed_count', 1)
            ->where('books.data.0.completion_rate', 33.3)
            ->where('books.data.0.listeners_count', 1)
            ->where('books.data.0.saves_count', 1)
            ->where('books.data.0.comments_count', 1)
            ->where('books.data.1.readers_count', 0)
            ->where('books.data.1.completion_rate', null));

    $this->get(route('admin.analytics.books', ['sort' => 'readers_count', 'direction' => 'asc']))
        ->assertInertia(fn (Assert $page) => $page->where('books.data.0.title', 'Belum Dibaca'));
});

test('catalog searches are logged once per search without user details', function () {
    $book = Book::factory()->create(['title' => 'Atomic Habits', 'status' => BookStatus::Published]);
    BookTranslation::factory()->for($book)->create(['locale' => ContentLocale::Indonesian]);
    SummaryTranslation::factory()->published()->for(Summary::factory()->for($book))->create(['locale' => ContentLocale::Indonesian]);

    $this->actingAs(User::factory()->create(), 'sanctum');
    $this->getJson(route('api.v1.books.index', ['search' => '  Atomic   HABITS ']))->assertOk();
    $this->getJson(route('api.v1.books.index', ['search' => 'atomic habits', 'page' => 2]))->assertOk();
    $this->getJson(route('api.v1.books.index', ['search' => 'a']))->assertOk();
    $this->getJson(route('api.v1.books.index', ['search' => 'Psikologi Uang']))->assertOk();
    $this->getJson(route('api.v1.books.index'))->assertOk();

    expect(SearchLog::query()->orderBy('id')->get(['term', 'locale', 'results_count'])->toArray())->toBe([
        ['term' => 'atomic habits', 'locale' => 'id', 'results_count' => 1],
        ['term' => 'psikologi uang', 'locale' => 'id', 'results_count' => 0],
    ]);
});

test('search analytics show popular terms and terms without results in the period', function () {
    foreach ([['atomic habits', 3], ['atomic habits', 3], ['sapiens', 1], ['psikologi uang', 0], ['psikologi uang', 0]] as [$term, $results]) {
        SearchLog::query()->create(['term' => $term, 'locale' => 'id', 'results_count' => $results]);
    }
    SearchLog::query()->create(['term' => 'lama sekali', 'locale' => 'id', 'results_count' => 0, 'created_at' => now()->subDays(40)]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.analytics.search'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/analytics/search')
            ->missing('searches')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('searches.total', 5)
                ->where('searches.zero_results', 2)
                ->where('searches.top.0', ['term' => 'atomic habits', 'searches' => 2, 'results' => 3])
                ->where('searches.top.1.term', 'psikologi uang')
                ->has('searches.missing', 1)
                ->where('searches.missing.0.term', 'psikologi uang')
                ->where('searches.missing.0.searches', 2)));
});

test('reader locations are counted by country, province, and regency or city', function () {
    User::factory()->count(2)->create();
    UserLocation::factory()->count(2)->create(['city' => 'Kota Bandung', 'province' => 'Jawa Barat', 'country' => 'Indonesia', 'country_code' => 'ID']);
    UserLocation::factory()->create(['city' => 'Kabupaten Sleman', 'province' => 'Daerah Istimewa Yogyakarta', 'country' => 'Indonesia', 'country_code' => 'ID']);
    UserLocation::factory()->create(['city' => 'Kuala Lumpur', 'province' => 'Wilayah Persekutuan', 'country' => 'Malaysia', 'country_code' => 'MY']);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.analytics.locations'))
        ->assertInertia(fn (Assert $page) => $page->component('admin/analytics/locations')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('locations.readers', 6)
                ->where('locations.located', 4)
                ->where('locations.country', 'ID')
                ->where('locations.countries', [['code' => 'ID', 'name' => 'Indonesia', 'readers' => 3], ['code' => 'MY', 'name' => 'Malaysia', 'readers' => 1]])
                ->where('locations.provinces', [['name' => 'Jawa Barat', 'readers' => 2], ['name' => 'Daerah Istimewa Yogyakarta', 'readers' => 1]])
                ->where('locations.cities.0.city', 'Kota Bandung')
                ->where('locations.cities.0.readers', 2)
                ->has('locations.cities', 2)));

    $this->actingAs($admin)->get(route('admin.analytics.locations', ['country' => 'my']))
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('locations.country', 'MY')
                ->where('locations.cities.0.city', 'Kuala Lumpur')));
});
