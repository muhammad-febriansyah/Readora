<?php

use App\Jobs\SyncRingkasPahamBooks;
use App\Models\Book;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;

it('dispatches the sync job to the queue by default', function () {
    Queue::fake([SyncRingkasPahamBooks::class]);

    $this->artisan('ringkaspaham:sync-books')->assertSuccessful();

    Queue::assertPushed(SyncRingkasPahamBooks::class);
    expect(Book::count())->toBe(0);
});

it('syncs immediately and prints a summary with the sync option', function () {
    $this->freezeTime();
    Sleep::fake();
    fakeRingkasPahamCatalog(228);

    $this->artisan('ringkaspaham:sync-books', ['--sync' => true])
        ->expectsTable(['Fetched', 'Upserted', 'Skipped', 'Pages', 'Duration (s)'], [[228, 228, 0, 3, 0]])
        ->assertSuccessful();

    expect(Book::count())->toBe(228);
});

it('downloads covers after an immediate sync', function () {
    Sleep::fake();
    Storage::fake('public');
    fakeRingkasPahamCatalog(1, 'https://ringkaspaham.test/storage/v1/object/public/covers');
    Http::fake(['ringkaspaham.test/storage/*' => Http::response(UploadedFile::fake()->image('cover.png')->getContent())]);

    $this->artisan('ringkaspaham:sync-books', ['--sync' => true])->assertSuccessful();

    Storage::disk('public')->assertExists(Book::firstWhere('slug', 'book-0001')->cover_image_path);
});

it('reports a failure when the cover catalog cannot be fetched', function () {
    config(['services.ringkaspaham.anon_key' => null]);

    $this->artisan('ringkaspaham:sync-covers')
        ->expectsOutputToContain('RINGKASPAHAM_ANON_KEY')
        ->assertFailed();
});

it('does not download covers when the sync is only queued', function () {
    Queue::fake([SyncRingkasPahamBooks::class]);
    Http::preventStrayRequests();
    Http::fake();
    $book = Book::factory()->create();

    $this->artisan('ringkaspaham:sync-books')->assertSuccessful();

    expect($book->refresh()->cover_image_path)->toBeNull();
    Http::assertNothingSent();
});

it('fails when the anon key is not configured', function () {
    config(['services.ringkaspaham.anon_key' => null]);

    $this->artisan('ringkaspaham:sync-books', ['--sync' => true])
        ->expectsOutputToContain('RINGKASPAHAM_ANON_KEY')
        ->assertFailed();
});
