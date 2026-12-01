<?php

use App\Enums\BookStatus;
use App\Models\Book;
use App\Models\Highlight;
use App\Models\Note;
use App\Models\ReadingPlan;
use App\Models\SummaryChapter;
use App\Models\User;

beforeEach(fn () => $this->withHeader('Accept-Language', 'id'));

test('highlights and notes come together, latest first, with their place', function () {
    $user = User::factory()->create();
    $chapter = SummaryChapter::factory()->create(['position' => 3, 'title' => 'Peta']);
    $book = $chapter->translation->summary->book;

    $this->travelTo(now()->subHour(), fn () => Highlight::query()->create(['user_id' => $user->id, 'summary_chapter_id' => $chapter->id, 'start_offset' => 0, 'end_offset' => 4, 'quote' => 'Kutipan', 'color' => 'green']));
    Note::query()->create(['user_id' => $user->id, 'book_id' => $book->id, 'body' => 'Catatanku', 'source' => 'libbi']);
    Note::query()->create(['user_id' => User::factory()->create()->id, 'book_id' => $book->id, 'body' => 'Rahasia']);

    $this->actingAs($user, 'sanctum')
        ->getJson(route('api.v1.annotations.index'))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.type', 'note')
        ->assertJsonPath('data.0.text', 'Catatanku')
        ->assertJsonPath('data.0.source', 'libbi')
        ->assertJsonPath('data.0.chapter', null)
        ->assertJsonPath('data.1.type', 'highlight')
        ->assertJsonPath('data.1.color', 'green')
        ->assertJsonPath('data.1.book.slug', $book->slug)
        ->assertJsonPath('data.1.chapter.position', 3);
});

test('an answer of Libbi can be kept as a note', function () {
    $book = Book::factory()->create(['status' => BookStatus::Published]);

    $this->actingAs(User::factory()->create(), 'sanctum')
        ->postJson(route('api.v1.notes.store'), ['book_id' => $book->id, 'body' => 'Jawaban', 'source' => 'libbi'])
        ->assertCreated()
        ->assertJsonPath('data.source', 'libbi');

    $this->postJson(route('api.v1.notes.store'), ['book_id' => $book->id, 'body' => 'Jawaban', 'source' => 'admin'])
        ->assertJsonValidationErrors('source');
});

test('a reading plan changes without losing the progress of its books', function () {
    $user = User::factory()->create();
    [$kept, $added] = Book::factory()->count(2)->create(['status' => BookStatus::Published]);
    $plan = ReadingPlan::query()->create(['user_id' => $user->id, 'title' => 'Lama']);
    $plan->books()->attach($kept->id, ['position' => 0, 'completed_at' => now()]);

    $this->actingAs($user, 'sanctum')
        ->patchJson(route('api.v1.reading-plans.update', $plan), ['title' => 'Baru', 'book_ids' => [$added->id, $kept->id]])
        ->assertOk()
        ->assertJsonPath('data.title', 'Baru')
        ->assertJsonPath('data.books.0.slug', $added->slug)
        ->assertJsonPath('data.books.1.is_completed', true);

    $this->actingAs(User::factory()->create(), 'sanctum')
        ->patchJson(route('api.v1.reading-plans.update', $plan), ['title' => 'Curi'])
        ->assertNotFound();
});
