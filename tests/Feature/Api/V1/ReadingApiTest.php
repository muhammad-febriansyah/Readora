<?php

use App\Enums\BookAccessLevel;
use App\Enums\BookStatus;
use App\Enums\ContentLocale;
use App\Enums\SummaryReportCategory;
use App\Enums\SummaryReportStatus;
use App\Models\Book;
use App\Models\BookTranslation;
use App\Models\Highlight;
use App\Models\Membership;
use App\Models\Note;
use App\Models\ReadingProgress;
use App\Models\ReadingStreak;
use App\Models\SavedBook;
use App\Models\Summary;
use App\Models\SummaryChapter;
use App\Models\SummaryReport;
use App\Models\SummaryTranslation;
use App\Models\User;

beforeEach(fn () => $this->withHeader('Accept-Language', 'id'));

/**
 * @return array{book: Book, summary: Summary, translation: SummaryTranslation, first: SummaryChapter, second: SummaryChapter}
 */
function readableSummary(BookAccessLevel $access = BookAccessLevel::Premium): array
{
    $book = Book::factory()->create(['status' => BookStatus::Published, 'access_level' => $access]);
    BookTranslation::factory()->for($book)->create(['locale' => ContentLocale::Indonesian]);
    $summary = Summary::factory()->for($book)->create(['duration_minutes' => 5]);
    $translation = SummaryTranslation::factory()->published()->for($summary)->create(['locale' => ContentLocale::Indonesian]);
    $first = SummaryChapter::factory()->for($translation, 'translation')->create(['position' => 1, 'content' => 'Kebiasaan kecil membawa perubahan besar.']);
    $second = SummaryChapter::factory()->for($translation, 'translation')->create(['position' => 2, 'content' => 'Bab berbayar yang terkunci.']);

    return compact('book', 'summary', 'translation', 'first', 'second');
}

function memberUser(): User
{
    $user = User::factory()->create();
    Membership::factory()->for($user)->create();

    return $user;
}

test('guests cannot use reading endpoints', function (string $routeName) {
    $this->getJson(route($routeName))->assertUnauthorized();
})->with(['api.v1.library.continue', 'api.v1.library.completed', 'api.v1.library.saved', 'api.v1.streak', 'api.v1.highlights.index', 'api.v1.notes.index']);

test('members can save progress and continue reading', function () {
    $content = readableSummary();

    $this->actingAs(memberUser(), 'sanctum')
        ->putJson(route('api.v1.books.summaries.progress', [$content['book']->slug, $content['summary']]), [
            'chapter_id' => $content['second']->id,
            'audio_second' => 95,
            'percent' => 40,
        ])
        ->assertOk()
        ->assertJsonPath('data.percent', 40);

    $this->getJson(route('api.v1.library.continue'))
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.audio_second', 95)
        ->assertJsonPath('data.0.book.slug', $content['book']->slug);
});

test('completed summaries leave the continue list', function () {
    $content = readableSummary();

    $this->actingAs(memberUser(), 'sanctum')
        ->putJson(route('api.v1.books.summaries.progress', [$content['book']->slug, $content['summary']]), ['is_completed' => true])
        ->assertJsonPath('data.percent', 100)
        ->assertJsonPath('data.is_completed', true);

    $this->getJson(route('api.v1.library.continue'))->assertJsonCount(0, 'data');
});

