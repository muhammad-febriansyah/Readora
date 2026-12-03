<?php

use App\Enums\BookStatus;
use App\Enums\ContentLocale;
use App\Models\Book;
use App\Models\BookTranslation;
use App\Models\Flashcard;
use App\Models\Highlight;
use App\Models\Playlist;
use App\Models\ReadingPlan;
use App\Models\ReadingProgress;
use App\Models\Summary;
use App\Models\SummaryChapter;
use App\Models\SummaryTranslation;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

function learningBook(): Book
{
    return Book::factory()->create(['status' => BookStatus::Published]);
}

function finishSummary(User $user, ?string $completedAt = null): void
{
    ReadingProgress::query()->create([
        'user_id' => $user->id,
        'summary_translation_id' => SummaryTranslation::factory()->published()->create()->id,
        'progress_percent' => 100,
        'completed_at' => $completedAt ?? now(),
        'last_read_at' => now(),
    ]);
}

test('guests cannot use learning endpoints', function (string $routeName) {
    $this->getJson(route($routeName))->assertUnauthorized();
})->with(['api.v1.flashcards.index', 'api.v1.playlists.index', 'api.v1.reading-plans.index', 'api.v1.leaderboard']);

test('flashcards can be created and are due immediately', function () {
    $this->actingAs(User::factory()->create(), 'sanctum')
        ->postJson(route('api.v1.flashcards.store'), ['front' => 'Apa itu kebiasaan?', 'back' => 'Perilaku berulang'])
        ->assertCreated();

    $this->getJson(route('api.v1.flashcards.index', ['due' => 1]))->assertJsonCount(1, 'data');
});

test('a flashcard can use the quote of the member highlight', function () {
    $user = User::factory()->create();
    $highlight = Highlight::query()->create(['user_id' => $user->id, 'summary_chapter_id' => SummaryChapter::factory()->create()->id, 'start_offset' => 0, 'end_offset' => 5, 'quote' => 'Kutipan']);

    $this->actingAs($user, 'sanctum')
        ->postJson(route('api.v1.flashcards.store'), ['front' => 'Ingat', 'highlight_id' => $highlight->id])
        ->assertCreated()
        ->assertJsonPath('data.back', 'Kutipan');
});

function flashcardFromBook(User $user, Book $book, string $front): Flashcard
{
    $translation = SummaryTranslation::factory()->published()->for(Summary::factory()->for($book))->create();
    $chapter = SummaryChapter::factory()->for($translation, 'translation')->create();
    $highlight = Highlight::query()->create(['user_id' => $user->id, 'summary_chapter_id' => $chapter->id, 'start_offset' => 0, 'end_offset' => 5, 'quote' => 'Kutipan']);

    return Flashcard::query()->create(['user_id' => $user->id, 'highlight_id' => $highlight->id, 'front' => $front, 'back' => 'Kutipan', 'next_review_at' => now()->addMinutes(strlen($front))]);
}

test('flashcards show the published book they came from in the reader language', function () {
    $user = User::factory()->create();
    $book = Book::factory()->create(['status' => BookStatus::Published, 'slug' => 'atomic-habits', 'title' => 'Atomic Habits', 'cover_image_path' => 'covers/atomic.jpg']);
    BookTranslation::factory()->for($book)->create(['locale' => ContentLocale::English, 'title' => 'Atomic Habits (EN)']);
    flashcardFromBook($user, $book, 'A');
    flashcardFromBook($user, Book::factory()->create(['status' => BookStatus::Draft]), 'BB');
    Flashcard::query()->create(['user_id' => $user->id, 'front' => 'CCC', 'back' => 'Ditulis sendiri', 'next_review_at' => now()->addMinutes(3)]);

    $response = $this->actingAs($user, 'sanctum')->withHeader('Accept-Language', 'en')->getJson(route('api.v1.flashcards.index'));

    $response->assertOk()
        ->assertJsonPath('data.0.book', ['id' => $book->id, 'slug' => 'atomic-habits', 'title' => 'Atomic Habits (EN)', 'cover_url' => Storage::disk('public')->url('covers/atomic.jpg')])
        ->assertJsonPath('data.1.book', null)
        ->assertJsonPath('data.2.book', null);
});

