<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Books\SaveSummaryTranslationAction;
use App\Enums\AudioStatus;
use App\Enums\ContentLocale;
use App\Enums\SettingGroup;
use App\Enums\SummaryStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSummaryTranslationRequest;
use App\Models\Book;
use App\Models\Summary;
use App\Models\SummaryChapter;
use App\Models\SummaryTranslation;
use App\Repositories\SettingRepository;
use App\Services\Speech\SummaryAudioStorage;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SummaryTranslationController extends Controller
{
    /**
     * Show the editor for one duration and language.
     */
    public function edit(Book $book, Summary $summary, ContentLocale $locale, SettingRepository $settings): Response
    {
        $bookTranslation = $book->translations()->where('locale', $locale)->firstOrFail(['id', 'book_id', 'title']);
        $translation = $summary->translations()
            ->with([
                'chapters:id,summary_translation_id,position,title,content',
                'audio:id,summary_translation_id,status,file_path,duration_seconds,error_message,updated_at',
            ])
            ->where('locale', $locale)
            ->first(['id', 'summary_id', 'locale', 'status']);
        $audio = $translation?->audio;
        $ai = $settings->group(SettingGroup::Ai);

        return Inertia::render('admin/summaries/edit', [
            'book' => ['id' => $book->id, 'title' => $bookTranslation->title],
            'summary' => ['id' => $summary->id, 'duration_minutes' => $summary->duration_minutes],
            'locale' => ['value' => $locale->value, 'label' => $locale->label()],
            'translation' => [
                'exists' => $translation !== null,
                'status' => $translation->status->value ?? SummaryStatus::Draft->value,
                'audio_status' => $audio?->status->value,
                'audio_error' => $audio?->error_message,
                'audio_duration' => $audio?->duration_seconds,
                'audio_in_progress' => (bool) $audio?->isInProgress(),
                'audio_url' => $audio?->file_path !== null && $audio->status !== AudioStatus::Failed
                    ? route('admin.books.summaries.translations.audio.show', [$book, $summary, $locale, 'v' => $audio->updated_at?->timestamp])
                    : null,
                'chapters' => $translation?->chapters
                    ->map(fn (SummaryChapter $chapter): array => ['title' => $chapter->title, 'content' => $chapter->content])
                    ->values()
                    ->all() ?? [],
            ],
            'wordsPerMinute' => (int) $settings->group(SettingGroup::Content)['words_per_minute'],
            'voiceRequired' => (bool) $ai['voice_enabled'],
            'voiceReady' => (bool) $ai['voice_enabled'] && $settings->openAiApiKey() !== null,
        ]);
    }

    /**
     * Save one duration and language.
     */
    public function update(UpdateSummaryTranslationRequest $request, Book $book, Summary $summary, ContentLocale $locale, SaveSummaryTranslationAction $saveTranslation): RedirectResponse
    {
        $book->translations()->where('locale', $locale)->firstOrFail();

        $saveTranslation->handle($summary, $locale, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Ringkasan disimpan.']);

        return to_route('admin.books.summaries.translations.edit', [$book, $summary, $locale]);
    }

    /**
     * Delete one language of a duration.
     */
    public function destroy(Book $book, Summary $summary, ContentLocale $locale, SummaryAudioStorage $audioStorage): RedirectResponse
    {
        $translation = $summary->translations()->where('locale', $locale)->firstOrFail();
        $audioPaths = $audioStorage->pathsFor(SummaryTranslation::query()->whereKey($translation->id));

        $translation->delete();
        $audioStorage->delete($audioPaths);
        $book->unpublishIfEmpty();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Ringkasan bahasa ini dihapus.']);

        return to_route('admin.books.edit', $book);
    }
}
