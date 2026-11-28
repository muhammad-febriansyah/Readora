<?php

use App\Enums\AudioStatus;
use App\Enums\BookStatus;
use App\Enums\ContentLocale;
use App\Models\Book;
use App\Models\SummaryAudio;
use App\Models\SummaryTranslation;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * @return array<string, mixed>
 */
function loadDashboardOverview(TestCase $testCase, User $admin): array
{
    $testCase->flushHeaders();
    $version = $testCase->actingAs($admin)->get(route('dashboard'))->viewData('page')['version'];

    return $testCase
        ->withHeaders([
            'X-Inertia' => 'true',
            'X-Inertia-Version' => (string) $version,
            'X-Inertia-Partial-Component' => 'dashboard',
            'X-Inertia-Partial-Data' => 'overview',
        ])
        ->get(route('dashboard'))
        ->assertOk()
        ->json('props.overview');
}

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('regular users do not receive admin statistics', function () {
    Book::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->component('dashboard')->where('overview', null));
});

test('admins see content statistics and recently updated books', function () {
    Book::factory()->create(['status' => BookStatus::Published]);
    $latestBook = Book::factory()->create(['status' => BookStatus::Draft, 'updated_at' => now()->addMinute()]);
    $publishedSummary = SummaryTranslation::factory()->published()->create();
    SummaryTranslation::factory()->create(['summary_id' => $publishedSummary->summary_id, 'locale' => ContentLocale::English]);
    SummaryAudio::factory()->ready()->create();
    SummaryAudio::factory()->create(['status' => AudioStatus::Failed]);
    SummaryAudio::factory()->create(['status' => AudioStatus::Stale]);
    User::factory()->count(2)->create();

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->missing('overview'));

    $overview = loadDashboardOverview($this, $admin);

    expect($overview['books']['published'])->toBe(Book::query()->where('status', BookStatus::Published)->count())
        ->and($overview['books']['draft'])->toBe(Book::query()->where('status', BookStatus::Draft)->count())
        ->and($overview['books']['total'])->toBe(Book::query()->count())
        ->and($overview['summaries']['published'])->toBe(1)
        ->and($overview['voice']['ready'])->toBe(1)
        ->and($overview['voice']['failed'])->toBe(1)
        ->and($overview['voice']['stale'])->toBe(1)
        ->and($overview['voice']['is_configured'])->toBeFalse()
        ->and($overview['users'])->toBe(2)
        ->and($overview['recent_books'][0]['id'])->toBe($latestBook->id)
        ->and($overview['recent_books'][0])->not->toHaveKey('cover_image_path');
});

test('the dashboard overview query count does not grow with data', function () {
    $admin = User::factory()->admin()->create();
    Book::factory()->count(2)->create();
    loadDashboardOverview($this, $admin);

    // The overview is cached, so clear it to measure the queries that build it.
    Cache::flush();
    DB::enableQueryLog();
    DB::flushQueryLog();
    loadDashboardOverview($this, $admin);
    $baseline = count(DB::getQueryLog());
    DB::flushQueryLog();

    Book::factory()->count(8)->create();
    SummaryAudio::factory()->count(4)->create(['status' => AudioStatus::Failed]);
    Cache::flush();
    DB::flushQueryLog();

    loadDashboardOverview($this, $admin);

    expect(count(DB::getQueryLog()))->toBe($baseline);
});

test('the dashboard overview is served from cache and refreshes when a book changes', function () {
    $admin = User::factory()->admin()->create();
    $book = Book::factory()->create(['title' => 'Judul Lama']);
    expect(loadDashboardOverview($this, $admin)['recent_books'][0]['title'])->toBe('Judul Lama');

    DB::enableQueryLog();
    DB::flushQueryLog();
    loadDashboardOverview($this, $admin);
    expect(collect(DB::getQueryLog())->pluck('query')->filter(fn (string $sql): bool => str_contains($sql, 'from "books"')))->toBeEmpty();
    DB::disableQueryLog();

    $book->update(['title' => 'Judul Baru']);

    expect(loadDashboardOverview($this, $admin)['recent_books'][0]['title'])->toBe('Judul Baru');
});
