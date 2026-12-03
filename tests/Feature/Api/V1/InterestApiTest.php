<?php

use App\Enums\BookStatus;
use App\Enums\ContentLocale;
use App\Models\Book;
use App\Models\Category;
use App\Models\ReadingProgress;
use App\Models\Summary;
use App\Models\SummaryTranslation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(fn () => $this->withHeader('Accept-Language', 'id'));

function recommendableBook(Category $category, int $ratingCount, ContentLocale $locale = ContentLocale::Indonesian, BookStatus $status = BookStatus::Published): Book
{
    $book = Book::factory()->for($category)->create(['status' => $status, 'rating_count' => $ratingCount, 'is_popular' => false]);
    SummaryTranslation::factory()->published()->for(Summary::factory()->for($book))->create(['locale' => $locale]);

    return $book;
}

function finishBook(User $user, Book $book): void
{
    ReadingProgress::query()->create([
        'user_id' => $user->id,
        'summary_translation_id' => $book->summaryTranslations()->firstOrFail()->id,
        'progress_percent' => 100,
        'completed_at' => now(),
        'last_read_at' => now(),
    ]);
}

test('guests cannot use interests or recommendations', function () {
    $this->getJson(route('api.v1.me.interests.index'))->assertUnauthorized();
    $this->putJson(route('api.v1.me.interests.update'), ['category_ids' => []])->assertUnauthorized();
    $this->getJson(route('api.v1.me.recommendations'))->assertUnauthorized();
});

test('members can choose, replace, and clear their interests', function () {
    [$first, $second, $third] = Category::factory()->count(3)->create();
    $user = User::factory()->create();
    $this->actingAs($user, 'sanctum');

    $this->putJson(route('api.v1.me.interests.update'), ['category_ids' => [$second->id, $first->id]])
        ->assertOk()
        ->assertExactJson(['data' => [$first->id, $second->id]]);

    $this->putJson(route('api.v1.me.interests.update'), ['category_ids' => [$third->id]])->assertOk();
    $this->getJson(route('api.v1.me.interests.index'))->assertExactJson(['data' => [$third->id]]);

    $this->putJson(route('api.v1.me.interests.update'), ['category_ids' => []])->assertOk();
    expect($user->interests()->count())->toBe(0);
});

test('interests of another member stay untouched', function () {
    $category = Category::factory()->create();
    $other = User::factory()->create();
    $other->interests()->attach($category);

    $this->actingAs(User::factory()->create(), 'sanctum')
        ->putJson(route('api.v1.me.interests.update'), ['category_ids' => []])
        ->assertOk();

    expect($other->interests()->count())->toBe(1);
});

test('interests are validated', function (array $payload, string $field) {
    $this->actingAs(User::factory()->create(), 'sanctum')
        ->putJson(route('api.v1.me.interests.update'), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'missing list' => [[], 'category_ids'],
    'not a list' => [['category_ids' => 'bisnis'], 'category_ids'],
    'unknown category' => [['category_ids' => [999999]], 'category_ids.0'],
    'too many' => [['category_ids' => range(1, 21)], 'category_ids'],
]);

test('the same interest cannot be sent twice', function () {
    $category = Category::factory()->create();

    $this->actingAs(User::factory()->create(), 'sanctum')
        ->putJson(route('api.v1.me.interests.update'), ['category_ids' => [$category->id, $category->id]])
        ->assertUnprocessable();
});

test('recommendations take turns between interests before popular books from elsewhere', function () {
    [$business, $psychology, $history] = Category::factory()->count(3)->create();
    $business1 = recommendableBook($business, 90);
    $business2 = recommendableBook($business, 80);
    $psychology1 = recommendableBook($psychology, 10);
    $elsewhere = recommendableBook($history, 999);
    $user = User::factory()->create();
    $user->interests()->attach([$business->id, $psychology->id]);

    $response = $this->actingAs($user, 'sanctum')->getJson(route('api.v1.me.recommendations'))
        ->assertOk()
        ->assertJsonPath('is_personalized', true);

    expect($response->json('data.*.slug'))->toBe([$business1->slug, $psychology1->slug, $business2->slug, $elsewhere->slug]);
});

test('members without interests get popular books', function () {
    $category = Category::factory()->create();
    $less = recommendableBook($category, 10);
    $more = recommendableBook($category, 20);

    $response = $this->actingAs(User::factory()->create(), 'sanctum')->getJson(route('api.v1.me.recommendations'))
        ->assertJsonPath('is_personalized', false);

    expect($response->json('data.*.slug'))->toBe([$more->slug, $less->slug]);
});

test('recommendations leave out finished, unpublished, and unreadable books', function () {
    $category = Category::factory()->create();
    $user = User::factory()->create();
    $user->interests()->attach($category);
    $readable = recommendableBook($category, 1);
    finishBook($user, recommendableBook($category, 50));
    finishBook(User::factory()->create(), $readable);
    recommendableBook($category, 60, status: BookStatus::Draft);
    recommendableBook($category, 70, ContentLocale::English);

    $response = $this->actingAs($user, 'sanctum')->getJson(route('api.v1.me.recommendations'));

    expect($response->json('data.*.slug'))->toBe([$readable->slug]);
});

test('recommendations are capped and their query count does not grow', function () {
    $category = Category::factory()->create();
    $user = User::factory()->create();
    $user->interests()->attach($category);
    recommendableBook($category, 1);
    recommendableBook($category, 2);
    $this->actingAs($user, 'sanctum');
    $this->getJson(route('api.v1.me.recommendations'));

    DB::enableQueryLog();
    $this->getJson(route('api.v1.me.recommendations'))->assertJsonCount(2, 'data');
    $baseline = count(DB::getQueryLog());

    foreach (range(3, 25) as $ratingCount) {
        recommendableBook($category, $ratingCount);
    }

    DB::flushQueryLog();
    $this->getJson(route('api.v1.me.recommendations'))->assertJsonCount(20, 'data');

    expect(count(DB::getQueryLog()))->toBeLessThanOrEqual($baseline);
    DB::disableQueryLog();
});

test('the interest preview takes turns between the chosen categories', function () {
    $growth = Category::factory()->create();
    $business = Category::factory()->create();
    $growthTop = recommendableBook($growth, 90);
    $growthNext = recommendableBook($growth, 80);
    recommendableBook($growth, 70);
    $businessTop = recommendableBook($business, 10);
    recommendableBook(Category::factory()->create(), 999);
    recommendableBook($business, 999, status: BookStatus::Draft);

    $response = $this->actingAs(User::factory()->create(), 'sanctum')
        ->getJson(route('api.v1.me.interests.preview', ['category_ids' => [$growth->id, $business->id]]))
        ->assertOk();

    expect(array_slice(array_column($response->json('data'), 'slug'), 0, 3))
        ->toBe([$growthTop->slug, $businessTop->slug, $growthNext->slug])
        ->and($response->json('data'))->toHaveCount(4);
});

test('the interest preview needs categories and a session', function () {
    $this->getJson(route('api.v1.me.interests.preview', ['category_ids' => [1]]))->assertUnauthorized();

    $this->actingAs(User::factory()->create(), 'sanctum')
        ->getJson(route('api.v1.me.interests.preview'))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('category_ids');
});
