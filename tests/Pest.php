<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * Point the RingkasPaham client at a fake host and serve a catalog of `$totalBooks` rows,
 * paginated by the `limit` and `offset` query parameters.
 */
function fakeRingkasPahamCatalog(int $totalBooks, string $coverBaseUrl = 'https://cdn.ringkaspaham.test/covers'): void
{
    config([
        'services.ringkaspaham.url' => 'https://ringkaspaham.test/rest/v1',
        'services.ringkaspaham.anon_key' => 'test-anon-key',
    ]);

    Http::preventStrayRequests();
    Http::fake([
        'ringkaspaham.test/rest/v1/books*' => function (Request $request) use ($totalBooks, $coverBaseUrl) {
            $offset = (int) $request['offset'];
            $limit = (int) $request['limit'];

            $rows = collect(range(1, $totalBooks))
                ->slice($offset, $limit)
                ->map(fn (int $number): array => [
                    'slug' => sprintf('book-%04d', $number),
                    'title' => "Book {$number}",
                    'author' => "Author {$number}",
                    'main_category' => 'Non-Fiksi',
                    'sub_category' => null,
                    'cover_image_url' => "{$coverBaseUrl}/{$number}.jpg",
                    'rating' => 4.5,
                    'rating_count' => 120,
                    'is_featured' => $number === 1,
                    'is_popular' => false,
                    'tags' => ['bisnis', 'produktivitas'],
                    'tier' => 'premium',
                    'created_at' => '2026-01-15T08:30:00+00:00',
                ])
                ->values()
                ->all();

            return Http::response($rows);
        },
    ]);
}
