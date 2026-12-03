<?php

use App\Enums\BookAccessLevel;
use App\Enums\BookStatus;
use App\Enums\ContentLocale;
use App\Models\Book;
use App\Models\Category;
use App\Models\CategoryTranslation;
use App\Models\ReadingActivity;
use App\Models\ReadingHour;
use App\Models\ReadingProgress;
use App\Models\ReadingStreak;
use App\Models\Summary;
use App\Models\SummaryChapter;
use App\Models\SummaryTranslation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->withHeader('Accept-Language', 'id');
    // Tuesday noon in Jakarta.
    $this->travelTo(CarbonImmutable::parse('2026-12-01 05:00:00', 'UTC'));
});

function activityTranslation(BookAccessLevel $access = BookAccessLevel::Free): SummaryTranslation
{
    $book = Book::factory()->create(['status' => BookStatus::Published, 'access_level' => $access]);
    $translation = SummaryTranslation::factory()->published()->for(Summary::factory()->for($book))->create(['locale' => ContentLocale::Indonesian]);
    $translation->chapters()->delete();
    SummaryChapter::factory()->for($translation, 'translation')->create(['position' => 1]);
    SummaryChapter::factory()->for($translation, 'translation')->create(['position' => 2]);

    return $translation->refresh();
}

/**
 * @param  array<string, mixed>  $data
 */
function ping(SummaryTranslation $translation, array $data = []): TestResponse
{
    return test()->postJson(
        route('api.v1.books.summaries.activity', ['book' => $translation->summary->book, 'summary' => $translation->summary]),
        ['mode' => 'read', 'seconds' => 30, ...$data],
    );
}

function spent(User $user, SummaryTranslation $translation, string $date, int $seconds, string $mode = 'read'): ReadingActivity
{
    return ReadingActivity::query()->create([
        'user_id' => $user->id,
        'summary_translation_id' => $translation->id,
        'activity_date' => $date,
        'mode' => $mode,
        'seconds' => $seconds,
        'last_activity_at' => CarbonImmutable::parse($date.' 08:00:00'),
    ]);
}

function habitTranslation(Category $category): SummaryTranslation
{
    $book = Book::factory()->create(['status' => BookStatus::Published, 'category_id' => $category->id]);

    return SummaryTranslation::factory()->published()->for(Summary::factory()->for($book))->create(['locale' => ContentLocale::Indonesian]);
}

/**
 * Seconds read in the clock hour that starts at a time in Jakarta.
 */
function readInHour(User $user, string $jakartaHour, int $seconds): void
{
    ReadingHour::query()->create(['user_id' => $user->id, 'hour_start' => CarbonImmutable::parse($jakartaHour, 'Asia/Jakarta'), 'seconds' => $seconds]);
}

/**
 * Psychology for half an hour on Monday evening, business for ten minutes on Tuesday morning, in Jakarta.
 *
 * @return array{0: User, 1: Category, 2: Category}
 */
function twoTopicReader(): array
{
    $user = User::factory()->create();
    $mind = Category::factory()->create(['name' => 'Psikologi']);
    CategoryTranslation::factory()->for($mind)->create(['locale' => ContentLocale::English, 'name' => 'Psychology']);
    $business = Category::factory()->create(['name' => 'Bisnis']);
    spent($user, habitTranslation($mind), '2026-11-30', 1800);
    spent($user, habitTranslation($business), '2026-12-01', 600);
    readInHour($user, '2026-11-30 19:00:00', 1200);
    readInHour($user, '2026-11-30 20:00:00', 600);
    readInHour($user, '2026-12-01 07:00:00', 600);

    return [$user, $mind, $business];
}

/**
 * @param  array<int, int>  $minutes
 * @return list<int>
 */
function minutesPerHour(array $minutes): array
{
    return array_replace(array_fill(0, 24, 0), $minutes);
}

test('habits of a reader without activity are empty', function () {
    $this->actingAs(User::factory()->create(), 'sanctum');

    $this->getJson(route('api.v1.activity.habits'))
        ->assertOk()
        ->assertExactJson(['data' => [
            'days' => 30,
            'start' => '2026-11-02',
            'end' => '2026-12-01',
            'total_minutes' => 0,
            'topics' => [],
            'hours' => array_fill(0, 24, 0),
            'peak_hours' => null,
            'part_of_day' => null,
        ]]);
});

