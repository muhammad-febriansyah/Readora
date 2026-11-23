<?php

use App\Actions\Books\DownloadBookCoversAction;
use App\Models\Book;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;

const TRUSTED_COVER_URL = 'https://ringkaspaham.test/storage/v1/object/public/media/covers/atomic.png';

function configureCoverDownloads(): void
{
    config([
        'services.ringkaspaham.url' => 'https://ringkaspaham.test/rest/v1',
        'services.ringkaspaham.anon_key' => 'test-anon-key',
    ]);

    Sleep::fake();
    Storage::fake('public');
    Http::preventStrayRequests();
}

function fakeCoverImage(string $name = 'cover.png'): string
{
    return UploadedFile::fake()->image($name, 20, 30)->getContent();
}

/**
 * @param  array<string, string|null>  $coverUrlsBySlug
 */
function fakeCoverSource(array $coverUrlsBySlug, mixed $coverResponse = null): void
{
    Http::fake([
        'ringkaspaham.test/rest/v1/books*' => Http::response(
            collect($coverUrlsBySlug)
                ->map(fn (?string $url, string $slug): array => ['slug' => $slug, 'cover_image_url' => $url])
                ->values()
                ->all(),
        ),
        'ringkaspaham.test/storage/*' => $coverResponse ?? Http::response(fakeCoverImage()),
    ]);
}

it('stores a cover locally and exposes its local url', function () {
    configureCoverDownloads();
    fakeCoverSource(['atomic-habits' => TRUSTED_COVER_URL]);
    $book = Book::factory()->create(['slug' => 'atomic-habits']);

    $summary = app(DownloadBookCoversAction::class)->handle();

    $book->refresh();
    expect($summary)->pending->toBe(1)->downloaded->toBe(1)->failed->toBe(0);
    expect($book->cover_image_path)->toStartWith('covers/atomic-habits-')->toEndWith('.png');
    expect($book->cover_url)->toBe(Storage::disk('public')->url($book->cover_image_path));
    Storage::disk('public')->assertExists($book->cover_image_path);
    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/rest/v1/books')
        && $request['select'] === 'slug,cover_image_url'
        && $request['published'] === 'eq.true');
});

it('does not download a cover that is already stored', function () {
    configureCoverDownloads();
    fakeCoverSource(['atomic-habits' => TRUSTED_COVER_URL]);
    Book::factory()->create(['slug' => 'atomic-habits']);
    app(DownloadBookCoversAction::class)->handle();

    $summary = app(DownloadBookCoversAction::class)->handle();

    expect($summary)->pending->toBe(0)->downloaded->toBe(0);
    expect(Http::recorded(fn (Request $request): bool => str_contains($request->url(), '/storage/')))->toHaveCount(1);
});

it('replaces the local file when the upstream cover changes', function () {
    configureCoverDownloads();
    $coverUrl = TRUSTED_COVER_URL;
    Http::fake([
        'ringkaspaham.test/rest/v1/books*' => function () use (&$coverUrl) {
            return Http::response([['slug' => 'atomic-habits', 'cover_image_url' => $coverUrl]]);
        },
        'ringkaspaham.test/storage/*' => Http::response(fakeCoverImage()),
    ]);
    $book = Book::factory()->create(['slug' => 'atomic-habits']);
    app(DownloadBookCoversAction::class)->handle();
    $previousPath = $book->refresh()->cover_image_path;
    $coverUrl = 'https://ringkaspaham.test/storage/v1/object/public/media/covers/atomic-v2.png';

    app(DownloadBookCoversAction::class)->handle();

    $book->refresh();
    expect($book->cover_image_path)->not->toBe($previousPath);
    Storage::disk('public')->assertExists($book->cover_image_path);
    Storage::disk('public')->assertMissing($previousPath);
});

it('rejects a response that is not a raster image and keeps the book pending', function (string $body) {
    configureCoverDownloads();
    fakeCoverSource(['atomic-habits' => TRUSTED_COVER_URL], Http::response($body, headers: ['Content-Type' => 'image/png']));
    $book = Book::factory()->create(['slug' => 'atomic-habits']);

    $summary = app(DownloadBookCoversAction::class)->handle();

    expect($summary)->downloaded->toBe(0)->failed->toBe(1);
    expect($book->refresh())->cover_image_path->toBeNull()->cover_url->toBeNull();
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
    expect(app(DownloadBookCoversAction::class)->handle())->pending->toBe(1);
})->with([
    'html' => '<html><script>alert(1)</script></html>',
    'svg' => '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
    'empty' => '',
]);

it('keeps a book pending when the cover request fails', function (Closure $failure) {
    configureCoverDownloads();
    fakeCoverSource(['atomic-habits' => TRUSTED_COVER_URL], $failure());
    $book = Book::factory()->create(['slug' => 'atomic-habits']);

    $summary = app(DownloadBookCoversAction::class)->handle();

    expect($summary)->failed->toBe(1);
    expect($book->refresh()->cover_image_path)->toBeNull();
})->with([
    'server error' => fn () => fn () => Http::response(status: 500),
    'connection error' => fn () => fn () => Http::failedConnection(),
]);

it('never requests a cover outside the configured public storage', function (string $url) {
    configureCoverDownloads();
    fakeCoverSource(['atomic-habits' => $url]);
    $book = Book::factory()->create(['slug' => 'atomic-habits']);

    $summary = app(DownloadBookCoversAction::class)->handle();

    expect($summary)->failed->toBe(1);
    expect($book->refresh()->cover_image_path)->toBeNull();
    Http::assertSentCount(1);
})->with([
    'other host' => 'https://evil.test/storage/v1/object/public/media/cover.png',
    'internal address' => 'https://169.254.169.254/storage/v1/object/public/cover.png',
    'plain http' => 'http://ringkaspaham.test/storage/v1/object/public/media/cover.png',
    'other path' => 'https://ringkaspaham.test/rest/v1/books',
    'path traversal' => 'https://ringkaspaham.test/storage/v1/object/public/../../rest/v1/books',
]);

it('ignores upstream books without a cover', function () {
    configureCoverDownloads();
    fakeCoverSource(['atomic-habits' => null]);
    Book::factory()->create(['slug' => 'atomic-habits']);

    $summary = app(DownloadBookCoversAction::class)->handle();

    expect($summary)->pending->toBe(0);
    Http::assertSentCount(1);
});

it('ignores upstream covers for books that are not stored locally', function () {
    configureCoverDownloads();
    fakeCoverSource(['not-stored-locally' => TRUSTED_COVER_URL]);

    $summary = app(DownloadBookCoversAction::class)->handle();

    expect($summary)->pending->toBe(0);
    Http::assertSentCount(1);
});
