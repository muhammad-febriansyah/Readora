<?php

use App\Actions\Books\GenerateVoiceSampleAction;
use App\Enums\ContentLocale;
use App\Enums\NarrationStyle;
use App\Enums\NarrationVoice;
use App\Enums\SettingGroup;
use App\Models\User;
use App\Repositories\SettingRepository;
use App\Services\Speech\OpenAiRealtimeSynthesizer;
use App\Services\Speech\SpeechOptions;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Speech that only records which voice and style were asked for.
 *
 * @return ArrayObject<int, SpeechOptions>
 */
function fakeSpeech(): ArrayObject
{
    $requests = new ArrayObject;
    $synthesizer = Mockery::mock(OpenAiRealtimeSynthesizer::class);
    $synthesizer->shouldReceive('synthesize')->andReturnUsing(function (array $segments, SpeechOptions $options, Closure $onSegment) use ($requests): void {
        $requests->append($options);

        foreach ($segments as $index => $segment) {
            $onSegment($index, str_repeat("\1\0", 100));
        }
    });
    app()->instance(OpenAiRealtimeSynthesizer::class, $synthesizer);

    Process::fake(function (PendingProcess $process) {
        file_put_contents(end($process->command), 'mp3-bytes');

        return Process::result();
    });

    return $requests;
}

beforeEach(function () {
    Storage::fake('local');
    config(['services.openai.key' => 'sk-proj-abcdefghijklmnopqrstuvwxyz1234']);
});

test('the sample command records every voice and style once', function () {
    $requests = fakeSpeech();

    $this->artisan('readora:voice-samples', ['--voices' => 'marin,cedar', '--styles' => 'warm,calm'])->assertSuccessful();
    $this->artisan('readora:voice-samples', ['--voices' => 'marin,cedar', '--styles' => 'warm,calm'])->assertSuccessful();

    expect($requests)->toHaveCount(4)
        ->and($requests[0]->voice)->toBe('marin')
        ->and($requests[0]->style)->toBe(NarrationStyle::Warm->instruction())
        ->and($requests[0]->languageName)->toBe('Indonesian');
    Storage::disk('local')->assertExists(GenerateVoiceSampleAction::path(ContentLocale::Indonesian, NarrationVoice::Cedar, NarrationStyle::Calm));
});

test('the sample command refuses voices it does not know', function () {
    fakeSpeech();

    $this->artisan('readora:voice-samples', ['--voices' => 'robot'])->assertFailed();
});

test('admins listen to the samples and pick the default voice for every language', function () {
    $admin = User::factory()->admin()->create();
    $path = GenerateVoiceSampleAction::path(ContentLocale::English, NarrationVoice::Sage, NarrationStyle::Teacher);
    Storage::disk('local')->put($path, 'mp3-bytes');

    $this->actingAs($admin)->get(route('admin.voice-samples.index'))->assertInertia(fn (Assert $page) => $page
        ->component('admin/voice-samples/index')
        ->where('locales.1.value', 'en')
        ->where('locales.1.samples.0.voice', 'sage')
        ->where('locales.1.samples.0.style', 'teacher')
        ->has('locales.0.samples', 0));

    $this->actingAs($admin)->get(route('admin.voice-samples.show', ['en', 'sage', 'teacher']))->assertOk()->assertHeader('Content-Type', 'audio/mpeg');
    $this->actingAs($admin)->get(route('admin.voice-samples.show', ['id', 'sage', 'teacher']))->assertNotFound();

    $this->actingAs($admin)->post(route('admin.voice-samples.default'), ['voice' => 'cedar'])->assertRedirect(route('admin.voice-samples.index'));

    $ai = app(SettingRepository::class)->group(SettingGroup::Ai);
    expect([$ai['voice_id'], $ai['voice_en'], $ai['voice_ms']])->toBe(['cedar', 'cedar', 'cedar']);
});

test('readers cannot reach the samples', function () {
    $reader = User::factory()->create();

    $this->actingAs($reader)->get(route('admin.voice-samples.index'))->assertForbidden();
    $this->actingAs($reader)->post(route('admin.voice-samples.default'), ['voice' => 'cedar'])->assertForbidden();
});