test('habits show the topics and hours of the last thirty days of the reader only', function () {
    [$user, $mind, $business] = twoTopicReader();
    $other = User::factory()->create();
    spent($other, habitTranslation($business), '2026-12-01', 7200);
    readInHour($other, '2026-12-01 10:00:00', 7200);
    spent($user, habitTranslation($business), '2026-10-01', 3600);
    readInHour($user, '2026-10-01 10:00:00', 3600);

    $response = $this->actingAs($user, 'sanctum')->withHeader('Accept-Language', 'en')->getJson(route('api.v1.activity.habits', ['utc_offset' => 420]));

    $response->assertOk()
        ->assertJsonPath('data.total_minutes', 40)
        ->assertJsonPath('data.topics', [
            ['id' => $mind->id, 'name' => 'Psychology', 'minutes' => 30, 'share' => 75, 'is_other' => false],
            ['id' => $business->id, 'name' => 'Bisnis', 'minutes' => 10, 'share' => 25, 'is_other' => false],
        ])
        ->assertJsonPath('data.hours', minutesPerHour([7 => 10, 19 => 20, 20 => 10]))
        ->assertJsonPath('data.peak_hours', ['start' => 19, 'end' => 21])
        ->assertJsonPath('data.part_of_day', 'night');
});

test('the hours of the habits follow the phone', function (array $zone, array $hours, array $peak, string $partOfDay) {
    [$user] = twoTopicReader();

    $response = $this->actingAs($user, 'sanctum')->getJson(route('api.v1.activity.habits', $zone));

    $response->assertOk()
        ->assertJsonPath('data.hours', minutesPerHour($hours))
        ->assertJsonPath('data.peak_hours', $peak)
        ->assertJsonPath('data.part_of_day', $partOfDay);
})->with([
    'Kuala Lumpur by offset' => [['utc_offset' => 480], [8 => 10, 20 => 20, 21 => 10], ['start' => 20, 'end' => 22], 'night'],
    'UTC by name' => [['timezone' => 'UTC'], [0 => 10, 12 => 20, 13 => 10], ['start' => 12, 'end' => 14], 'afternoon'],
    'Jayapura by name' => [['timezone' => 'Asia/Jayapura'], [9 => 10, 21 => 20, 22 => 10], ['start' => 21, 'end' => 23], 'night'],
    'busiest past midnight' => [['utc_offset' => 660], [0 => 10, 11 => 10, 23 => 20], ['start' => 23, 'end' => 1], 'night'],
]);

test('habits keep four topics and put the rest together, with shares that add up to a hundred', function () {
    $user = User::factory()->create();
    foreach ([600, 500, 400, 300, 200, 100] as $index => $seconds) {
        spent($user, habitTranslation(Category::factory()->create(['name' => "Topik {$index}"])), '2026-12-01', $seconds);
    }

    $response = $this->actingAs($user, 'sanctum')->withHeader('Accept-Language', 'en')->getJson(route('api.v1.activity.habits'));

    expect($response->assertOk()->json('data.topics'))->sequence(
        fn ($topic) => $topic->name->toBe('Topik 0')->share->toBe(29)->minutes->toBe(10),
        fn ($topic) => $topic->name->toBe('Topik 1')->share->toBe(24)->minutes->toBe(8),
        fn ($topic) => $topic->name->toBe('Topik 2')->share->toBe(19)->minutes->toBe(7),
        fn ($topic) => $topic->name->toBe('Topik 3')->share->toBe(14)->minutes->toBe(5),
        fn ($topic) => $topic->toBe(['id' => null, 'name' => 'Other', 'minutes' => 5, 'share' => 14, 'is_other' => true]),
    );
});

test('reports also count toward the hour of the day they were sent', function () {
    $this->actingAs(User::factory()->create(), 'sanctum');

    ping(activityTranslation(), ['seconds' => 60])->assertOk();

    $this->getJson(route('api.v1.activity.habits'))
        ->assertJsonPath('data.hours', minutesPerHour([12 => 1]))
        ->assertJsonPath('data.peak_hours', ['start' => 12, 'end' => 14])
        ->assertJsonPath('data.part_of_day', 'afternoon');
});

test('guests have no activity', function () {
    ping(activityTranslation())->assertUnauthorized();

    foreach (['index', 'day', 'week', 'month', 'habits'] as $name) {
        $this->getJson(route("api.v1.activity.{$name}"))->assertUnauthorized();
    }

    $this->deleteJson(route('api.v1.activity.destroy'))->assertUnauthorized();
});