test('non members cannot record progress on locked chapters', function () {
    $content = readableSummary();

    $this->actingAs(User::factory()->create(), 'sanctum')
        ->putJson(route('api.v1.books.summaries.progress', [$content['book']->slug, $content['summary']]), ['chapter_id' => $content['second']->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('chapter_id');
});

test('non members can record progress on the preview chapter only', function () {
    $content = readableSummary();
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->putJson(route('api.v1.books.summaries.progress', [$content['book']->slug, $content['summary']]), ['chapter_id' => $content['first']->id, 'percent' => 20])
        ->assertOk();

    $this->putJson(route('api.v1.books.summaries.progress', [$content['book']->slug, $content['summary']]), ['is_completed' => true])
        ->assertUnprocessable();

    expect(ReadingProgress::query()->firstOrFail()->completed_at)->toBeNull();
});

test('chapters from another summary are rejected', function () {
    $content = readableSummary();
    $other = readableSummary();

    $this->actingAs(memberUser(), 'sanctum')
        ->putJson(route('api.v1.books.summaries.progress', [$content['book']->slug, $content['summary']]), ['chapter_id' => $other['first']->id])
        ->assertUnprocessable();
});

test('the streak grows on consecutive days and resets after a gap', function () {
    $content = readableSummary();
    $user = memberUser();
    $url = route('api.v1.books.summaries.progress', [$content['book']->slug, $content['summary']]);
    $this->actingAs($user, 'sanctum');

    $this->travelTo('2026-11-10 10:00:00');
    $this->putJson($url, ['percent' => 10, 'timezone' => 'UTC'])->assertOk();
    $this->putJson($url, ['percent' => 20, 'timezone' => 'UTC'])->assertOk();
    expect(ReadingStreak::query()->firstOrFail()->current_days)->toBe(1);

    $this->travelTo('2026-11-11 10:00:00');
    $this->putJson($url, ['percent' => 30, 'timezone' => 'UTC'])->assertOk();
    $this->getJson(route('api.v1.streak', ['timezone' => 'UTC']))
        ->assertJsonPath('data.current_days', 2)
        ->assertJsonPath('data.is_done_today', true);

    $this->travelTo('2026-11-14 10:00:00');
    $this->getJson(route('api.v1.streak', ['timezone' => 'UTC']))->assertJsonPath('data.current_days', 0);

    $this->putJson($url, ['percent' => 40, 'timezone' => 'UTC'])->assertOk();
    $this->getJson(route('api.v1.streak', ['timezone' => 'UTC']))
        ->assertJsonPath('data.current_days', 1)
        ->assertJsonPath('data.longest_days', 2);
});

test('members can save and remove books once', function () {
    $content = readableSummary();

    $this->actingAs(memberUser(), 'sanctum');
    $this->putJson(route('api.v1.library.saved.store', $content['book']->slug))->assertOk();
    $this->putJson(route('api.v1.library.saved.store', $content['book']->slug))->assertOk();

    expect(SavedBook::query()->count())->toBe(1);
    $this->getJson(route('api.v1.library.saved'))->assertJsonCount(1, 'data');

    $this->deleteJson(route('api.v1.library.saved.destroy', $content['book']->slug))->assertOk();
    expect(SavedBook::query()->count())->toBe(0);
});

test('highlights store the quote from the server text', function () {
    $content = readableSummary();

    $this->actingAs(memberUser(), 'sanctum')
        ->postJson(route('api.v1.highlights.store'), ['chapter_id' => $content['first']->id, 'start_offset' => 0, 'end_offset' => 9, 'color' => 'green'])
        ->assertCreated()
        ->assertJsonPath('data.quote', 'Kebiasaan');
});

test('highlights cannot read locked text', function () {
    $content = readableSummary();

    $this->actingAs(User::factory()->create(), 'sanctum')
        ->postJson(route('api.v1.highlights.store'), ['chapter_id' => $content['second']->id, 'start_offset' => 0, 'end_offset' => 10])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('chapter_id');

    expect(Highlight::query()->count())->toBe(0);
});

test('highlight ranges must stay inside the chapter', function () {
    $content = readableSummary();

    $this->actingAs(memberUser(), 'sanctum')
        ->postJson(route('api.v1.highlights.store'), ['chapter_id' => $content['first']->id, 'start_offset' => 0, 'end_offset' => 9999])
        ->assertUnprocessable();
});

test('members cannot change another member annotations', function () {
    $content = readableSummary();
    $owner = memberUser();
    $highlight = Highlight::query()->create(['user_id' => $owner->id, 'summary_chapter_id' => $content['first']->id, 'start_offset' => 0, 'end_offset' => 5, 'quote' => 'Kebia']);
    $note = Note::query()->create(['user_id' => $owner->id, 'book_id' => $content['book']->id, 'body' => 'Catatan pribadi']);

    $this->actingAs(memberUser(), 'sanctum');
    $this->patchJson(route('api.v1.highlights.update', $highlight), ['note' => 'Diubah'])->assertNotFound();
    $this->deleteJson(route('api.v1.highlights.destroy', $highlight))->assertNotFound();
    $this->patchJson(route('api.v1.notes.update', $note), ['body' => 'Diubah'])->assertNotFound();
    $this->deleteJson(route('api.v1.notes.destroy', $note))->assertNotFound();
    $this->getJson(route('api.v1.notes.index'))->assertJsonCount(0, 'data');

    expect($note->refresh()->body)->toBe('Catatan pribadi');
});

test('members can write, update, and delete notes', function () {
    $content = readableSummary();

    $this->actingAs(memberUser(), 'sanctum');
    $noteId = $this->postJson(route('api.v1.notes.store'), ['chapter_id' => $content['first']->id, 'body' => 'Catatan satu'])
        ->assertCreated()
        ->assertJsonPath('data.book_id', $content['book']->id)
        ->json('data.id');

    $this->patchJson(route('api.v1.notes.update', $noteId), ['body' => 'Catatan dua'])->assertJsonPath('data.body', 'Catatan dua');
    $this->deleteJson(route('api.v1.notes.destroy', $noteId))->assertOk();

    expect(Note::query()->count())->toBe(0);
});

test('readers can report a mistake in the summary version they read', function () {
    $content = readableSummary(BookAccessLevel::Free);
    $reader = User::factory()->create();

    $this->actingAs($reader, 'sanctum')
        ->postJson(route('api.v1.books.summaries.reports.store', [$content['book']->slug, $content['summary']]), [
            'category' => 'typo',
            'chapter_id' => $content['second']->id,
            'message' => '  Ada salah ketik di paragraf kedua.  ',
        ])
        ->assertCreated()
        ->assertJsonPath('message', 'Laporan diterima. Terima kasih sudah membantu.');

    $report = SummaryReport::query()->sole();

    expect($report->summary_translation_id)->toBe($content['translation']->id)
        ->and($report->summary_chapter_id)->toBe($content['second']->id)
        ->and($report->user_id)->toBe($reader->id)
        ->and($report->category)->toBe(SummaryReportCategory::Typo)
        ->and($report->message)->toBe('Ada salah ketik di paragraf kedua.')
        ->and($report->status)->toBe(SummaryReportStatus::Open);
});

test('repeating the same open summary report does not create duplicates', function () {
    $content = readableSummary();
    $this->actingAs(User::factory()->create(), 'sanctum');
    $url = route('api.v1.books.summaries.reports.store', [$content['book']->slug, $content['summary']]);

    $this->postJson($url, ['category' => 'audio'])->assertCreated();
    $this->postJson($url, ['category' => 'audio'])->assertOk();

    expect(SummaryReport::query()->count())->toBe(1);
});

test('summary reports are validated', function (array $payload, string $field, string $message) {
    $content = readableSummary();
    $otherChapter = readableSummary()['first'];

    $payload = array_map(fn (mixed $value) => $value === 'other-chapter' ? $otherChapter->id : $value, $payload);

    $this->actingAs(User::factory()->create(), 'sanctum')
        ->postJson(route('api.v1.books.summaries.reports.store', [$content['book']->slug, $content['summary']]), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$field => $message]);
})->with([
    'missing category' => [[], 'category', 'Kolom kategori wajib diisi.'],
    'unknown category' => [['category' => 'hoax'], 'category', 'Pilih kategori laporan yang tersedia.'],
    'other needs a message' => [['category' => 'other'], 'message', 'Tulis pesan untuk laporan kategori Lainnya.'],
    'chapter from another summary' => [['category' => 'typo', 'chapter_id' => 'other-chapter'], 'chapter_id', 'Bab tidak ditemukan di ringkasan ini.'],
]);

test('summary reports need a signed in reader and a published version', function () {
    $content = readableSummary();
    $url = route('api.v1.books.summaries.reports.store', [$content['book']->slug, $content['summary']]);

    $this->postJson($url, ['category' => 'typo'])->assertUnauthorized();

    $this->actingAs(User::factory()->create(), 'sanctum')
        ->withHeader('Accept-Language', 'en')
        ->postJson($url, ['category' => 'typo'])
        ->assertNotFound();

    expect(SummaryReport::query()->count())->toBe(0);
});

test('rich chapters are served with a plain text version that highlight offsets refer to', function () {
    $content = readableSummary(BookAccessLevel::Free);
    $content['first']->update(['content' => '<p>Kebiasaan <strong>kecil</strong> &amp; konsisten.</p><p>Paragraf dua.</p>']);

    $this->getJson(route('api.v1.books.summaries.show', [$content['book']->slug, $content['summary']]))
        ->assertOk()
        ->assertJsonPath('data.chapters.0.content', '<p>Kebiasaan <strong>kecil</strong> &amp; konsisten.</p><p>Paragraf dua.</p>')
        ->assertJsonPath('data.chapters.0.content_text', "Kebiasaan kecil & konsisten.\n\nParagraf dua.");

    $this->actingAs(User::factory()->create(), 'sanctum')
        ->postJson(route('api.v1.highlights.store'), ['chapter_id' => $content['first']->id, 'start_offset' => 10, 'end_offset' => 27])
        ->assertCreated()
        ->assertJsonPath('data.quote', 'kecil & konsisten');
});

test('completed summaries are listed latest first without other members or unfinished ones', function () {
    [$older, $newer, $unfinished] = [readableSummary(), readableSummary(), readableSummary()];
    $user = memberUser();

    foreach ([[$older, now()->subDay()], [$newer, now()], [$unfinished, null]] as [$content, $completedAt]) {
        ReadingProgress::query()->create(['user_id' => $user->id, 'summary_translation_id' => $content['translation']->id, 'completed_at' => $completedAt, 'last_read_at' => now()]);
    }

    ReadingProgress::query()->create(['user_id' => memberUser()->id, 'summary_translation_id' => $unfinished['translation']->id, 'completed_at' => now(), 'last_read_at' => now()]);

    $this->actingAs($user, 'sanctum')
        ->getJson(route('api.v1.library.completed'))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.book.slug', $newer['book']->slug)
        ->assertJsonPath('data.1.book.slug', $older['book']->slug)
        ->assertJsonPath('data.0.is_completed', true)
        ->assertJsonPath('meta.total', 2);
});

test('completed summaries of unpublished books are not listed', function () {
    $content = readableSummary();
    $user = memberUser();
    ReadingProgress::query()->create(['user_id' => $user->id, 'summary_translation_id' => $content['translation']->id, 'completed_at' => now(), 'last_read_at' => now()]);
    $content['book']->update(['status' => BookStatus::Draft]);

    $this->actingAs($user, 'sanctum')->getJson(route('api.v1.library.completed'))->assertOk()->assertJsonCount(0, 'data');
});

test('book and summary details include the reader own saved state and progress', function () {
    $content = readableSummary();
    $reader = memberUser();
    SavedBook::query()->create(['user_id' => $reader->id, 'book_id' => $content['book']->id]);
    ReadingProgress::query()->create(['user_id' => $reader->id, 'summary_translation_id' => $content['translation']->id, 'summary_chapter_id' => $content['second']->id, 'last_audio_second' => 95, 'progress_percent' => 40, 'last_read_at' => now()]);

    $this->actingAs($reader, 'sanctum')
        ->getJson(route('api.v1.books.show', $content['book']->slug))
        ->assertJsonPath('data.is_saved', true)
        ->assertJsonPath('data.summaries.0.progress.percent', 40);

    $this->getJson(route('api.v1.books.summaries.show', [$content['book']->slug, $content['summary']]))
        ->assertJsonPath('data.progress.chapter_id', $content['second']->id)
        ->assertJsonPath('data.progress.audio_second', 95)
        ->assertJsonPath('data.progress.is_completed', false);
});

test('book and summary details never show the saved state or progress of someone else', function (?Closure $reader) {
    $content = readableSummary();
    $owner = memberUser();
    SavedBook::query()->create(['user_id' => $owner->id, 'book_id' => $content['book']->id]);
    ReadingProgress::query()->create(['user_id' => $owner->id, 'summary_translation_id' => $content['translation']->id, 'progress_percent' => 40, 'last_read_at' => now()]);

    if ($reader !== null) {
        $this->actingAs($reader(), 'sanctum');
    }

    $this->getJson(route('api.v1.books.show', $content['book']->slug))
        ->assertOk()
        ->assertJsonPath('data.is_saved', false)
        ->assertJsonPath('data.summaries.0.progress', null);

    $this->getJson(route('api.v1.books.summaries.show', [$content['book']->slug, $content['summary']]))
        ->assertOk()
        ->assertJsonPath('data.progress', null);
})->with([
    'guest' => [null],
    'another member' => [fn (): User => memberUser()],
]);
