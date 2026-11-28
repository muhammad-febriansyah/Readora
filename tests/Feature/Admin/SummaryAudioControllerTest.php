<?php

use App\Actions\Books\GenerateSummaryAudioAction;
use App\Enums\AudioStatus;
use App\Enums\ContentLocale;
use App\Enums\NarrationStyle;
use App\Enums\SettingGroup;
use App\Jobs\GenerateSummaryAudio;
use App\Models\Book;
use App\Models\BookTranslation;
use App\Models\Summary;
use App\Models\SummaryAudio;
use App\Models\SummaryChapter;
use App\Models\SummaryTranslation;
use App\Models\User;
use App\Repositories\SettingRepository;
use App\Services\Speech\RealtimeConnection;
use App\Services\Speech\RealtimeConnector;
use App\Services\Speech\SpeechOptions;
use App\Services\Speech\SpeechSynthesisException;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;

const SPEECH_TEST_KEY = 'sk-proj-abcdefghijklmnopqrstuvwxyz1234';

class FakeRealtimeServer implements RealtimeConnection, RealtimeConnector
{
    /** @var list<array<string, mixed>> */
    public array $sent = [];

    /** @var list<array<string, mixed>> */
    private array $queue = [];

    public ?SpeechOptions $options = null;

    public bool $closed = false;

    /**
     * @param  list<string|array<string, mixed>>  $scriptedResponses  A transcript to speak, or a raw event to emit.
     */
    public function __construct(private array $scriptedResponses = [], private ?Closure $afterResponse = null) {}

    public function connect(SpeechOptions $options): RealtimeConnection
    {
        $this->options = $options;
        $this->queue[] = ['type' => 'session.created'];

        return $this;
    }

    public function send(array $event): void
    {
        $this->sent[] = $event;

        if ($event['type'] === 'session.update') {
            $this->queue[] = ['type' => 'session.updated'];
        }

        if ($event['type'] === 'response.create') {
            $text = $event['response']['input'][0]['content'][0]['text'];
            $scripted = array_shift($this->scriptedResponses) ?? $text;

            if (is_array($scripted)) {
                $this->queue[] = $scripted;

                return;
            }

            array_push(
                $this->queue,
                ['type' => 'response.output_audio.delta', 'delta' => base64_encode(str_repeat("\1\0", 24000))],
                ['type' => 'response.output_audio_transcript.done', 'transcript' => $scripted],
                ['type' => 'response.done', 'response' => ['status' => 'completed']],
            );

            if ($this->afterResponse !== null) {
                ($this->afterResponse)();
            }
        }
    }

    public function receive(): array
    {
        return array_shift($this->queue) ?? throw new RuntimeException('No scripted realtime event left.');
    }

    public function close(): void
    {
        $this->closed = true;
    }
}

function useFakeRealtime(array $scriptedResponses = [], ?Closure $afterResponse = null): FakeRealtimeServer
{
    $server = new FakeRealtimeServer($scriptedResponses, $afterResponse);
    app()->instance(RealtimeConnector::class, $server);

    Sleep::fake();
    Storage::fake('local');
    Process::fake(function (PendingProcess $process) {
        file_put_contents(end($process->command), 'mp3-bytes');

        return Process::result();
    });

    return $server;
}

function enableVoice(bool $withKey = true): void
{
    config(['services.openai.key' => $withKey ? SPEECH_TEST_KEY : null]);

    app(SettingRepository::class)->save(SettingGroup::Ai, [
        'voice_enabled' => true,
        'voice_id' => 'marin',
        'voice_instructions' => 'Hangat dan jelas',
    ]);
}

/**
 * @return array{0: Book, 1: Summary, 2: SummaryTranslation}
 */
function summaryWithChapters(): array
{
    $book = Book::factory()->create();
    BookTranslation::factory()->for($book)->create(['locale' => ContentLocale::Indonesian]);
    $summary = Summary::factory()->for($book)->create();
    $translation = SummaryTranslation::factory()->for($summary)->create();
    SummaryChapter::factory()->for($translation, 'translation')->create(['position' => 1, 'title' => 'Bab satu', 'content' => 'Isi bab pertama.']);
    SummaryChapter::factory()->for($translation, 'translation')->create(['position' => 2, 'title' => 'Bab dua', 'content' => 'Isi bab kedua.']);

    return [$book, $summary, $translation];
}

it('forbids regular users from generating or streaming audio', function () {
    [$book, $summary] = summaryWithChapters();
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('admin.books.summaries.translations.audio.store', [$book, $summary, 'id']))->assertForbidden();
    $this->actingAs($user)->get(route('admin.books.summaries.translations.audio.show', [$book, $summary, 'id']))->assertForbidden();
});

