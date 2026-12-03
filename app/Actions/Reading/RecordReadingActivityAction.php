<?php

namespace App\Actions\Reading;

use App\Models\ReadingActivity;
use App\Models\ReadingHour;
use App\Models\SummaryTranslation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Adds the seconds a phone reports to the reader's day, and to the clock hour it was sent in.
 */
class RecordReadingActivityAction
{
    /**
     * A report covers at most this long, so a phone that slept cannot add hours at once.
     */
    public const int MAX_SECONDS = 120;

    /**
     * Reports travel over the network, so two of them may arrive a little closer than they were made.
     */
    private const int GRACE_SECONDS = 5;

    /**
     * Returns the seconds that were counted. Never more than the time since the last report, so reading
     * and listening at once, or on two phones, counts once.
     */
    public function handle(User $user, SummaryTranslation $translation, string $mode, int $seconds, ?int $chapterId, CarbonImmutable $today): int
    {
        return DB::transaction(function () use ($user, $translation, $mode, $seconds, $chapterId, $today): int {
            User::query()->whereKey($user->id)->lockForUpdate()->first(['id']);

            $now = CarbonImmutable::now();
            $last = ReadingActivity::query()->where('user_id', $user->id)->max('last_activity_at');
            $sinceLast = $last === null ? self::MAX_SECONDS : max(0, (int) CarbonImmutable::parse($last)->diffInSeconds($now)) + self::GRACE_SECONDS;
            $counted = min($seconds, self::MAX_SECONDS, $sinceLast);

            $activity = ReadingActivity::query()->firstOrNew([
                'user_id' => $user->id,
                'activity_date' => $today->toDateString(),
                'summary_translation_id' => $translation->id,
                'mode' => $mode,
            ]);

            $activity->fill([
                'seconds' => ($activity->seconds ?? 0) + $counted,
                'summary_chapter_id' => $chapterId ?? $activity->summary_chapter_id,
                'last_activity_at' => $now,
            ])->save();

            if ($counted > 0) {
                $hour = ReadingHour::query()->firstOrNew(['user_id' => $user->id, 'hour_start' => $now->startOfHour()]);
                $hour->fill(['seconds' => ($hour->seconds ?? 0) + $counted])->save();
            }

            return $counted;
        });
    }
}
