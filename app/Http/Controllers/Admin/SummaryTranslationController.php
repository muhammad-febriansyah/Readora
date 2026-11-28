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

        return Inertia::render('admin/summaries/edit', [
            'book' => ['id' => $book->id, 'title' => $bookTranslation->title],
            'summary' => ['id' => $summary->id, 'duration_minutes' => $summary->duration_minutes],
            'locale' => ['value' => $locale->value, 'label' => $locale->label()],
            'translation' => fn (): array => $this->translationProps($book, $summary, $locale),
            'savedChapters' => fn (): array => SummaryChapter::query()
                ->whereIn('summary_translation_id', $summary->translations()->where('locale', $locale)->select('id'))
                ->orderBy('position')
                ->get(['title', 'content'])
                ->map(fn (SummaryChapter $chapter): array => ['title' => $chapter->title, 'content' => $chapter->content])
                ->all(),
            'savedClosing' => fn (): array => $this->closingProps($summary, $locale),
            'draft' => fn (): ?array => $this->draftProps($book, $summary, $locale),
            'aiReady' => $settings->openAiApiKey() !== null,
            'writingStyles' => SummaryWritingStyle::options(),
            'defaultWritingStyle' => fn (): string => $settings->group(SettingGroup::Ai)['writing_style'],
            'autoChapterCount' => GenerateSummaryDraftAction::autoChapterCount($summary->duration_minutes),
            'chapterLimits' => fn (): array => ['min' => GenerateSummaryDraftAction::MIN_CHAPTERS, 'max' => GenerateSummaryDraftAction::maxChapterCount($summary->duration_minutes * $this->wordsPerMinute($settings))],
            'wordsPerMinute' => fn (): int => $this->wordsPerMinute($settings),
            'voiceRequired' => fn (): bool => (bool) $settings->group(SettingGroup::Ai)['voice_enabled'],
            'voiceReady' => $settings->isVoiceConfigured(),
        ]);
    }

    /**
     * The saved key points and closing reflection of one language.
     *
     * @return array{key_points: list<string>, reflection: string|null}
     */
    private function closingProps(Summary $summary, ContentLocale $locale): array
    {
        $translation = $summary->translations()->where('locale', $locale)->first(['id', 'key_points', 'reflection']);

        return ['key_points' => $translation->key_points ?? [], 'reflection' => $translation?->reflection];
    }

    /**
     * The status and audio of one language. Polled while audio is generating, so it leaves out the chapter text.
     *
     * @return array{exists: bool, status: string, audio_status: string|null, audio_error: string|null, audio_duration: int|null, audio_in_progress: bool, audio_url: string|null}
     */
    private function translationProps(Book $book, Summary $summary, ContentLocale $locale): array
    {
        $translation = $summary->translations()
            ->with('audio:id,summary_translation_id,status,file_path,duration_seconds,error_message,updated_at')
            ->where('locale', $locale)
            ->first(['id', 'summary_id', 'locale', 'status']);
        $audio = $translation?->audio;

        return [
            'exists' => $translation !== null,
            'status' => $translation->status->value ?? SummaryStatus::Draft->value,
            'audio_status' => $audio?->status->value,
            'audio_error' => $audio?->error_message,
            'audio_duration' => $audio?->duration_seconds,
            'audio_in_progress' => (bool) $audio?->isInProgress(),
            'audio_url' => $audio?->file_path !== null && $audio->status !== AudioStatus::Failed
                ? route('admin.books.summaries.translations.audio.show', [$book, $summary, $locale, 'v' => $audio->updated_at?->timestamp])
                : null,
        ];
    }

    private function wordsPerMinute(SettingRepository $settings): int
    {
        return (int) $settings->group(SettingGroup::Content)['words_per_minute'];
    }

    /**
     * @return array{status: string, is_running: bool, notes: string|null, chapter_count: int|null, style: string|null, chapters: list<array{title: string, content: string}>, key_points: list<string>, reflection: string|null, knowledge: string|null, claims: list<string>, flagged_phrases: list<string>, profile: array<string, mixed>|null, error_message: string|null, updated_at: string|null}|null
     */
    private function draftProps(Book $book, Summary $summary, ContentLocale $locale): ?array
    {
        $draft = SummaryDraft::query()
            ->where('summary_id', $summary->id)
            ->where('locale', $locale)
            ->first(['id', 'summary_id', 'locale', 'status', 'notes', 'chapter_count', 'style', 'chapters', 'key_points', 'reflection', 'knowledge', 'claims', 'flagged_phrases', 'error_message', 'updated_at']);

        return $draft === null ? null : [
            'status' => $draft->status->value,
            'is_running' => $draft->isRunning(),
            'notes' => $draft->notes,
            'chapter_count' => $draft->chapter_count,
            'style' => $draft->style?->value,
            'chapters' => $draft->chapters ?? [],
            'key_points' => $draft->key_points ?? [],
            'reflection' => $draft->reflection,
            'knowledge' => $draft->knowledge,
            'claims' => $draft->claims ?? [],
            'flagged_phrases' => $draft->flagged_phrases ?? [],
            'profile' => $draft->knowledge === null ? null : $book->ai_profile,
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
