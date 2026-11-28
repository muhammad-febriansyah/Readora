<?php

use App\Enums\AudioStatus;
use App\Enums\BookStatus;
use App\Enums\ContentLocale;
use App\Enums\SettingGroup;
use App\Enums\SummaryStatus;
use App\Models\Book;
use App\Models\BookTranslation;
use App\Models\Summary;
use App\Models\SummaryAudio;
use App\Models\SummaryChapter;
use App\Models\SummaryTranslation;
use App\Models\User;
use App\Repositories\SettingRepository;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array{0: Book, 1: Summary}
 */
function bookWithSummary(int $minutes = 5): array
{
    $book = Book::factory()->create();
    BookTranslation::factory()->for($book)->create(['locale' => ContentLocale::Indonesian, 'title' => 'Kebiasaan Atomik']);

    return [$book, Summary::factory()->for($book)->create(['duration_minutes' => $minutes])];
}

/**
 * @return array<string, mixed>
 */
function validSummaryPayload(array $overrides = []): array
{
    return [
        'status' => 'draft',
        'chapters' => [
            ['title' => 'Bab pertama', 'content' => 'Satu dua tiga'],
            ['title' => 'Bab kedua', 'content' => "Empat\nlima"],
        ],
        ...$overrides,
    ];
}

it('forbids regular users from managing summaries', function () {
    [$book, $summary] = bookWithSummary();
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('admin.books.summaries.store', $book), ['duration_minutes' => 3])->assertForbidden();
    $this->actingAs($user)->get(route('admin.books.summaries.translations.edit', [$book, $summary, 'id']))->assertForbidden();
    $this->actingAs($user)->put(route('admin.books.summaries.translations.update', [$book, $summary, 'id']), validSummaryPayload())->assertForbidden();
});

it('adds a duration to a book', function () {
    $book = Book::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.books.summaries.store', $book), ['duration_minutes' => 10])
        ->assertRedirect(route('admin.books.edit', $book));

    expect($book->summaries()->value('duration_minutes'))->toBe(10);
});

it('rejects a duplicate or out of range duration', function (int $minutes) {
    [$book] = bookWithSummary(5);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.books.summaries.store', $book), ['duration_minutes' => $minutes])
        ->assertSessionHasErrors('duration_minutes');
})->with([5, 0, 121]);

it('allows the same duration on different books', function () {
    bookWithSummary(5);
    $otherBook = Book::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.books.summaries.store', $otherBook), ['duration_minutes' => 5])
        ->assertSessionHasNoErrors();
});

it('shows the summary matrix on the book edit page', function () {
    [$book, $summary] = bookWithSummary(5);
    $translation = SummaryTranslation::factory()->for($summary)->create(['word_count' => 42]);
    SummaryAudio::factory()->ready()->for($translation, 'translation')->create();

    $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.books.edit', $book));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/books/edit')
        ->where('summaries.0.duration_minutes', 5)
        ->where('summaries.0.translations.id.word_count', 42)
        ->where('summaries.0.translations.id.audio_status', 'ready'));
});

it('opens an empty editor for a language without a summary yet', function () {
    [$book, $summary] = bookWithSummary();

    $response = $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.books.summaries.translations.edit', [$book, $summary, 'id']));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/summaries/edit')
        ->where('translation.exists', false)
        ->where('savedChapters', [])
        ->where('wordsPerMinute', 150));
    expect(SummaryTranslation::count())->toBe(0);
});

it('returns not found for a language the book does not have', function () {
    [$book, $summary] = bookWithSummary();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.books.summaries.translations.edit', [$book, $summary, 'en']))->assertNotFound();
    $this->actingAs($admin)->put(route('admin.books.summaries.translations.update', [$book, $summary, 'en']), validSummaryPayload())->assertNotFound();
    $this->actingAs($admin)->get("/admin/books/{$book->id}/summaries/{$summary->id}/fr")->assertNotFound();
});