test('another member highlight cannot be turned into a flashcard', function () {
    $highlight = Highlight::query()->create(['user_id' => User::factory()->create()->id, 'summary_chapter_id' => SummaryChapter::factory()->create()->id, 'start_offset' => 0, 'end_offset' => 5, 'quote' => 'Rahasia']);

    $this->actingAs(User::factory()->create(), 'sanctum')
        ->postJson(route('api.v1.flashcards.store'), ['front' => 'Curi', 'highlight_id' => $highlight->id])
        ->assertUnprocessable();
});

test('reviewing schedules the next repetition', function (int $rating, int $expectedInterval) {
    $user = User::factory()->create();
    $card = Flashcard::query()->create(['user_id' => $user->id, 'front' => 'A', 'back' => 'B', 'next_review_at' => now()]);

    $this->actingAs($user, 'sanctum')
        ->postJson(route('api.v1.flashcards.review', $card), ['rating' => $rating])
        ->assertOk()
        ->assertJsonPath('data.interval_days', $expectedInterval);
})->with([
    'again' => [0, 0],
    'good' => [2, 1],
    'easy' => [3, 3],
]);

test('forgetting a card resets its repetitions', function () {
    $card = Flashcard::query()->create(['user_id' => User::factory()->create()->id, 'front' => 'A', 'back' => 'B', 'repetitions' => 4, 'interval_days' => 30, 'next_review_at' => now()]);

    $card->review(0);

    expect($card->repetitions)->toBe(0)->and($card->interval_days)->toBe(0)->and($card->ease_percent)->toBe(230);
});

test('intervals grow and stay capped', function () {
    $card = Flashcard::query()->create(['user_id' => User::factory()->create()->id, 'front' => 'A', 'back' => 'B', 'repetitions' => 10, 'interval_days' => 300, 'next_review_at' => now()]);

    $card->review(3);

    expect($card->interval_days)->toBe(365);
});

test('members can manage ordered playlists', function () {
    [$first, $second] = [learningBook(), learningBook()];
    $this->actingAs(User::factory()->create(), 'sanctum');

    $playlistId = $this->postJson(route('api.v1.playlists.store'), ['name' => 'Akhir pekan'])->assertCreated()->json('data.id');
    $this->putJson(route('api.v1.playlists.books', $playlistId), ['book_ids' => [$second->id, $first->id]])->assertOk();

    $this->getJson(route('api.v1.playlists.index'))
        ->assertJsonPath('data.0.books.0.id', $second->id)
        ->assertJsonPath('data.0.books.1.id', $first->id);
});

test('draft books cannot be added to playlists', function () {
    $user = User::factory()->create();
    $playlist = Playlist::query()->create(['user_id' => $user->id, 'name' => 'Daftar']);
    $draft = Book::factory()->create(['status' => BookStatus::Draft]);

    $this->actingAs($user, 'sanctum')
        ->putJson(route('api.v1.playlists.books', $playlist), ['book_ids' => [$draft->id]])
        ->assertUnprocessable();
});

test('members cannot touch another member lists', function () {
    $owner = User::factory()->create();
    $playlist = Playlist::query()->create(['user_id' => $owner->id, 'name' => 'Pribadi']);
    $plan = ReadingPlan::query()->create(['user_id' => $owner->id, 'title' => 'Pribadi']);
    $card = Flashcard::query()->create(['user_id' => $owner->id, 'front' => 'A', 'back' => 'B', 'next_review_at' => now()]);

    $this->actingAs(User::factory()->create(), 'sanctum');
    $this->deleteJson(route('api.v1.playlists.destroy', $playlist))->assertNotFound();
    $this->deleteJson(route('api.v1.reading-plans.destroy', $plan))->assertNotFound();
    $this->postJson(route('api.v1.flashcards.review', $card), ['rating' => 2])->assertNotFound();
});

