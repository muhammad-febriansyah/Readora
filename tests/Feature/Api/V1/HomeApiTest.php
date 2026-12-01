<?php

use App\Enums\BookAccessLevel;
use App\Enums\BookStatus;
use App\Enums\ContentLocale;
use App\Models\Announcement;
use App\Models\Banner;
use App\Models\Book;
use App\Models\Category;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\ReadingProgress;
use App\Models\ReadingStreak;
use App\Models\Summary;
use App\Models\SummaryAudio;
use App\Models\SummaryTranslation;
use App\Models\User;
use App\Services\CoverColor;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->withHeader('Accept-Language', 'id');
});

/**
 * @param  array<string, mixed>  $attributes
 */
function homeBook(Category $category, array $attributes = [], ContentLocale $locale = ContentLocale::Indonesian): Book
{
    $book = Book::factory()->for($category)->create(['status' => BookStatus::Published, 'rating_count' => 1, 'is_popular' => false, ...$attributes]);
    SummaryTranslation::factory()->published()->for(Summary::factory()->for($book)->state(['duration_minutes' => 5]))->create(['locale' => $locale]);

    return $book;
}

function readHalf(User $user, Book $book, ?string $completedAt = null, int $minutesAgo = 0): void
{
    ReadingProgress::query()->create([
        'user_id' => $user->id,
        'summary_translation_id' => $book->summaryTranslations()->firstOrFail()->id,
        'progress_percent' => $completedAt === null ? 50 : 100,
        'completed_at' => $completedAt,
        'last_read_at' => now()->subMinutes($minutesAgo),
    ]);
}

function putCover(string $path, int $red, int $green, int $blue): void
{
    $image = imagecreatetruecolor(60, 90);
    imagefill($image, 0, 0, (int) imagecolorallocate($image, $red, $green, $blue));
    imagefilledrectangle($image, 10, 10, 30, 25, (int) imagecolorallocate($image, 255, 255, 255));
    ob_start();
    imagepng($image);
    Storage::disk('public')->put($path, (string) ob_get_clean());
}

test('guests cannot open home', function () {
    $this->getJson(route('api.v1.home'))->assertUnauthorized();
});

test('home features books from the interests first, with what the carousel needs', function () {
    [$business, $history] = Category::factory()->count(2)->create();
    putCover('book-covers/home.png', 200, 90, 40);
    $chosen = homeBook($business, ['rating_count' => 5, 'cover_image_path' => 'book-covers/home.png', 'access_level' => BookAccessLevel::Free]);
    SummaryAudio::factory()->ready()->for($chosen->summaryTranslations()->firstOrFail(), 'translation')->create();
    $elsewhere = homeBook($history, ['rating_count' => 900]);
    $user = User::factory()->create();
    $user->interests()->attach($business);

    $response = $this->actingAs($user, 'sanctum')->getJson(route('api.v1.home'))
        ->assertOk()
        ->assertJsonPath('data.has_interests', true)
        ->assertJsonPath('data.featured.0.cover_color', '#c85a28')
        ->assertJsonPath('data.featured.0.can_read_full', true)
        ->assertJsonPath('data.featured.0.summaries', [['id' => $chosen->summaries()->firstOrFail()->id, 'duration_minutes' => 5, 'has_audio' => true]])
        ->assertJsonPath('data.featured.1.summaries.0.has_audio', false);

    expect($response->json('data.featured.*.slug'))->toBe([$chosen->slug, $elsewhere->slug]);
});

test('only members can fully read premium books', function (bool $hasMembership) {
    homeBook(Category::factory()->create(), ['access_level' => BookAccessLevel::Premium]);
    $user = User::factory()->create();

    if ($hasMembership) {
        Membership::factory()->for($user)->create();
    }

    $this->actingAs($user, 'sanctum')->getJson(route('api.v1.home'))
        ->assertJsonPath('data.featured.0.can_read_full', $hasMembership);
})->with(['member' => true, 'free account' => false]);

