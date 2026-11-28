<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Ai\GenerateSummaryDraftAction;
use App\Actions\Books\SaveSummaryTranslationAction;
use App\Enums\AudioStatus;
use App\Enums\ContentLocale;
use App\Enums\SettingGroup;
use App\Enums\SummaryStatus;
use App\Enums\SummaryWritingStyle;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSummaryTranslationRequest;
use App\Models\Book;
use App\Models\Summary;
use App\Models\SummaryChapter;
use App\Models\SummaryDraft;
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
        $wordsPerMinute = (int) $settings->group(SettingGroup::Content)['words_per_minute'];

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
            'draft' => $this->draftProps($summary, $locale),
            'aiReady' => $settings->openAiApiKey() !== null,
            'writingStyles' => SummaryWritingStyle::options(),
            'defaultWritingStyle' => $ai['writing_style'],
            'autoChapterCount' => GenerateSummaryDraftAction::autoChapterCount($summary->duration_minutes),
            'chapterLimits' => ['min' => GenerateSummaryDraftAction::MIN_CHAPTERS, 'max' => GenerateSummaryDraftAction::maxChapterCount($summary->duration_minutes * $wordsPerMinute)],
            'wordsPerMinute' => $wordsPerMinute,
            'voiceRequired' => (bool) $ai['voice_enabled'],
            'voiceReady' => $settings->isVoiceConfigured(),
        ]);
    }

    /**
     * @return array{status: string, is_running: bool, notes: string|null, chapter_count: int|null, style: string|null, chapters: list<array{title: string, content: string}>, knowledge: string|null, claims: list<string>, flagged_phrases: list<string>, profile: array<string, mixed>|null, error_message: string|null, updated_at: string|null}|null
     */
    private function draftProps(Summary $summary, ContentLocale $locale): ?array
    {
        $draft = SummaryDraft::query()
            ->where('summary_id', $summary->id)
            ->where('locale', $locale)
            ->first(['id', 'summary_id', 'locale', 'status', 'notes', 'chapter_count', 'style', 'chapters', 'knowledge', 'claims', 'flagged_phrases', 'error_message', 'updated_at']);

        return $draft === null ? null : [
            'status' => $draft->status->value,
            'is_running' => $draft->isRunning(),
            'notes' => $draft->notes,
            'chapter_count' => $draft->chapter_count,
            'style' => $draft->style?->value,
            'chapters' => $draft->chapters ?? [],
            'knowledge' => $draft->knowledge,
            'claims' => $draft->claims ?? [],
            'flagged_phrases' => $draft->flagged_phrases ?? [],
            'profile' => $draft->knowledge === null ? null : $summary->book()->first(['id', 'ai_profile'])?->ai_profile,
            'error_message' => $draft->error_message,
            'updated_at' => $draft->updated_at?->toIso8601String(),
        ];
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
