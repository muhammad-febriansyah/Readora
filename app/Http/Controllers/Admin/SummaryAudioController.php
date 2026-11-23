<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AudioStatus;
use App\Enums\ContentLocale;
use App\Enums\SettingGroup;
use App\Http\Controllers\Controller;
use App\Jobs\GenerateSummaryAudio;
use App\Models\Book;
use App\Models\Summary;
use App\Models\SummaryTranslation;
use App\Repositories\SettingRepository;
use App\Services\Speech\SummaryAudioStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SummaryAudioController extends Controller
{
    /**
     * Queue AI voice generation for one duration and language.
     */
    public function store(Book $book, Summary $summary, ContentLocale $locale, SettingRepository $settings): RedirectResponse
    {
        $translation = $this->translation($summary, $locale);

        if (! $settings->group(SettingGroup::Ai)['voice_enabled']) {
            throw ValidationException::withMessages(['audio' => 'Aktifkan voice AI dulu di Pengaturan Situs.']);
        }

        if ($settings->openAiApiKey() === null) {
            throw ValidationException::withMessages(['audio' => 'API key OpenAI belum diatur di Pengaturan Situs.']);
        }

        if (! $translation->chapters()->exists()) {
            throw ValidationException::withMessages(['audio' => 'Tulis dan simpan bab dulu sebelum membuat voice.']);
        }

        if ($translation->audio?->isInProgress()) {
            throw ValidationException::withMessages(['audio' => 'Voice sedang diproses.']);
        }

        $translation->audio()->updateOrCreate([], [
            'status' => AudioStatus::Pending,
            'error_message' => null,
        ]);

        GenerateSummaryAudio::dispatch($translation);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Voice masuk antrean.']);

        return to_route('admin.books.summaries.translations.edit', [$book, $summary, $locale]);
    }

    /**
     * Stream the private audio file to an admin, with range support for seeking.
     */
    public function show(Book $book, Summary $summary, ContentLocale $locale): BinaryFileResponse
    {
        $audio = $this->translation($summary, $locale)->audio;
        $disk = Storage::disk(SummaryAudioStorage::DISK);

        abort_unless($audio?->file_path !== null && $audio->status !== AudioStatus::Failed && $disk->exists($audio->file_path), 404);

        $response = response()->file($disk->path($audio->file_path), ['Content-Type' => 'audio/mpeg']);
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }

    private function translation(Summary $summary, ContentLocale $locale): SummaryTranslation
    {
        return $summary->translations()->with('audio')->where('locale', $locale)->firstOrFail();
    }
}
