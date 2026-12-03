<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Seconds a reader read or listened within one clock hour, so habits can show the time of day.
 *
 * @property int $id
 * @property int $user_id
 * @property CarbonImmutable $hour_start
 * @property int $seconds
 */
#[Fillable(['user_id', 'hour_start', 'seconds'])]
class ReadingHour extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hour_start' => 'immutable_datetime',
            'seconds' => 'integer',
        ];
    }
}
