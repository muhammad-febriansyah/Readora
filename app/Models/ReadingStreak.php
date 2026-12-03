<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int $current_days
 * @property int $longest_days
 * @property Carbon|null $last_activity_on
 */
#[Fillable(['user_id', 'current_days', 'longest_days', 'last_activity_on'])]
class ReadingStreak extends Model
{
    /**
     * The streak still counts when the last activity was today or yesterday.
     */
    public function currentDaysOn(Carbon|\DateTimeInterface $today): int
    {
        if ($this->last_activity_on === null) {
            return 0;
        }

        $daysSinceActivity = $this->last_activity_on->startOfDay()->diffInDays(Carbon::parse($today)->startOfDay());

        return $daysSinceActivity <= 1 ? $this->current_days : 0;
    }

    /**
     * The last seven days, today last, and whether each belongs to the streak. Weekdays count from Monday as 1.
     *
     * @return list<array{weekday: int, is_done: bool}>
     */
    public function lastDays(CarbonImmutable $today): array
    {
        $last = $this->last_activity_on?->toDateString();
        $first = $this->last_activity_on?->toImmutable()->subDays($this->current_days - 1)->toDateString();

        return array_map(function (int $daysAgo) use ($today, $first, $last): array {
            $date = $today->subDays($daysAgo);

            return [
                'weekday' => $date->dayOfWeekIso,
                'is_done' => $last !== null && $date->toDateString() >= $first && $date->toDateString() <= $last,
            ];
        }, range(6, 0));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'current_days' => 'integer',
            'longest_days' => 'integer',
            'last_activity_on' => 'date',
        ];
    }
}