test('durations without a published summary in the language are not offered', function () {
    $book = homeBook(Category::factory()->create());
    SummaryTranslation::factory()->published()->for(Summary::factory()->for($book)->state(['duration_minutes' => 10]))->create(['locale' => ContentLocale::English]);
    SummaryTranslation::factory()->for(Summary::factory()->for($book)->state(['duration_minutes' => 15]))->create(['locale' => ContentLocale::Indonesian]);

    $response = $this->actingAs(User::factory()->create(), 'sanctum')->getJson(route('api.v1.home'));

    expect($response->json('data.featured.0.summaries.*.duration_minutes'))->toBe([5]);
});

test('home has one row for each interest in the chosen order', function () {
    [$first, $second, $other] = Category::factory()->count(3)->create();
    $less = homeBook($second, ['rating_count' => 1]);
    $more = homeBook($second, ['rating_count' => 9]);
    $single = homeBook($first);
    homeBook($other, ['rating_count' => 999]);
    $user = User::factory()->create();
    $user->interests()->attach($second, ['created_at' => now()->subDay()]);
    $user->interests()->attach($first, ['created_at' => now()]);

    $response = $this->actingAs($user, 'sanctum')->getJson(route('api.v1.home'))
        ->assertJsonCount(2, 'data.rows')
        ->assertJsonPath('data.rows.0.category.id', $second->id);

    expect($response->json('data.rows.0.books.*.slug'))->toBe([$more->slug, $less->slug])
        ->and($response->json('data.rows.1.books.*.slug'))->toBe([$single->slug]);
});

test('a crowded interest never pushes another one out of its row', function () {
    [$crowded, $small] = Category::factory()->count(2)->create();

    foreach (range(1, 22) as $ratingCount) {
        homeBook($crowded, ['rating_count' => $ratingCount * 10]);
    }

    $book = homeBook($small);
    $user = User::factory()->create();
    $user->interests()->attach([$crowded->id, $small->id]);

    $response = $this->actingAs($user, 'sanctum')->getJson(route('api.v1.home'))->assertJsonCount(2, 'data.rows');

    $rows = collect($response->json('data.rows'))->keyBy('category.id');
    expect($rows[$crowded->id]['books'])->toHaveCount(10)
        ->and($rows[$small->id]['books'])->toHaveCount(1)
        ->and($rows[$small->id]['books'][0]['slug'])->toBe($book->slug);
});

test('popular and new books never repeat a book home already shows', function () {
    $interest = Category::factory()->create();
    $other = Category::factory()->create();
    collect(range(1, 8))->each(fn (int $number) => homeBook($interest, ['rating_count' => 100 + $number]));
    $popular = collect(range(1, 10))->map(fn (int $number): Book => homeBook($other, ['is_popular' => true, 'rating_count' => 50 - $number]));
    $older = homeBook($other, ['created_at' => now()->subDay()]);
    $newer = homeBook($other, ['created_at' => now()->addMinute()]);
    homeBook($other, ['created_at' => now()->addHour(), 'status' => BookStatus::Draft]);
    $user = User::factory()->create();
    $user->interests()->attach($interest);

    $response = $this->actingAs($user, 'sanctum')->getJson(route('api.v1.home'));

    expect($response->json('data.popular.*.slug'))->toBe($popular->pluck('slug')->all())
        ->and($response->json('data.newest.*.slug'))->toBe([$newer->slug, $older->slug]);
});

test('members without interests get popular books instead of rows', function () {
    $books = collect(range(1, 9))->map(fn (int $number): Book => homeBook(Category::factory()->create(), ['rating_count' => 100 - $number]));

    $response = $this->actingAs(User::factory()->create(), 'sanctum')->getJson(route('api.v1.home'))
        ->assertJsonPath('data.has_interests', false)
        ->assertJsonPath('data.rows', []);

    expect($response->json('data.featured.*.slug'))->toBe($books->take(8)->pluck('slug')->all())
        ->and($response->json('data.popular.*.slug'))->toBe([$books[8]->slug]);
});