it('queues voice generation and marks it pending', function () {
    Queue::fake([GenerateSummaryAudio::class]);
    enableVoice();
    [$book, $summary, $translation] = summaryWithChapters();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.books.summaries.translations.audio.store', [$book, $summary, 'id']))
        ->assertRedirect(route('admin.books.summaries.translations.edit', [$book, $summary, 'id']));

    expect($translation->audio()->first()->status)->toBe(AudioStatus::Pending);
    Queue::assertPushed(GenerateSummaryAudio::class, fn (GenerateSummaryAudio $job): bool => $job->translation->is($translation));
});

it('refuses to queue voice generation when it cannot run', function (Closure $arrange) {
    Queue::fake([GenerateSummaryAudio::class]);
    [$book, $summary, $translation] = summaryWithChapters();
    $arrange($translation);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.books.summaries.translations.audio.store', [$book, $summary, 'id']))
        ->assertSessionHasErrors('audio');

    Queue::assertNotPushed(GenerateSummaryAudio::class);
})->with([
    'voice disabled' => [fn () => null],
    'no api key' => [fn () => enableVoice(withKey: false)],
    'no chapters' => [function (SummaryTranslation $translation): void {
        enableVoice();
        $translation->chapters()->delete();
    }],
    'already running' => [function (SummaryTranslation $translation): void {
        enableVoice();
        SummaryAudio::factory()->for($translation, 'translation')->create(['status' => AudioStatus::Processing]);
    }],
]);

it('allows a new attempt when a previous job stalled', function () {
    Queue::fake([GenerateSummaryAudio::class]);
    enableVoice();
    [$book, $summary, $translation] = summaryWithChapters();
    $audio = SummaryAudio::factory()->for($translation, 'translation')->create(['status' => AudioStatus::Processing]);
    SummaryAudio::query()->whereKey($audio->id)->update(['updated_at' => now()->subSeconds(SummaryAudio::STALLED_AFTER_SECONDS + 1)]);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.books.summaries.translations.audio.store', [$book, $summary, 'id']))
        ->assertSessionHasNoErrors();

    Queue::assertPushed(GenerateSummaryAudio::class);
});

it('generates private mp3 audio with chapter timings', function () {
    $server = useFakeRealtime();
    enableVoice();
    [, , $translation] = summaryWithChapters();

    app(GenerateSummaryAudioAction::class)->handle($translation);

    $audio = $translation->audio()->first();
    expect($audio)
        ->status->toBe(AudioStatus::Ready)
        ->voice_name->toBe('marin')
        ->model->toBe('gpt-realtime-2.1-mini')
        ->duration_seconds->toBe(3)
        ->content_hash->toBe(SummaryTranslation::hashChapters($translation->chapters()->get()->all()));
    expect($audio->file_path)->toStartWith('summary-audio/')->toEndWith('.mp3');
    Storage::disk('local')->assertExists($audio->file_path);
    expect(Storage::disk('local')->allFiles('tmp'))->toBeEmpty();
    expect($translation->chapters()->pluck('audio_start_seconds')->all())->toBe([0, 1]);
    expect($server->closed)->toBeTrue();

    $sessionUpdate = collect($server->sent)->firstWhere('type', 'session.update');
    expect($sessionUpdate['session']['audio']['output']['voice'])->toBe('marin');
    expect($sessionUpdate['session']['instructions'])->toContain('Indonesian', 'word for word', 'Hangat dan jelas');
    expect(json_encode($server->sent))->not->toContain(SPEECH_TEST_KEY);
    expect(collect($server->sent)->where('type', 'response.create')->pluck('response.conversation')->unique()->all())->toBe(['none']);
});

it('narrates with the voice and style chosen for the book language', function () {
    $server = useFakeRealtime();
    enableVoice();
    [$book, , $translation] = summaryWithChapters();
    $book->translations()->where('locale', 'id')->update(['narration_voice' => 'cedar', 'narration_style' => 'teacher']);

    app(GenerateSummaryAudioAction::class)->handle($translation);

    $sessionUpdate = collect($server->sent)->firstWhere('type', 'session.update');
    expect($sessionUpdate['session']['audio']['output']['voice'])->toBe('cedar')
        ->and($sessionUpdate['session']['instructions'])->toContain(NarrationStyle::Teacher->instruction())->not->toContain('Hangat dan jelas')
        ->and($translation->audio()->value('voice_name'))->toBe('cedar');
});

