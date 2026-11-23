<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $highlight_id
 * @property string $front
 * @property string $back
 * @property int $interval_days
 * @property int $ease_percent
 * @property int $repetitions
 * @property Carbon $next_review_at
 */
#[Fillable(['user_id', 'highlight_id', 'front', 'back', 'interval_days', 'ease_percent', 'repetitions', 'next_review_at'])]
class Flashcard extends Model
{
    private const int MINIMUM_EASE_PERCENT = 130;

    private const int MAXIMUM_INTERVAL_DAYS = 365;

    /**
     * The model's default values for attributes.
     *
     * @var array<string, int>
     */
    protected $attributes = [
        'interval_days' => 0,
        'ease_percent' => 250,
        'repetitions' => 0,
    ];

    /**
     * Schedule the next review with a simplified SM-2 algorithm.
     *
     * @param  int  $rating  0 = again, 1 = hard, 2 = good, 3 = easy
     */
    public function review(int $rating): void
    {
        if ($rating === 0) {
            $this->fill([
                'repetitions' => 0,
                'interval_days' => 0,
                'ease_percent' => max(self::MINIMUM_EASE_PERCENT, $this->ease_percent - 20),
                'next_review_at' => now()->addMinutes(10),
            ])->save();

            return;
        }

        $ease = max(self::MINIMUM_EASE_PERCENT, $this->ease_percent + [1 => -15, 2 => 0, 3 => 15][$rating]);
        $interval = match ($this->repetitions) {
            0 => $rating === 3 ? 3 : 1,
            1 => $rating === 1 ? 3 : 6,
            default => (int) ceil($this->interval_days * ($rating === 1 ? 1.2 : $ease / 100)),
        };
        $interval = min(self::MAXIMUM_INTERVAL_DAYS, $interval);

        $this->fill([
            'repetitions' => $this->repetitions + 1,
            'interval_days' => $interval,
            'ease_percent' => $ease,
            'next_review_at' => now()->addDays($interval),
        ])->save();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'interval_days' => 'integer',
            'ease_percent' => 'integer',
            'repetitions' => 'integer',
            'next_review_at' => 'datetime',
        ];
    }
}
