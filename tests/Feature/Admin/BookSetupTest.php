<?php

use App\Actions\Ai\GenerateSummaryDraftAction;
use App\Enums\AudioStatus;
use App\Enums\ContentLocale;
use App\Enums\SettingGroup;
use App\Enums\SummaryDraftStatus;
use App\Enums\SummaryStatus;
use App\Jobs\GenerateSummaryAudio;
use App\Jobs\GenerateSummaryDraft;
use App\Models\Book;
use App\Models\BookTranslation;
use App\Models\Summary;
use App\Models\SummaryChapter;
use App\Models\SummaryDraft;
use App\Models\SummaryTranslation;
use App\Models\User;
use App\Repositories\SettingRepository;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->withHeader('Accept-Language', 'id'));

function bookReadyForSetup(): Book
{
    $book = Book::factory()->create(['title' => 'Atomic Habits']);
    BookTranslation::factory()->for($book)->create(['locale' => ContentLocale::Indonesian, 'title' => 'Kebiasaan Atomik']);
    BookTranslation::factory()->for($book)->create(['locale' => ContentLocale::English, 'title' => 'Atomic Habits']);

    return $book;
}

function enableSetupVoice(bool $withKey = true): void
{
    config(['services.openai.key' => $withKey ? 'sk-test-key-for-fake-http-only' : null]);
    app(SettingRepository::class)->save(SettingGroup::Ai, ['voice_enabled' => true]);
}

test('non admins cannot open the summary step', function () {
    $book = bookReadyForSetup();
    $this->actingAs(User::factory()->create());

    $this->get(route('admin.books.setup', $book))->assertForbidden();
    $this->post(route('admin.books.setup.store', $book), ['durations' => [5], 'locales' => ['id'], 'method' => 'manual'])->assertForbidden();
});

test('the summary step offers every active language with its title when there is one', function () {
    config(['services.openai.key' => 'sk-test-key-for-fake-http-only']);
    $book = bookReadyForSetup();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.books.setup', $book))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/books/setup')
            ->where('locales', [
                ['value' => 'id', 'label' => 'Indonesia', 'title' => 'Kebiasaan Atomik'],
                ['value' => 'en', 'label' => 'English', 'title' => 'Atomic Habits'],
                ['value' => 'ms', 'label' => 'Melayu', 'title' => null],
            ])
            ->where('aiReady', true)
            ->where('voiceReady', true));
});

test('the manual method creates the durations and opens the first editor', function () {
    Queue::fake();
    $book = bookReadyForSetup();

    $response = $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.books.setup.store', $book), ['durations' => [10, 5], 'locales' => ['en', 'id'], 'method' => 'manual']);

    $first = $book->summaries()->where('duration_minutes', 5)->sole();
    $response->assertRedirect(route('admin.books.summaries.translations.edit', [$book, $first, 'en']));
    expect($book->summaries()->pluck('duration_minutes')->sort()->values()->all())->toBe([5, 10]);
    Queue::assertNothingPushed();
});

test('the ai method queues a draft for every duration and language that has no text yet', function () {
    enableSetupVoice();
    Queue::fake();
    $book = bookReadyForSetup();
    $written = Summary::factory()->for($book)->create(['duration_minutes' => 5]);
    $writtenTranslation = SummaryTranslation::factory()->for($written)->create(['locale' => ContentLocale::Indonesian]);
    SummaryChapter::factory()->for($writtenTranslation, 'translation')->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.books.setup.store', $book), ['durations' => [5, 10], 'locales' => ['id', 'en'], 'method' => 'ai', 'notes' => 'Fokus ke sistem', 'auto_voice' => '1', 'chapter_count' => '4', 'style' => 'semi_formal'])
        ->assertRedirect(route('admin.books.edit', $book))
        ->assertInertiaFlash('toast.message', 'AI sedang menulis 3 ringkasan. Statusnya terlihat di tabel ringkasan.');

    $drafts = SummaryDraft::query()->get();

    expect($drafts)->toHaveCount(3)
        ->and($drafts->every(fn (SummaryDraft $draft) => $draft->auto_apply && $draft->auto_voice && $draft->notes === 'Fokus ke sistem' && $draft->requested_by === $admin->id && $draft->chapter_count === 4 && $draft->style?->value === 'semi_formal'))->toBeTrue()
        ->and($drafts->where('summary_id', $written->id)->pluck('locale.value')->all())->toBe(['en']);
    Queue::assertPushed(GenerateSummaryDraft::class, 3);
});

test('voice is only requested when the admin ticks it', function () {
    config(['services.openai.key' => 'sk-test-key-for-fake-http-only']);
    Queue::fake();
    $book = bookReadyForSetup();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.books.setup.store', $book), ['durations' => [5], 'locales' => ['id'], 'method' => 'ai'])
        ->assertRedirect();

    expect(SummaryDraft::query()->sole()->auto_voice)->toBeFalse();
});