test('home shows the running streak in the last seven days', function (string $lastActivity, int $days, bool $isDoneToday, array $isDone) {
    // Monday morning in Jakarta, still Sunday in UTC.
    $this->travelTo(CarbonImmutable::parse('2026-11-29 22:00:00', 'UTC'));
    $user = User::factory()->create();
    ReadingStreak::query()->create(['user_id' => $user->id, 'current_days' => $days, 'longest_days' => 9, 'last_activity_on' => $lastActivity]);

    $response = $this->actingAs($user, 'sanctum')->getJson(route('api.v1.home'))
        ->assertJsonPath('data.streak.current_days', $days)
        ->assertJsonPath('data.streak.is_done_today', $isDoneToday);

    expect($response->json('data.streak.days.*.weekday'))->toBe([2, 3, 4, 5, 6, 7, 1])
        ->and($response->json('data.streak.days.*.is_done'))->toBe($isDone);
})->with([
    'read today' => ['2026-11-30', 2, true, [false, false, false, false, false, true, true]],
    'read until yesterday' => ['2026-11-29', 4, false, [false, false, true, true, true, true, false]],
    'longer than a week' => ['2026-11-30', 30, true, [true, true, true, true, true, true, true]],
]);

test('home has no streak once a day was missed', function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-29 22:00:00', 'UTC'));
    $user = User::factory()->create();
    ReadingStreak::query()->create(['user_id' => $user->id, 'current_days' => 5, 'longest_days' => 9, 'last_activity_on' => '2026-11-28']);

    $this->actingAs($user, 'sanctum')->getJson(route('api.v1.home'))->assertJsonPath('data.streak', null);
});

test('home has no streak before the first reading', function () {
    $this->actingAs(User::factory()->create(), 'sanctum')->getJson(route('api.v1.home'))->assertJsonPath('data.streak', null);
});

test('only readers without a membership see the offer, from the cheapest active plan', function () {
    MembershipPlan::factory()->create(['price' => 49000]);
    MembershipPlan::factory()->create(['price' => 99000]);
    MembershipPlan::factory()->create(['price' => 1000, 'is_active' => false]);
    $member = User::factory()->create();
    Membership::factory()->for($member)->create();

    $this->actingAs(User::factory()->create(), 'sanctum')->getJson(route('api.v1.home'))
        ->assertJsonPath('data.membership_offer', ['price_from' => 49000, 'currency' => 'IDR']);
    $this->actingAs($member, 'sanctum')->getJson(route('api.v1.home'))->assertJsonPath('data.membership_offer', null);
});

test('home has no offer without an active plan', function () {
    $this->actingAs(User::factory()->create(), 'sanctum')->getJson(route('api.v1.home'))->assertJsonPath('data.membership_offer', null);
});

test('home continues the latest unfinished readings of the member', function () {
    $category = Category::factory()->create();
    $user = User::factory()->create();
    $books = collect(range(0, 3))->map(fn (): Book => homeBook($category));
    $books->each(fn (Book $book, int $index) => readHalf($user, $book, minutesAgo: $index));
    readHalf($user, homeBook($category), completedAt: now()->toDateTimeString());
    readHalf($user, homeBook($category, ['status' => BookStatus::Draft]));
    readHalf(User::factory()->create(), homeBook($category));

    $response = $this->actingAs($user, 'sanctum')->getJson(route('api.v1.home'))
        ->assertJsonPath('data.continue.0.percent', 50)
        ->assertJsonPath('data.continue.0.duration_minutes', 5);

    expect($response->json('data.continue.*.book.slug'))->toBe($books->take(3)->pluck('slug')->all());
});

test('home shows live home banners only', function () {
    $live = Banner::query()->create(['title' => ['id' => 'Promo'], 'placement' => 'home_top', 'is_active' => true]);
    Banner::query()->create(['title' => ['id' => 'Mati'], 'placement' => 'home_top', 'is_active' => false]);
    Banner::query()->create(['title' => ['id' => 'Popup'], 'placement' => 'popup', 'is_active' => true]);

    $this->actingAs(User::factory()->create(), 'sanctum')->getJson(route('api.v1.home'))
        ->assertJsonCount(1, 'data.banners')
        ->assertJsonPath('data.banners.0.id', $live->id)
        ->assertJsonPath('data.banners.0.title', 'Promo');
});