it('returns not found for a summary of another book', function () {
    [$book] = bookWithSummary();
    [, $otherSummary] = bookWithSummary();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.books.summaries.translations.edit', [$book, $otherSummary, 'id']))
        ->assertNotFound();
});

it('saves chapters in order and counts words', function () {
    [$book, $summary] = bookWithSummary();

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.books.summaries.translations.update', [$book, $summary, 'id']), validSummaryPayload())
        ->assertRedirect(route('admin.books.summaries.translations.edit', [$book, $summary, 'id']));

    $translation = $summary->translations()->first();
    expect($translation)
        ->status->toBe(SummaryStatus::Draft)
        ->word_count->toBe(5)
        ->published_at->toBeNull();
    expect($translation->chapters->pluck('title')->all())->toBe(['Bab pertama', 'Bab kedua']);
    expect($translation->chapters->pluck('position')->all())->toBe([1, 2]);
});

it('replaces old chapters when saving again', function () {
    [$book, $summary] = bookWithSummary();
    $translation = SummaryTranslation::factory()->for($summary)->create();
    $oldChapter = SummaryChapter::factory()->for($translation, 'translation')->create();

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.books.summaries.translations.update', [$book, $summary, 'id']), validSummaryPayload());

    $this->assertModelMissing($oldChapter);
    expect($translation->chapters()->count())->toBe(2);
});

it('rejects a summary without complete chapters', function (array $chapters, string $errorField) {
    [$book, $summary] = bookWithSummary();

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.books.summaries.translations.update', [$book, $summary, 'id']), validSummaryPayload(['chapters' => $chapters]))
        ->assertSessionHasErrors($errorField);
})->with([
    'no chapters' => [[], 'chapters'],
    'missing title' => [[['title' => '', 'content' => 'Isi']], 'chapters.0.title'],
    'missing content' => [[['title' => 'Judul', 'content' => '']], 'chapters.0.content'],
]);

it('publishes text only while voice generation is disabled', function () {
    [$book, $summary] = bookWithSummary();

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.books.summaries.translations.update', [$book, $summary, 'id']), validSummaryPayload(['status' => 'published']))
        ->assertSessionHasNoErrors();

    expect($summary->translations()->first())
        ->status->toBe(SummaryStatus::Published)
        ->published_at->not->toBeNull();
});

it('requires ready audio to publish when voice generation is enabled', function () {
    app(SettingRepository::class)->save(SettingGroup::Ai, ['voice_enabled' => true]);
    [$book, $summary] = bookWithSummary();
    $admin = User::factory()->admin()->create();
    $url = route('admin.books.summaries.translations.update', [$book, $summary, 'id']);

    $this->actingAs($admin)->put($url, validSummaryPayload(['status' => 'published']))->assertSessionHasErrors('status');
    expect(SummaryTranslation::count())->toBe(0);

    $translation = SummaryTranslation::factory()->for($summary)->create();
    SummaryAudio::factory()->ready()->for($translation, 'translation')->create([
        'content_hash' => SummaryTranslation::hashChapters(validSummaryPayload()['chapters']),
    ]);

    $this->actingAs($admin)->put($url, validSummaryPayload(['status' => 'published']))->assertSessionHasNoErrors();
    expect($translation->refresh()->status)->toBe(SummaryStatus::Published);
});

it('moves a book back to draft when its last published summary is unpublished', function () {
    [$book, $summary] = bookWithSummary();
    $book->update(['status' => BookStatus::Published]);
    SummaryTranslation::factory()->published()->for($summary)->create();

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.books.summaries.translations.update', [$book, $summary, 'id']), validSummaryPayload(['status' => 'draft']));

    expect($book->refresh()->status)->toBe(BookStatus::Draft);
});

