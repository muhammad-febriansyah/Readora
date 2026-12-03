<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Books\QueueSummaryAudioAction;
use App\Enums\AudioStatus;
use App\Enums\ContentLocale;
use App\Http\Controllers\Controller;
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
    public function store(Book $book, Summary $summary, ContentLocale $locale, SettingRepository $settings, QueueSummaryAudioAction $queueAudio): RedirectResponse
    {
        $translation = $this->translation($summary, $locale);

        if ($settings->openAiApiKey() === null) {
            throw ValidationException::withMessages(['audio' => 'OPENAI_API_KEY belum diisi di file .env.']);
        }

        if (! $translation->chapters()->exists()) {
            throw ValidationException::withMessages(['audio' => 'Tulis dan simpan bab dulu sebelum membuat voice.']);
        }

        if ($translation->audio?->isInProgress()) {
            throw ValidationException::withMessages(['audio' => 'Voice sedang diproses.']);
        }

        $queueAudio->handle($translation);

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
