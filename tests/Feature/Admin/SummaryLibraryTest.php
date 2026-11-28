<?php

use App\Enums\AudioStatus;
use App\Enums\BookStatus;
use App\Enums\ContentLocale;
use App\Enums\SettingGroup;
use App\Enums\SummaryDraftStatus;
use App\Enums\SummaryStatus;
use App\Models\Book;
use App\Models\BookTranslation;
use App\Models\Summary;
use App\Models\SummaryAudio;
use App\Models\SummaryChapter;
use App\Models\SummaryDraft;
use App\Models\SummaryTranslation;
use App\Models\User;
use App\Repositories\SettingRepository;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->withHeader('Accept-Language', 'id'));

/**
 * @return array{atomic: SummaryTranslation, sapiens: SummaryTranslation}
 */
function summaryLibrary(): array
{
    $atomicBook = Book::factory()->create(['title' => 'Atomic Habits', 'author' => 'James Clear']);
    $atomic = SummaryTranslation::factory()->published()->for(Summary::factory()->for($atomicBook)->create(['duration_minutes' => 5]))->create(['locale' => ContentLocale::Indonesian, 'word_count' => 700]);
    SummaryAudio::factory()->create(['summary_translation_id' => $atomic->id, 'status' => AudioStatus::Ready]);

    $sapiensBook = Book::factory()->create(['title' => 'Sapiens', 'author' => 'Yuval Noah Harari']);
    $sapiensSummary = Summary::factory()->for($sapiensBook)->create(['duration_minutes' => 10]);
    $sapiens = SummaryTranslation::factory()->for($sapiensSummary)->create(['locale' => ContentLocale::English, 'status' => SummaryStatus::Draft]);
    SummaryDraft::query()->create(['summary_id' => $sapiensSummary->id, 'locale' => 'en', 'status' => SummaryDraftStatus::Ready]);

    return compact('atomic', 'sapiens');
}

test('non admins cannot open the summary library', function () {
    $this->actingAs(User::factory()->create())->get(route('admin.summaries.index'))->assertForbidden();
});

test('the library lists every summary version with its book, voice and ai state', function () {
    ['atomic' => $atomic, 'sapiens' => $sapiens] = summaryLibrary();
    Book::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.summaries.index', ['sort' => 'title', 'direction' => 'asc']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/summaries/index')
            ->where('counts', ['total' => 2, 'published' => 1, 'draft' => 1, 'voice_ready' => 1, 'missing_books' => 1])
            ->has('summaries.data', 2)
            ->where('summaries.data.0.id', $atomic->id)
            ->where('summaries.data.0.book.title', 'Atomic Habits')
            ->where('summaries.data.0.duration_minutes', 5)
            ->where('summaries.data.0.locale', ['value' => 'id', 'label' => 'Indonesia'])
            ->where('summaries.data.0.audio_status', 'ready')
            ->where('summaries.data.0.draft', null)
            ->where('summaries.data.1.id', $sapiens->id)
            ->where('summaries.data.1.draft', ['status' => 'ready', 'is_running' => false])
            ->where('books', null));
});

test('the library can be filtered', function (array $query, string $expectedBook) {
    summaryLibrary();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.summaries.index', $query))
        ->assertInertia(fn (Assert $page) => $page->has('summaries.data', 1)->where('summaries.data.0.book.title', $expectedBook));
})->with([
    'status' => [['status' => 'draft'], 'Sapiens'],
    'language' => [['locale' => 'id'], 'Atomic Habits'],
    'duration' => [['duration' => 10], 'Sapiens'],
    'voice ready' => [['voice' => 'ready'], 'Atomic Habits'],
    'no voice' => [['voice' => 'none'], 'Sapiens'],
    'author search' => [['search' => 'harari'], 'Sapiens'],
]);

test('books without summary text are listed with what they still need', function () {
    summaryLibrary();
    $ready = Book::factory()->create(['title' => 'Siap Diringkas']);
    BookTranslation::factory()->for($ready)->create(['locale' => ContentLocale::Indonesian]);
    $writing = Book::factory()->create(['title' => 'Sedang Ditulis AI']);
    BookTranslation::factory()->for($writing)->create(['locale' => ContentLocale::Indonesian]);
    SummaryDraft::query()->create(['summary_id' => Summary::factory()->for($writing)->create()->id, 'locale' => 'id', 'status' => SummaryDraftStatus::Generating]);
    Book::factory()->create(['title' => 'Tanpa Judul Bahasa']);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.summaries.index', ['view' => 'missing', 'sort' => 'title', 'direction' => 'asc']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('summaries', null)
            ->has('books.data', 3)
            ->where('books.data.0.title', 'Sedang Ditulis AI')
            ->where('books.data.0.ai_running', true)
            ->where('books.data.1.title', 'Siap Diringkas')
            ->where('books.data.1.has_translation', true)
            ->where('books.data.1.ai_running', false)
            ->where('books.data.2.title', 'Tanpa Judul Bahasa')
            ->where('books.data.2.has_translation', false));
});