test('reading plans track completed books', function () {
    $book = learningBook();
    $this->actingAs(User::factory()->create(), 'sanctum');

    $planId = $this->postJson(route('api.v1.reading-plans.store'), ['title' => 'Target bulan ini', 'book_ids' => [$book->id]])
        ->assertCreated()
        ->assertJsonPath('data.completed_count', 0)
        ->json('data.id');

    $this->putJson(route('api.v1.reading-plans.books', [$planId, $book->id]), ['is_completed' => true])->assertOk();

    $this->getJson(route('api.v1.reading-plans.index'))
        ->assertJsonPath('data.0.completed_count', 1)
        ->assertJsonPath('data.0.books.0.is_completed', true);
});

test('books outside a plan cannot be toggled', function () {
    $user = User::factory()->create();
    $plan = ReadingPlan::query()->create(['user_id' => $user->id, 'title' => 'Rencana']);

    $this->actingAs($user, 'sanctum')
        ->putJson(route('api.v1.reading-plans.books', [$plan->id, learningBook()->id]), ['is_completed' => true])
        ->assertNotFound();
});

test('the leaderboard only shows members who opted in', function () {
    $optedIn = User::factory()->create(['name' => 'Publik']);
    $optedIn->forceFill(['show_on_leaderboard' => true])->save();
    $private = User::factory()->create(['name' => 'Privat']);
    finishSummary($optedIn);
    finishSummary($optedIn);
    finishSummary($private);

    $this->actingAs($optedIn, 'sanctum')
        ->getJson(route('api.v1.leaderboard'))
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Publik')
        ->assertJsonPath('data.0.finished_count', 2)
        ->assertJsonPath('data.0.is_me', true)
        ->assertDontSee('Privat')
        ->assertDontSee($optedIn->email);
});

test('the leaderboard shows the photo of each member', function () {
    $user = User::factory()->create(['avatar' => 'avatars/publik.jpg']);
    $user->forceFill(['show_on_leaderboard' => true])->save();
    finishSummary($user);

    $this->actingAs($user, 'sanctum')
        ->getJson(route('api.v1.leaderboard'))
        ->assertOk()
        ->assertJsonPath('data.0.avatar_url', Storage::disk('public')->url('avatars/publik.jpg'));
});

test('a new photo shows on the cached leaderboard at once', function () {
    $user = User::factory()->create();
    $user->forceFill(['show_on_leaderboard' => true])->save();
    finishSummary($user);
    $this->actingAs($user, 'sanctum')->getJson(route('api.v1.leaderboard'))->assertJsonPath('data.0.avatar_url', null);

    $user->forceFill(['avatar' => 'avatars/baru.jpg'])->save();

    $this->getJson(route('api.v1.leaderboard'))->assertJsonPath('data.0.avatar_url', Storage::disk('public')->url('avatars/baru.jpg'));
});

test('the weekly leaderboard ignores older activity', function () {
    $user = User::factory()->create();
    $user->forceFill(['show_on_leaderboard' => true])->save();
    finishSummary($user, now()->subWeeks(2)->toDateTimeString());

    $this->actingAs($user, 'sanctum');
    $this->getJson(route('api.v1.leaderboard', ['period' => 'week']))->assertJsonCount(0, 'data');
    $this->getJson(route('api.v1.leaderboard', ['period' => 'all']))->assertJsonCount(1, 'data');
});

test('members are hidden from the leaderboard by default and can opt in', function () {
    $user = User::factory()->create();

    expect($user->refresh()->show_on_leaderboard)->toBeFalse();

    $this->actingAs($user, 'sanctum')
        ->putJson(route('api.v1.me.leaderboard'), ['show_on_leaderboard' => true])
        ->assertJsonPath('data.show_on_leaderboard', true);
});

test('a member who hides from the cached leaderboard disappears at once', function () {
    $user = User::factory()->create();
    $user->forceFill(['show_on_leaderboard' => true])->save();
    finishSummary($user);
    $this->actingAs($user, 'sanctum')->getJson(route('api.v1.leaderboard'))->assertJsonCount(1, 'data');

    $this->putJson(route('api.v1.me.leaderboard'), ['show_on_leaderboard' => false])->assertOk();

    $this->getJson(route('api.v1.leaderboard'))->assertJsonCount(0, 'data');
});