test('the summary step is validated', function (array $payload, string $field, string $message) {
    config(['services.openai.key' => null]);
    app(SettingRepository::class)->save(SettingGroup::Content, ['languages' => ['id', 'en']]);
    $book = bookReadyForSetup();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.books.setup.store', $book), ['durations' => [5], 'locales' => ['id'], 'method' => 'manual', ...$payload])
        ->assertSessionHasErrors([$field => $message]);

    expect($book->summaries()->count())->toBe(0);
})->with([
    'no duration' => [['durations' => []], 'durations', 'Pilih minimal satu durasi.'],
    'inactive language' => [['locales' => ['ms']], 'locales.0', 'Bahasa ini tidak aktif.'],
    'ai without a key' => [['method' => 'ai'], 'method', 'Isi OPENAI_API_KEY di file .env untuk membuat ringkasan dengan AI.'],
]);

test('an auto applied draft becomes the summary text and queues the voice', function () {
    enableSetupVoice();
    Queue::fake([GenerateSummaryAudio::class]);
    Http::fake(['api.openai.com/*' => Http::response([
        'status' => 'completed',
        'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode(['chapters' => [['title' => 'Kekuatan 1%', 'content' => 'Isi bab satu.'], ['title' => 'Sistem', 'content' => 'Isi bab dua.']]])]]]],
    ])]);
    $book = bookReadyForSetup();
    $summary = Summary::factory()->for($book)->create(['duration_minutes' => 5]);
    $draft = SummaryDraft::query()->create(['summary_id' => $summary->id, 'locale' => 'id', 'status' => SummaryDraftStatus::Queued, 'auto_apply' => true, 'auto_voice' => true]);

    app(GenerateSummaryDraftAction::class)->handle($draft);

    $translation = $summary->translations()->where('locale', 'id')->sole();

    expect($draft->refresh()->status)->toBe(SummaryDraftStatus::Applied)
        ->and($translation->status)->toBe(SummaryStatus::Draft)
        ->and($translation->chapters()->orderBy('position')->pluck('title')->all())->toBe(['Kekuatan 1%', 'Sistem'])
        ->and($translation->audio?->status)->toBe(AudioStatus::Pending);
    Queue::assertPushed(GenerateSummaryAudio::class, fn (GenerateSummaryAudio $job) => $job->translation->is($translation));
});

test('an auto applied draft never overwrites text written in the meantime', function () {
    enableSetupVoice();
    Queue::fake([GenerateSummaryAudio::class]);
    Http::fake(['api.openai.com/*' => Http::response([
        'status' => 'completed',
        'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode(['chapters' => [['title' => 'AI', 'content' => 'Teks AI']]])]]]],
    ])]);
    $book = bookReadyForSetup();
    $summary = Summary::factory()->for($book)->create();
    $translation = SummaryTranslation::factory()->for($summary)->create(['locale' => ContentLocale::Indonesian]);
    SummaryChapter::factory()->for($translation, 'translation')->create(['title' => 'Tulisan editor']);
    $draft = SummaryDraft::query()->create(['summary_id' => $summary->id, 'locale' => 'id', 'status' => SummaryDraftStatus::Queued, 'auto_apply' => true, 'auto_voice' => true]);

    app(GenerateSummaryDraftAction::class)->handle($draft);

    expect($draft->refresh()->status)->toBe(SummaryDraftStatus::Ready)
        ->and($translation->chapters()->pluck('title')->all())->toBe(['Tulisan editor']);
    Queue::assertNothingPushed();
});

test('the book page shows ai drafts per duration and language', function () {
    $book = bookReadyForSetup();
    $summary = Summary::factory()->for($book)->create();
    SummaryDraft::query()->create(['summary_id' => $summary->id, 'locale' => 'en', 'status' => SummaryDraftStatus::Generating]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.books.edit', $book))
        ->assertInertia(fn (Assert $page) => $page->where('summaries.0.drafts.en', ['status' => 'generating', 'is_running' => true, 'error_message' => null]));
});

test('choosing a language the book has no title in adds it with the original title', function () {
    Queue::fake();
    $book = bookReadyForSetup();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.books.setup.store', $book), ['durations' => [5], 'locales' => ['ms', 'id'], 'method' => 'manual'])
        ->assertRedirect(route('admin.books.summaries.translations.edit', [$book, $book->summaries()->sole(), 'ms']));

    expect($book->translations()->where('locale', 'ms')->value('title'))->toBe('Atomic Habits')
        ->and($book->translations()->where('locale', 'id')->value('title'))->toBe('Kebiasaan Atomik');

    $this->get(route('admin.books.summaries.translations.edit', [$book, $book->summaries()->sole(), 'ms']))->assertOk();
});