test('reports add up in one row for each day, book, and mode', function () {
    $translation = activityTranslation();
    $user = User::factory()->create();
    $this->actingAs($user, 'sanctum');

    ping($translation, ['chapter_id' => $translation->chapters[0]->id])->assertJsonPath('data.counted_seconds', 30);
    $this->travel(30)->seconds();
    ping($translation, ['chapter_id' => $translation->chapters[1]->id])->assertJsonPath('data.counted_seconds', 30);
    $this->travel(30)->seconds();
    ping($translation, ['mode' => 'listen']);
    $this->travel(1)->days();
    ping($translation);

    $rows = ReadingActivity::query()->orderBy('id')->get();
    expect($rows->map(fn (ReadingActivity $row): array => [$row->activity_date->toDateString(), $row->mode, $row->seconds])->all())->toBe([
        ['2026-12-01', 'read', 60],
        ['2026-12-01', 'listen', 30],
        ['2026-12-02', 'read', 30],
    ])->and($rows[0]->summary_chapter_id)->toBe($translation->chapters[1]->id);
});

test('time is never counted twice, for example on two phones', function () {
    $translation = activityTranslation();
    $this->actingAs(User::factory()->create(), 'sanctum');

    ping($translation);
    ping($translation, ['mode' => 'listen'])->assertJsonPath('data.counted_seconds', 5);
    $this->travel(10)->seconds();
    ping($translation, ['seconds' => 120])->assertJsonPath('data.counted_seconds', 15);
});

test('the day follows the phone', function (array $zone, string $date) {
    // Late evening in Jakarta.
    $this->travelTo(CarbonImmutable::parse('2026-12-01 16:30:00', 'UTC'));
    $this->actingAs(User::factory()->create(), 'sanctum');

    ping(activityTranslation(), $zone)->assertOk();

    expect(ReadingActivity::query()->sole()->activity_date->toDateString())->toBe($date);
})->with([
    'default Jakarta' => [[], '2026-12-01'],
    'Kuala Lumpur by offset' => [['utc_offset' => 480], '2026-12-02'],
    'Jayapura by name' => [['timezone' => 'Asia/Jayapura'], '2026-12-02'],
    'behind UTC' => [['utc_offset' => -300], '2026-12-01'],
]);

test('invalid reports are refused', function (array $data, string $field) {
    $this->actingAs(User::factory()->create(), 'sanctum');

    ping(activityTranslation(), $data)->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    'unknown mode' => [['mode' => 'watch'], 'mode'],
    'nothing to add' => [['seconds' => 0], 'seconds'],
    'too long' => [['seconds' => 121], 'seconds'],
    'foreign chapter' => [['chapter_id' => 999999], 'chapter_id'],
    'impossible offset' => [['utc_offset' => 900], 'utc_offset'],
]);

test('locked books count their preview, but no listening or later chapters', function () {
    $translation = activityTranslation(BookAccessLevel::Premium);
    $this->actingAs(User::factory()->create(), 'sanctum');

    ping($translation, ['chapter_id' => $translation->chapters[0]->id])->assertOk();
    ping($translation, ['chapter_id' => $translation->chapters[1]->id])->assertUnprocessable();
    ping($translation, ['mode' => 'listen'])->assertUnprocessable();
});

test('the history lists the own activity, latest first, with totals of each day', function () {
    $user = User::factory()->create();
    [$first, $second] = [activityTranslation(), activityTranslation()];
    spent($user, $first, '2026-11-30', 60);
    spent($user, $second, '2026-12-01', 100);
    spent($user, $first, '2026-12-01', 20, 'listen');
    spent(User::factory()->create(), $first, '2026-12-01', 999);
    ReadingProgress::query()->create(['user_id' => $user->id, 'summary_translation_id' => $second->id, 'progress_percent' => 40, 'last_read_at' => now()]);

    $response = $this->actingAs($user, 'sanctum')->getJson(route('api.v1.activity.index'))
        ->assertOk()
        ->assertJsonPath('totals', ['2026-11-30' => 60, '2026-12-01' => 120])
        ->assertJsonPath('meta.total', 3);

    $items = collect($response->json('data'));
    expect($items->pluck('date')->all())->toBe(['2026-12-01', '2026-12-01', '2026-11-30'])
        ->and($items->firstWhere('mode', 'listen')['seconds'])->toBe(20)
        ->and($items->firstWhere('book.slug', $second->summary->book->slug)['percent'])->toBe(40);
});

test('books that are no longer published leave the list but stay in the totals', function () {
    $user = User::factory()->create();
    $translation = activityTranslation();
    spent($user, $translation, '2026-12-01', 60);
    $translation->summary->book->update(['status' => BookStatus::Draft]);
    $this->actingAs($user, 'sanctum');

    $this->getJson(route('api.v1.activity.index'))->assertJsonPath('data', []);
    $this->getJson(route('api.v1.activity.week'))->assertJsonPath('data.total_seconds', 60);
});