it('narrates the closing reflection after the last chapter and records where it starts', function () {
    $server = useFakeRealtime();
    enableVoice();
    [, , $translation] = summaryWithChapters();
    $translation->update(['reflection' => '<p>Apa yang akan kamu ubah?</p>']);

    app(GenerateSummaryAudioAction::class)->handle($translation);

    $spoken = collect($server->sent)->where('type', 'response.create')->pluck('response.input.0.content.0.text')->implode(' ');
    expect($spoken)->toContain('Refleksi penutup.', 'Apa yang akan kamu ubah?')
        ->and($translation->refresh()->reflection_audio_start_seconds)->toBe(3)
        ->and($translation->audio->status)->toBe(AudioStatus::Ready)
        ->and($translation->audio->content_hash)->toBe(SummaryTranslation::hashChapters($translation->chapters()->get()->all(), $translation->reflection));
});

it('marks audio stale when only the closing reflection changes', function () {
    enableVoice();
    [$book, $summary, $translation] = summaryWithChapters();
    $chapters = [['title' => 'Bab satu', 'content' => 'Isi bab pertama.'], ['title' => 'Bab dua', 'content' => 'Isi bab kedua.']];
    $translation->update(['reflection' => '<p>Lama.</p>', 'reflection_audio_start_seconds' => 9]);
    SummaryAudio::factory()->ready()->for($translation, 'translation')->create(['content_hash' => SummaryTranslation::hashChapters($chapters, '<p>Lama.</p>')]);
    $url = route('admin.books.summaries.translations.update', [$book, $summary, 'id']);
    $this->actingAs(User::factory()->admin()->create());

    $this->put($url, ['status' => 'draft', 'chapters' => $chapters, 'reflection' => '<p>Lama.</p>'])->assertSessionHasNoErrors();
    expect($translation->audio()->first()->status)->toBe(AudioStatus::Ready);

    $this->put($url, ['status' => 'published', 'chapters' => $chapters, 'reflection' => '<p>Baru.</p>'])->assertSessionHasErrors('status');
    $this->put($url, ['status' => 'draft', 'chapters' => $chapters, 'reflection' => '<p>Baru.</p>'])->assertSessionHasNoErrors();

    expect($translation->audio()->first()->status)->toBe(AudioStatus::Stale)
        ->and($translation->refresh()->reflection_audio_start_seconds)->toBeNull();
});

it('retries a paraphrased narration', function () {
    $server = useFakeRealtime(['Sesuatu yang sama sekali berbeda']);
    enableVoice();
    [, , $translation] = summaryWithChapters();

    app(GenerateSummaryAudioAction::class)->handle($translation);

    expect($translation->audio()->first()->status)->toBe(AudioStatus::Ready);
    expect(collect($server->sent)->where('type', 'response.create'))->toHaveCount(3);
});

it('stops after repeated paraphrasing without storing audio', function () {
    useFakeRealtime(['beda', 'beda', 'beda']);
    enableVoice();
    [, , $translation] = summaryWithChapters();

    expect(fn () => app(GenerateSummaryAudioAction::class)->handle($translation))
        ->toThrow(SpeechSynthesisException::class, 'tidak sesuai');

    expect(Storage::disk('local')->allFiles())->toBeEmpty();
});

it('records a failed job without exposing the api key', function () {
    useFakeRealtime([['type' => 'error', 'error' => ['message' => 'Incorrect API key provided: '.SPEECH_TEST_KEY]]]);
    enableVoice();
    [, , $translation] = summaryWithChapters();
    SummaryAudio::factory()->for($translation, 'translation')->create();
    $job = new GenerateSummaryAudio($translation);

    try {
        $job->handle(app(GenerateSummaryAudioAction::class));
        $this->fail('Expected the job to throw.');
    } catch (SpeechSynthesisException $exception) {
        $job->failed($exception);
    }

    $audio = $translation->audio()->first();
    expect($audio->status)->toBe(AudioStatus::Failed);
    expect($audio->error_message)->toContain('Incorrect API key')->not->toContain(SPEECH_TEST_KEY);
});

it('marks audio stale when the text changes during generation', function () {
    enableVoice();
    [, , $translation] = summaryWithChapters();
    useFakeRealtime(afterResponse: fn () => $translation->chapters()->where('position', 1)->update(['content' => 'Teks yang baru diedit.']));
    enableVoice();

    app(GenerateSummaryAudioAction::class)->handle($translation);

    expect($translation->audio()->first()->status)->toBe(AudioStatus::Stale);
});