test('admins can delete several summary versions at once with their voice files', function () {
    Storage::fake('local');
    ['atomic' => $atomic, 'sapiens' => $sapiens] = summaryLibrary();
    $atomic->summary->book->update(['status' => BookStatus::Published]);
    $atomic->audio->update(['file_path' => 'summary-audio/atomic.mp3']);
    Storage::disk('local')->put('summary-audio/atomic.mp3', 'audio');
    $kept = SummaryTranslation::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->from(route('admin.summaries.index'))
        ->delete(route('admin.summaries.destroy'), ['ids' => [$atomic->id, $sapiens->id]])
        ->assertRedirect(route('admin.summaries.index'))
        ->assertInertiaFlash('toast.message', '2 ringkasan dihapus.');

    $this->assertModelMissing($atomic);
    $this->assertModelMissing($sapiens);
    $this->assertModelExists($kept);
    Storage::disk('local')->assertMissing('summary-audio/atomic.mp3');
    expect($atomic->summary->book->refresh()->status)->toBe(BookStatus::Draft);
});

test('bulk delete needs a list of summaries and an admin', function () {
    ['atomic' => $atomic] = summaryLibrary();

    $this->actingAs(User::factory()->create())->delete(route('admin.summaries.destroy'), ['ids' => [$atomic->id]])->assertForbidden();
    $this->actingAs(User::factory()->admin()->create())->delete(route('admin.summaries.destroy'), ['ids' => []])->assertSessionHasErrors('ids');

    $this->assertModelExists($atomic);
});

test('admins can publish several draft summaries at once and unready ones are skipped', function () {
    $book = Book::factory()->create();
    $ready = SummaryTranslation::factory()->for(Summary::factory()->for($book)->create(['duration_minutes' => 5]))->create(['locale' => ContentLocale::Indonesian, 'status' => SummaryStatus::Draft]);
    SummaryChapter::factory()->for($ready, 'translation')->create();
    $empty = SummaryTranslation::factory()->for(Summary::factory()->for($book)->create(['duration_minutes' => 10]))->create(['locale' => ContentLocale::Indonesian, 'status' => SummaryStatus::Draft]);

    $this->actingAs(User::factory()->admin()->create())
        ->from(route('admin.summaries.index'))
        ->post(route('admin.summaries.publish'), ['ids' => [$ready->id, $empty->id]])
        ->assertRedirect(route('admin.summaries.index'))
        ->assertInertiaFlash('toast.message', '1 ringkasan diterbitkan. Dilewati: 1 belum punya teks.');

    expect($ready->refresh()->status)->toBe(SummaryStatus::Published)
        ->and($ready->published_at)->not->toBeNull()
        ->and($empty->refresh()->status)->toBe(SummaryStatus::Draft);
});

test('bulk publish waits for a matching voice when voice is required', function () {
    app(SettingRepository::class)->save(SettingGroup::Ai, ['voice_enabled' => true]);
    $translation = SummaryTranslation::factory()->create(['status' => SummaryStatus::Draft]);
    SummaryChapter::factory()->for($translation, 'translation')->create();
    SummaryAudio::factory()->create(['summary_translation_id' => $translation->id, 'status' => AudioStatus::Ready, 'content_hash' => 'outdated']);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.summaries.publish'), ['ids' => [$translation->id]])
        ->assertInertiaFlash('toast.message', 'Tidak ada ringkasan yang diterbitkan. Dilewati: 1 voice-nya belum siap.');

    expect($translation->refresh()->status)->toBe(SummaryStatus::Draft);

    $translation->audio->update(['content_hash' => SummaryTranslation::hashChapters($translation->chapters()->get()->all())]);
    $this->post(route('admin.summaries.publish'), ['ids' => [$translation->id]])->assertInertiaFlash('toast.message', '1 ringkasan diterbitkan.');

    expect($translation->refresh()->status)->toBe(SummaryStatus::Published);
});