it('moves a book back to draft when its published duration is deleted', function () {
    [$book, $summary] = bookWithSummary();
    $book->update(['status' => BookStatus::Published]);
    SummaryTranslation::factory()->published()->for($summary)->create();

    $this->actingAs(User::factory()->admin()->create())
        ->delete(route('admin.books.summaries.destroy', [$book, $summary]))
        ->assertRedirect(route('admin.books.edit', $book));

    $this->assertModelMissing($summary);
    expect($book->refresh()->status)->toBe(BookStatus::Draft);
});

it('deletes one language of a duration', function () {
    [$book, $summary] = bookWithSummary();
    $translation = SummaryTranslation::factory()->for($summary)->create();

    $this->actingAs(User::factory()->admin()->create())
        ->delete(route('admin.books.summaries.translations.destroy', [$book, $summary, 'id']))
        ->assertRedirect(route('admin.books.edit', $book));

    $this->assertModelMissing($translation);
    $this->assertModelExists($summary);
});

it('stores chapter content as sanitized html and counts only the words', function () {
    [$book, $summary] = bookWithSummary();

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.books.summaries.translations.update', [$book, $summary, 'id']), validSummaryPayload(['chapters' => [
            ['title' => 'Bab HTML', 'content' => '<p onclick="x()">Satu <strong>dua</strong></p><script>alert(1)</script>'],
            ['title' => 'Bab lama', 'content' => "Tiga empat\n\nlima"],
        ]]))
        ->assertSessionHasNoErrors();

    $translation = SummaryTranslation::query()->sole();

    expect($translation->chapters()->orderBy('position')->pluck('content')->all())->toBe(['<p>Satu <strong>dua</strong></p>', '<p>Tiga empat</p><p>lima</p>'])
        ->and($translation->word_count)->toBe(5);
});

it('rejects a chapter whose editor content is empty', function () {
    [$book, $summary] = bookWithSummary();

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.books.summaries.translations.update', [$book, $summary, 'id']), validSummaryPayload(['chapters' => [['title' => 'Kosong', 'content' => '<p></p>']]]))
        ->assertSessionHasErrors(['chapters.0.content' => 'Kolom isi bab wajib diisi.']);
});

it('keeps the voice current when only the chapter formatting changes', function () {
    [$book, $summary] = bookWithSummary();
    $translation = SummaryTranslation::factory()->for($summary)->create();
    SummaryChapter::factory()->for($translation, 'translation')->create(['position' => 1, 'title' => 'Bab', 'content' => '<p>Satu dua</p>']);
    $audio = SummaryAudio::factory()->ready()->for($translation, 'translation')->create([
        'content_hash' => SummaryTranslation::hashChapters([['title' => 'Bab', 'content' => '<p>Satu dua</p>']]),
    ]);

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.books.summaries.translations.update', [$book, $summary, 'id']), validSummaryPayload(['chapters' => [['title' => 'Bab', 'content' => '<p>Satu <em>dua</em></p>']]]))
        ->assertSessionHasNoErrors();

    expect($audio->refresh()->status)->toBe(AudioStatus::Ready);
});

it('saves key points and a closing reflection with safe markup only', function () {
    [$book, $summary] = bookWithSummary();

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.books.summaries.translations.update', [$book, $summary, 'id']), validSummaryPayload([
            'key_points' => ['Fokus ke <em onclick="x()">sistem</em>, bukan <strong>target</strong>.', '  ', '<script>alert(1)</script>'],
            'reflection' => '<p>Apa yang akan kamu ubah?</p><script>alert(1)</script><p onclick="x()">Mulai dari satu kebiasaan.</p>',
        ]))
        ->assertSessionHasNoErrors();

    $translation = $summary->translations()->sole();
    expect($translation->key_points)->toBe(['Fokus ke <em>sistem</em>, bukan <strong>target</strong>.'])
        ->and($translation->reflection)->toBe('<p>Apa yang akan kamu ubah?</p><p>Mulai dari satu kebiasaan.</p>');

    $this->put(route('admin.books.summaries.translations.update', [$book, $summary, 'id']), validSummaryPayload(['key_points' => array_fill(0, 11, 'Poin')]))
        ->assertSessionHasErrors('key_points');
});