it('replaces the previous audio file when generated again', function () {
    useFakeRealtime();
    enableVoice();
    [, , $translation] = summaryWithChapters();
    Storage::disk('local')->put('summary-audio/old.mp3', 'old');
    SummaryAudio::factory()->ready()->for($translation, 'translation')->create(['file_path' => 'summary-audio/old.mp3']);

    app(GenerateSummaryAudioAction::class)->handle($translation->refresh());

    Storage::disk('local')->assertMissing('summary-audio/old.mp3');
});

it('marks audio stale when saved text changes and keeps it when unchanged', function () {
    enableVoice();
    [$book, $summary, $translation] = summaryWithChapters();
    $chapters = [['title' => 'Bab satu', 'content' => 'Isi bab pertama.'], ['title' => 'Bab dua', 'content' => 'Isi bab kedua.']];
    $translation->chapters()->where('position', 2)->update(['audio_start_seconds' => 12]);
    SummaryAudio::factory()->ready()->for($translation, 'translation')->create(['content_hash' => SummaryTranslation::hashChapters($chapters)]);
    $admin = User::factory()->admin()->create();
    $url = route('admin.books.summaries.translations.update', [$book, $summary, 'id']);

    $this->actingAs($admin)->put($url, ['status' => 'published', 'chapters' => $chapters])->assertSessionHasNoErrors();
    expect($translation->audio()->first()->status)->toBe(AudioStatus::Ready);
    expect($translation->chapters()->where('position', 2)->value('audio_start_seconds'))->toBe(12);

    $changed = [['title' => 'Bab satu', 'content' => 'Isi yang sudah diubah.'], $chapters[1]];

    $this->actingAs($admin)->put($url, ['status' => 'published', 'chapters' => $changed])->assertSessionHasErrors('status');
    $this->actingAs($admin)->put($url, ['status' => 'draft', 'chapters' => $changed])->assertSessionHasNoErrors();

    expect($translation->audio()->first()->status)->toBe(AudioStatus::Stale);
    expect($translation->chapters()->where('position', 2)->value('audio_start_seconds'))->toBeNull();
});

it('streams private audio to admins with range support', function () {
    Storage::fake('local');
    [$book, $summary, $translation] = summaryWithChapters();
    Storage::disk('local')->put('summary-audio/voice.mp3', str_repeat('a', 2048));
    SummaryAudio::factory()->ready()->for($translation, 'translation')->create(['file_path' => 'summary-audio/voice.mp3']);
    $admin = User::factory()->admin()->create();
    $url = route('admin.books.summaries.translations.audio.show', [$book, $summary, 'id']);

    $response = $this->actingAs($admin)->get($url);

    $response->assertOk()->assertHeader('Content-Type', 'audio/mpeg');
    expect($response->headers->getCacheControlDirective('private'))->toBeTrue();
    expect($response->headers->hasCacheControlDirective('public'))->toBeFalse();
    expect($response->headers->hasCacheControlDirective('no-store'))->toBeTrue();
    $this->actingAs($admin)->get($url, ['Range' => 'bytes=0-99'])->assertStatus(206);
});

it('returns not found when there is no playable audio', function () {
    Storage::fake('local');
    [$book, $summary, $translation] = summaryWithChapters();
    SummaryAudio::factory()->for($translation, 'translation')->create(['status' => AudioStatus::Failed]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.books.summaries.translations.audio.show', [$book, $summary, 'id']))
        ->assertNotFound();
});

it('removes audio files when content is deleted', function (Closure $routeFor) {
    Storage::fake('local');
    [$book, $summary, $translation] = summaryWithChapters();
    BookTranslation::factory()->for($book)->create(['locale' => ContentLocale::English]);
    $translation->update(['locale' => ContentLocale::English]);
    Storage::disk('local')->put('summary-audio/voice.mp3', 'audio');
    SummaryAudio::factory()->ready()->for($translation, 'translation')->create(['file_path' => 'summary-audio/voice.mp3']);

    $this->actingAs(User::factory()->admin()->create())->delete($routeFor($book, $summary));

    Storage::disk('local')->assertMissing('summary-audio/voice.mp3');
})->with([
    'book' => fn (Book $book): string => route('admin.books.destroy', $book),
    'book language' => fn (Book $book): string => route('admin.books.translations.destroy', [$book, 'en']),
    'duration' => fn (Book $book, Summary $summary): string => route('admin.books.summaries.destroy', [$book, $summary]),
    'duration language' => fn (Book $book, Summary $summary): string => route('admin.books.summaries.translations.destroy', [$book, $summary, 'en']),
]);
