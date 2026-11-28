<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Ai\GenerateSummaryDraftAction;
use App\Actions\Ai\QueueSummaryDraftAction;
use App\Enums\ContentLocale;
use App\Enums\SettingGroup;
use App\Enums\SummaryWritingStyle;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Summary;
use App\Models\SummaryDraft;
use App\Repositories\SettingRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class SummaryDraftController extends Controller
{
    /**
     * Queue an AI draft for one duration and language.
     */
    public function store(Request $request, Book $book, Summary $summary, ContentLocale $locale, SettingRepository $settings, QueueSummaryDraftAction $queueDraft): RedirectResponse
    {
        $book->translations()->where('locale', $locale)->firstOrFail();

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:20000'],
            'chapter_count' => ['nullable', 'integer', 'between:'.GenerateSummaryDraftAction::MIN_CHAPTERS.','.GenerateSummaryDraftAction::maxChapterCount($summary->duration_minutes * (int) $settings->group(SettingGroup::Content)['words_per_minute'])],
            'style' => ['nullable', Rule::enum(SummaryWritingStyle::class)],
        ], attributes: ['notes' => 'catatan', 'chapter_count' => 'jumlah bab', 'style' => 'gaya bahasa']);

        if ($settings->openAiApiKey() === null) {
            throw ValidationException::withMessages(['draft' => 'Isi OPENAI_API_KEY di file .env dulu.']);
        }

        $queueDraft->handle(
            $summary,
            $locale,
            $request->user(),
            $validated['notes'] ?? null,
            chapterCount: isset($validated['chapter_count']) ? (int) $validated['chapter_count'] : null,
            style: isset($validated['style']) ? SummaryWritingStyle::from($validated['style']) : null,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Draf AI sedang dibuat.']);

        return back();
    }

    /**
     * Discard the draft once it is no longer needed.
     */
    public function destroy(Book $book, Summary $summary, ContentLocale $locale): RedirectResponse
    {
        $draft = SummaryDraft::query()->where('summary_id', $summary->id)->where('locale', $locale)->firstOrFail();

        if ($draft->isRunning()) {
            throw ValidationException::withMessages(['draft' => 'Tunggu draf selesai dibuat sebelum membuangnya.']);
        }

        $draft->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Draf AI dibuang.']);

        return back();
    }
}