test('a week compares with the one before', function () {
    $user = User::factory()->create();
    $translation = activityTranslation();
    spent($user, $translation, '2026-11-24', 999);
    spent($user, $translation, '2026-11-25', 60);
    spent($user, $translation, '2026-12-01', 80);
    spent($user, $translation, '2026-12-01', 10, 'listen');
    ReadingStreak::query()->create(['user_id' => $user->id, 'current_days' => 4, 'longest_days' => 4, 'last_activity_on' => '2026-11-30']);
    ReadingProgress::query()->create(['user_id' => $user->id, 'summary_translation_id' => $translation->id, 'progress_percent' => 100, 'completed_at' => now(), 'last_read_at' => now()]);

    $response = $this->actingAs($user, 'sanctum')->getJson(route('api.v1.activity.week'))
        ->assertJsonPath('data.start', '2026-11-25')
        ->assertJsonPath('data.end', '2026-12-01')
        ->assertJsonPath('data.total_seconds', 150)
        ->assertJsonPath('data.previous_total_seconds', 999)
        ->assertJsonPath('data.average_seconds', 21)
        ->assertJsonPath('data.streak_days', 4)
        ->assertJsonPath('data.completed_count', 1)
        ->assertJsonCount(3, 'data.recent');

    expect($response->json('data.days.*.seconds'))->toBe([60, 0, 0, 0, 0, 0, 90]);
});

test('a month has every active day and the books with the most time', function () {
    $user = User::factory()->create();
    [$some, $most] = [activityTranslation(), activityTranslation()];
    spent($user, $some, '2026-11-01', 50);
    spent($user, $most, '2026-11-30', 70);
    spent($user, $most, '2026-10-31', 999);
    spent($user, $some, '2026-12-01', 999);

    $response = $this->actingAs($user, 'sanctum')->getJson(route('api.v1.activity.month', ['month' => '2026-11']))
        ->assertJsonPath('data.days', ['2026-11-01' => 50, '2026-11-30' => 70])
        ->assertJsonPath('data.days_in_month', 30)
        ->assertJsonPath('data.total_seconds', 120)
        ->assertJsonPath('data.active_days', 2);

    expect($response->json('data.top_books.*.slug'))->toBe([$most->summary->book->slug, $some->summary->book->slug]);
});

test('a day lists only its own activity', function () {
    $user = User::factory()->create();
    $translation = activityTranslation();
    spent($user, $translation, '2026-11-30', 60);
    spent($user, $translation, '2026-12-01', 80);

    $this->actingAs($user, 'sanctum')->getJson(route('api.v1.activity.day', ['date' => '2026-11-30']))
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('total_seconds', 60);
});

test('an empty history is valid', function () {
    $this->actingAs(User::factory()->create(), 'sanctum');

    $this->getJson(route('api.v1.activity.index'))->assertOk()->assertJsonPath('data', []);
    $this->getJson(route('api.v1.activity.week'))->assertOk()->assertJsonPath('data.total_seconds', 0);
    $this->getJson(route('api.v1.activity.month'))->assertOk()->assertJsonPath('data.month', '2026-12')->assertJsonPath('data.top_books', []);
});

test('deleting the history keeps progress and the history of others', function () {
    $user = User::factory()->create();
    $translation = activityTranslation();
    spent($user, $translation, '2026-12-01', 60);
    spent(User::factory()->create(), $translation, '2026-12-01', 60);
    ReadingProgress::query()->create(['user_id' => $user->id, 'summary_translation_id' => $translation->id, 'progress_percent' => 40, 'last_read_at' => now()]);

    $this->actingAs($user, 'sanctum')->deleteJson(route('api.v1.activity.destroy'))->assertOk();

    expect(ReadingActivity::query()->count())->toBe(1)->and(ReadingProgress::query()->count())->toBe(1);
});

test('deleting the history also forgets the hours of the day it was read', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    readInHour($user, '2026-12-01 08:00:00', 60);
    readInHour($other, '2026-12-01 08:00:00', 60);

    $this->actingAs($user, 'sanctum')->deleteJson(route('api.v1.activity.destroy'))->assertOk();

    expect(ReadingHour::query()->pluck('user_id')->all())->toBe([$other->id]);
});

test('the query count of the history does not grow with its length', function () {
    $user = User::factory()->create();
    $this->actingAs($user, 'sanctum');
    $count = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('api.v1.activity.index'))->assertOk();

        return count(DB::getQueryLog());
    };
    spent($user, activityTranslation(), '2026-11-30', 60);
    spent($user, activityTranslation(), '2026-11-30', 60);
    $count();
    $baseline = $count();

    foreach (range(1, 6) as $day) {
        spent($user, activityTranslation(), "2026-11-0{$day}", 60);
    }

    expect($count())->toBeLessThanOrEqual($baseline);
});
