<?php

use App\Enums\AudioStatus;
use App\Enums\BookAccessLevel;
use App\Enums\BookStatus;
use App\Enums\ContentLocale;
use App\Models\Book;
use App\Models\BookLike;
use App\Models\SavedBook;
use App\Models\Summary;
use App\Models\SummaryAudio;
use App\Models\SummaryTranslation;
use App\Models\User;
use App\Services\Speech\SummaryAudioStorage;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    Storage::fake(SummaryAudioStorage::DISK);
    $this->withHeader('Accept-Language', 'id');
});

/**
 * @return array{Book, Summary, SummaryTranslation}
 */
function draftSummary(): array
{
    $book = Book::factory()->create(['status' => BookStatus::Draft, 'access_level' => BookAccessLevel::Free]);
    $summary = Summary::factory()->for($book)->create();
    $translation = SummaryTranslation::factory()->for($summary)->create(['locale' => ContentLocale::Indonesian]);
    Storage::disk(SummaryAudioStorage::DISK)->put('summary-audio/old.mp3', 'audio');
    SummaryAudio::factory()->for($translation, 'translation')->create(['status' => AudioStatus::Stale, 'file_path' => 'summary-audio/old.mp3', 'duration_seconds' => 60]);

    return [$book, $summary, $translation];
}

test('the preview catalog opens draft summaries with their older audio and keeps progress', function () {
    config(['readora.preview_catalog' => true]);
    [$book, $summary] = draftSummary();
    $this->actingAs(User::factory()->create(), 'sanctum');
    $route = ['book' => $book, 'summary' => $summary];

    $this->getJson(route('api.v1.books.show', $book))->assertJsonPath('data.summaries.0.has_audio', true);
    $url = $this->getJson(route('api.v1.books.summaries.show', $route))->assertOk()->json('data.audio.url');
    $this->get($url)->assertOk();
    $this->putJson(route('api.v1.books.summaries.progress', $route), ['percent' => 30])->assertOk();
    $this->getJson(route('api.v1.library.continue'))->assertJsonPath('data.0.percent', 30);
    $this->getJson(route('api.v1.home'))->assertJsonPath('data.continue.0.percent', 30);
});

test('drafts and older audio stay closed outside the preview catalog', function () {
    [$book, $summary, $translation] = draftSummary();
    $this->actingAs(User::factory()->create(), 'sanctum');
    $route = ['book' => $book, 'summary' => $summary];

    $this->getJson(route('api.v1.books.summaries.show', $route))->assertNotFound();
    $this->putJson(route('api.v1.books.summaries.progress', $route), ['percent' => 30])->assertNotFound();

    $book->update(['status' => BookStatus::Published]);
    $this->getJson(route('api.v1.books.summaries.show', $route))->assertNotFound();

    $translation->update(['status' => 'published']);
    $this->getJson(route('api.v1.books.summaries.show', $route))->assertOk()->assertJsonPath('data.audio', null);
});

test('the reader knows the book and whether it is saved and loved', function () {
    [$book, $summary, $translation] = draftSummary();
    $book->update(['status' => BookStatus::Published]);
    $translation->update(['status' => 'published']);
    $user = User::factory()->create();
    SavedBook::query()->create(['user_id' => $user->id, 'book_id' => $book->id]);
    BookLike::query()->create(['user_id' => User::factory()->create()->id, 'book_id' => $book->id]);

    $this->actingAs($user, 'sanctum')->getJson(route('api.v1.books.summaries.show', ['book' => $book, 'summary' => $summary]))
        ->assertJsonPath('data.book.slug', $book->slug)
        ->assertJsonPath('data.book.is_saved', true)
        ->assertJsonPath('data.book.is_liked', false);
});

test('the streak follows the offset of the phone', function () {
    // Late evening in Jakarta, already tomorrow in Kuala Lumpur.
    $this->travelTo(CarbonImmutable::parse('2026-12-01 16:30:00', 'UTC'));
    [$book, $summary, $translation] = draftSummary();
    $book->update(['status' => BookStatus::Published]);
    $translation->update(['status' => 'published']);
    $this->actingAs(User::factory()->create(), 'sanctum');

    $this->putJson(route('api.v1.books.summaries.progress', ['book' => $book, 'summary' => $summary]), ['percent' => 30, 'utc_offset' => 480])->assertOk();

    $this->getJson(route('api.v1.streak', ['utc_offset' => 480]))->assertJsonPath('data.last_activity_on', '2026-12-02')->assertJsonPath('data.is_done_today', true);
    $this->getJson(route('api.v1.home', ['utc_offset' => 480]))->assertJsonPath('data.streak.is_done_today', true);
});
