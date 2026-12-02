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

test('the highlights of a book come in reading order and only to their owner', function () {
    $user = User::factory()->create();
    $first = SummaryChapter::factory()->create(['position' => 1]);
    $second = SummaryChapter::factory()->create(['position' => 2, 'title' => 'Kedua', 'summary_translation_id' => $first->summary_translation_id]);
    $book = $first->translation->summary->book;
    $mark = fn (User $owner, SummaryChapter $chapter, int $start): Highlight => Highlight::query()->create(['user_id' => $owner->id, 'summary_chapter_id' => $chapter->id, 'start_offset' => $start, 'end_offset' => $start + 3, 'quote' => "q{$start}"]);
    $mark($user, $second, 5);
    $mark($user, $first, 9);
    $mark($user, $first, 2);
    $mark(User::factory()->create(), $first, 0);
    $mark($user, SummaryChapter::factory()->create(), 7);

    $this->getJson(route('api.v1.books.highlights', $book))->assertUnauthorized();

    $this->actingAs($user, 'sanctum')
        ->getJson(route('api.v1.books.highlights', $book))
        ->assertOk()
        ->assertJsonPath('data.*.quote', ['q2', 'q9', 'q5'])
        ->assertJsonPath('data.2.chapter.title', 'Kedua')
        ->assertJsonPath('data.2.chapter.summary_id', $first->translation->summary_id);
});

test('marking the same passage again changes its color and keeps its note', function () {
    $chapter = SummaryChapter::factory()->create(['content' => '<p>Halo dunia membaca</p>']);
    $chapter->translation->update(['status' => 'published']);
    $chapter->translation->summary->book->update(['status' => BookStatus::Published, 'access_level' => 'free']);
    $passage = ['chapter_id' => $chapter->id, 'start_offset' => 0, 'end_offset' => 10];

    $this->actingAs(User::factory()->create(), 'sanctum')
        ->postJson(route('api.v1.highlights.store'), [...$passage, 'note' => 'Ingat'])
        ->assertCreated()
        ->assertJsonPath('data.quote', 'Halo dunia');

    $this->postJson(route('api.v1.highlights.store'), [...$passage, 'color' => 'pink'])
        ->assertJsonPath('data.color', 'pink')
        ->assertJsonPath('data.note', 'Ingat');

    expect(Highlight::query()->count())->toBe(1);
});

test('offsets count characters as the app does, also after emoji and lists', function () {
    $chapter = SummaryChapter::factory()->create(['content' => '<p>Baca 📚 dulu</p><ul><li><p>Satu</p></li><li><p>Dua &amp; tiga</p></li></ul>']);

    // The app relies on this exact text to place highlights. Change both together.
    expect($chapter->plainText())->toBe("Baca 📚 dulu\n\n• Satu\n\n• Dua & tiga");
});
