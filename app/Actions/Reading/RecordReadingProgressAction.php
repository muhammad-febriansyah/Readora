<?php

namespace App\Actions\Reading;

use App\Models\ReadingProgress;
use App\Models\ReadingStreak;
use App\Models\SummaryTranslation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class RecordReadingProgressAction
{
    /**
     * Save where a member stopped and count today's activity toward their streak.
     *
     * @param  array{chapter_id?: ?int, audio_second?: ?int, percent?: ?int, is_completed?: ?bool, timezone?: ?string}  $progress
     */
    public function handle(User $user, SummaryTranslation $translation, array $progress): ReadingProgress
    {
        return DB::transaction(function () use ($user, $translation, $progress): ReadingProgress {
            $record = ReadingProgress::query()->firstOrNew([
                'user_id' => $user->id,
                'summary_translation_id' => $translation->id,
            ]);
            $isCompleted = (bool) ($progress['is_completed'] ?? false);

            $record->fill([
                'summary_chapter_id' => $progress['chapter_id'] ?? $record->summary_chapter_id,
                'last_audio_second' => $progress['audio_second'] ?? $record->last_audio_second ?? 0,
                'progress_percent' => $isCompleted ? 100 : ($progress['percent'] ?? $record->progress_percent ?? 0),
                'completed_at' => $record->completed_at ?? ($isCompleted ? now() : null),
                'last_read_at' => now(),
            ])->save();

            $this->recordStreak($user, CarbonImmutable::now($progress['timezone'] ?? config('readora.default_timezone'))->startOfDay());

            return $record;
        });
    }

    private function recordStreak(User $user, CarbonImmutable $today): void
    {
        ReadingStreak::query()->firstOrCreate(['user_id' => $user->id]);

        $streak = ReadingStreak::query()->where('user_id', $user->id)->lockForUpdate()->firstOrFail();
        $lastActivity = $streak->last_activity_on === null ? null : CarbonImmutable::parse($streak->last_activity_on->toDateString(), $today->timezone);

        if ($lastActivity !== null && $lastActivity->greaterThanOrEqualTo($today)) {
            return;
        }

        $currentDays = $lastActivity?->addDay()->equalTo($today) ? $streak->current_days + 1 : 1;

        $streak->update([
            'current_days' => $currentDays,
            'longest_days' => max($streak->longest_days, $currentDays),
            'last_activity_on' => $today->toDateString(),
        ]);
    }
}