test('home counts announcements the member has not read', function () {
    $user = User::factory()->create(['created_at' => now()->subDay()]);
    $publish = fn (?DateTimeInterface $publishedAt): Announcement => Announcement::query()->create(['title' => ['id' => 'Info'], 'body' => ['id' => 'Isi'], 'published_at' => $publishedAt]);
    $publish(now()->subHour());
    $publish(now()->subHour())->readers()->attach($user, ['read_at' => now()]);
    $publish(now()->addDay());
    $publish(now()->subWeek());
    $publish(null);

    $this->actingAs($user, 'sanctum')->getJson(route('api.v1.home'))->assertJsonPath('data.unread_notifications', 1);
});

test('home is empty but valid without any books', function () {
    $this->actingAs(User::factory()->create(), 'sanctum')->getJson(route('api.v1.home'))
        ->assertOk()
        ->assertJsonPath('data.featured', [])
        ->assertJsonPath('data.continue', [])
        ->assertJsonPath('data.rows', [])
        ->assertJsonPath('data.popular', [])
        ->assertJsonPath('data.newest', []);
});

test('the query count of home does not grow with the number of books', function () {
    $category = Category::factory()->create();
    $user = User::factory()->create();
    $user->interests()->attach($category);
    $this->actingAs($user, 'sanctum');
    readHalf($user, homeBook($category));
    // Enough to fill every section.
    collect(range(1, 30))->each(fn () => homeBook($category));
    $this->getJson(route('api.v1.home'));

    DB::enableQueryLog();
    $this->getJson(route('api.v1.home'))->assertJsonCount(10, 'data.newest');
    $baseline = count(DB::getQueryLog());

    collect(range(1, 12))->each(fn () => homeBook($category));
    readHalf($user, homeBook($category));

    DB::flushQueryLog();
    $this->getJson(route('api.v1.home'))->assertJsonCount(8, 'data.featured');

    expect(count(DB::getQueryLog()))->toBeLessThanOrEqual($baseline);
    DB::disableQueryLog();
});

test('covers that cannot be read get the brand color', function (?string $path, ?string $content) {
    if ($path !== null && $content !== null) {
        Storage::disk('public')->put($path, $content);
    }

    expect(app(CoverColor::class)->of($path))->toBe(CoverColor::FALLBACK);
})->with([
    'no cover' => [null, null],
    'missing file' => ['book-covers/missing.png', null],
    'not an image' => ['book-covers/broken.png', 'not an image'],
]);

test('the preview catalog lists drafts and books without a summary', function () {
    config(['readora.preview_catalog' => true]);
    $draft = Book::factory()->for(Category::factory())->create(['status' => BookStatus::Draft]);

    $this->getJson(route('api.v1.books.index'))->assertJsonPath('data.0.slug', $draft->slug);
    $this->getJson(route('api.v1.books.show', $draft))->assertOk()->assertJsonPath('data.summaries', []);
    $this->getJson(route('api.v1.categories.index'))->assertJsonPath('data.0.books_count', 1);
    $this->actingAs(User::factory()->create(), 'sanctum')->getJson(route('api.v1.home'))
        ->assertJsonPath('data.featured.0.slug', $draft->slug)
        ->assertJsonPath('data.featured.0.summaries', []);
});

test('the preview catalog never works outside local development', function (string $environment) {
    config(['readora.preview_catalog' => true]);
    app()->detectEnvironment(fn (): string => $environment);
    $draft = Book::factory()->for(Category::factory())->create(['status' => BookStatus::Draft]);

    $this->getJson(route('api.v1.books.index'))->assertJsonCount(0, 'data');
    $this->getJson(route('api.v1.books.show', $draft))->assertNotFound();
})->with(['production', 'staging']);

test('home shows a row for at most three interests', function () {
    $categories = Category::factory()->count(6)->create()->each(fn (Category $category) => homeBook($category));
    $user = User::factory()->create();
    $user->interests()->attach($categories);

    $response = $this->actingAs($user, 'sanctum')->getJson(route('api.v1.home'));

    expect($response->json('data.rows.*.category.id'))->toBe($categories->take(3)->pluck('id')->all());
});
