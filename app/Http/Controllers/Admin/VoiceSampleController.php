<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Books\GenerateVoiceSampleAction;
use App\Enums\ContentLocale;
use App\Enums\NarrationStyle;
use App\Enums\NarrationVoice;
use App\Enums\SettingGroup;
use App\Http\Controllers\Controller;
use App\Repositories\SettingRepository;
use App\Services\Speech\SummaryAudioStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Narrator samples recorded with readora:voice-samples, to compare voices and pick the default one.
 */
class VoiceSampleController extends Controller
{
    /**
     * Every recorded sample per language, with the voice each language uses now.
     */
    public function index(SettingRepository $settings): Response
    {
        $ai = $settings->group(SettingGroup::Ai);
        $disk = Storage::disk(SummaryAudioStorage::DISK);

        $locales = array_map(function (ContentLocale $locale) use ($ai, $disk): array {
            $samples = [];

            foreach (NarrationVoice::cases() as $voice) {
                foreach (NarrationStyle::cases() as $style) {
                    if ($disk->exists(GenerateVoiceSampleAction::path($locale, $voice, $style))) {
                        $samples[] = [
                            'voice' => $voice->value,
                            'style' => $style->value,
                            'style_label' => $style->label(),
                            'url' => route('admin.voice-samples.show', [$locale->value, $voice->value, $style->value]),
                        ];
                    }
                }
            }

            return [
                'value' => $locale->value,
                'label' => $locale->label(),
                'current_voice' => $ai["voice_{$locale->value}"] ?? null,
                'samples' => $samples,
            ];
        }, ContentLocale::cases());

        return Inertia::render('admin/voice-samples/index', [
            'locales' => $locales,
            'voices' => NarrationVoice::options(),
        ]);
    }

    /**
     * Play one sample from the private audio disk.
     */
    public function show(ContentLocale $locale, NarrationVoice $voice, NarrationStyle $style): StreamedResponse
    {
        $path = GenerateVoiceSampleAction::path($locale, $voice, $style);
        $disk = Storage::disk(SummaryAudioStorage::DISK);

        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, ['Content-Type' => 'audio/mpeg']);
    }

    /**
     * Make a voice the default narrator of every language. Books that chose their own voice keep it.
     */
    public function setDefault(Request $request, SettingRepository $settings): RedirectResponse
    {
        $validated = $request->validate(['voice' => ['required', Rule::enum(NarrationVoice::class)]], [], ['voice' => 'suara']);
        $voice = NarrationVoice::from($validated['voice']);

        $settings->save(SettingGroup::Ai, array_combine(
            array_map(fn (ContentLocale $locale): string => "voice_{$locale->value}", ContentLocale::cases()),
            array_fill(0, count(ContentLocale::cases()), $voice->value),
        ));

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$voice->label()} sekarang suara utama untuk semua bahasa."]);

        return to_route('admin.voice-samples.index');
    }
}
