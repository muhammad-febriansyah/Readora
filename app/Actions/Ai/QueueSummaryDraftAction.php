<?php

namespace App\Actions\Ai;

use App\Enums\ContentLocale;
use App\Enums\SummaryDraftStatus;
use App\Enums\SummaryWritingStyle;
use App\Jobs\GenerateSummaryDraft;
use App\Models\Summary;
use App\Models\SummaryDraft;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QueueSummaryDraftAction
{
    /**
     * Queue (or re-queue) the AI draft for one duration and language.
     * A null chapter count lets the writer pick one from the duration; a null style uses the site default.
     *
     * @throws ValidationException when a draft for it is still being written
     */
    public function handle(Summary $summary, ContentLocale $locale, User $requester, ?string $notes = null, bool $autoApply = false, bool $autoVoice = false, ?int $chapterCount = null, ?SummaryWritingStyle $style = null): SummaryDraft
    {
        $attributes = [
            'status' => SummaryDraftStatus::Queued,
            'notes' => filled($notes) ? trim((string) $notes) : null,
            'chapter_count' => $chapterCount,
            'style' => $style,
            'auto_apply' => $autoApply,
            'auto_voice' => $autoApply && $autoVoice,
            'chapters' => null,
            'model' => null,
            'error_message' => null,
            'requested_by' => $requester->id,
        ];

        $draft = DB::transaction(function () use ($summary, $locale, $attributes): SummaryDraft {
            $draft = SummaryDraft::query()->firstOrCreate(['summary_id' => $summary->id, 'locale' => $locale], $attributes);

            if ($draft->wasRecentlyCreated) {
                return $draft;
            }

            $lockedDraft = SummaryDraft::query()->whereKey($draft->id)->lockForUpdate()->firstOrFail();

            if ($lockedDraft->isRunning()) {
                throw ValidationException::withMessages(['draft' => 'Draf ini sedang dibuat.']);
            }

            $lockedDraft->update($attributes);

            return $lockedDraft;
        });

        GenerateSummaryDraft::dispatch($draft);

        return $draft;
    }
}
