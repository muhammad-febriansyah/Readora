<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentLocale;
use App\Enums\DeepDiveStatus;
use App\Enums\SummaryStatus;
use App\Http\Controllers\Controller;
use App\Jobs\GenerateDeepDive;
use App\Models\Book;
use App\Models\DeepDiveReport;
use App\Models\SummaryTranslation;
use App\Repositories\SettingRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class DeepDiveController extends Controller
{
    /**
     * Queue an AI draft for one language.
     */
    public function store(Request $request, Book $book, ContentLocale $locale, SettingRepository $settings): RedirectResponse
    {
        if ($settings->openAiApiKey() === null) {
            throw ValidationException::withMessages(['deep_dive' => 'Atur API key OpenAI dulu di Pengaturan Situs.']);
        }

        $hasPublishedSummary = SummaryTranslation::query()
            ->where('locale', $locale)
            ->where('status', SummaryStatus::Published)
            ->whereHas('summary', fn ($query) => $query->where('book_id', $book->id))
            ->exists();

        if (! $hasPublishedSummary) {
            throw ValidationException::withMessages(['deep_dive' => 'Terbitkan ringkasan bahasa ini dulu.']);
        }

        $report = DB::transaction(function () use ($request, $book, $locale): DeepDiveReport {
            $report = DeepDiveReport::query()->firstOrCreate(
                ['book_id' => $book->id, 'locale' => $locale],
                ['status' => DeepDiveStatus::Queued, 'requested_by' => $request->user()->id],
            );

            if ($report->wasRecentlyCreated) {
                return $report;
            }

            $lockedReport = DeepDiveReport::query()->whereKey($report->id)->lockForUpdate()->firstOrFail();

            if ($lockedReport->isRunning()) {
                throw ValidationException::withMessages(['deep_dive' => 'Deep Dive ini sedang dibuat.']);
            }

            if ($lockedReport->status === DeepDiveStatus::Published) {
                throw ValidationException::withMessages(['deep_dive' => 'Batalkan terbit dulu sebelum membuat ulang.']);
            }

            $lockedReport->update([
                'status' => DeepDiveStatus::Queued,
                'error_message' => null,
                'requested_by' => $request->user()->id,
            ]);

            return $lockedReport;
        });

        GenerateDeepDive::dispatch($report);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Deep Dive sedang dibuat.']);

        return back();
    }

    /**
     * Save the reviewed text and set whether members can read it.
     */
    public function update(Request $request, Book $book, ContentLocale $locale): RedirectResponse
    {
        $validated = $request->validate([
            'content' => ['required', 'string', 'max:60000'],
            'is_published' => ['required', 'boolean'],
        ], attributes: ['content' => 'isi Deep Dive']);

        $report = DeepDiveReport::query()->where('book_id', $book->id)->where('locale', $locale)->firstOrFail();

        if (! in_array($report->status, [DeepDiveStatus::Draft, DeepDiveStatus::Published], true)) {
            throw ValidationException::withMessages(['content' => 'Deep Dive ini belum siap ditinjau.']);
        }

        $isPublished = (bool) $validated['is_published'];

        $report->update([
            'content' => $validated['content'],
            'status' => $isPublished ? DeepDiveStatus::Published : DeepDiveStatus::Draft,
            'published_at' => $isPublished ? ($report->published_at ?? now()) : null,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => $isPublished ? 'Deep Dive diterbitkan.' : 'Draf Deep Dive disimpan.']);

        return back();
    }
}
