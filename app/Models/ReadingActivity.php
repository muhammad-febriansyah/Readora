<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Time a reader spent on one summary on one day, reading or listening.
 *
 * @property int $id
 * @property int $user_id
 * @property int $summary_translation_id
 * @property int|null $summary_chapter_id
 * @property CarbonImmutable $activity_date
 * @property string $mode
 * @property int $seconds
 * @property CarbonImmutable $last_activity_at
 * @property-read SummaryTranslation $translation
 * @property-read SummaryChapter|null $chapter
 */
#[Fillable(['user_id', 'summary_translation_id', 'summary_chapter_id', 'activity_date', 'mode', 'seconds', 'last_activity_at'])]
class ReadingActivity extends Model
{
    public const string READ = 'read';

    public const string LISTEN = 'listen';

    /**
     * @var list<string>
     */
    public const array MODES = [self::READ, self::LISTEN];

    /**
     * @return BelongsTo<SummaryTranslation, $this>
     */
    public function translation(): BelongsTo
    {
        return $this->belongsTo(SummaryTranslation::class, 'summary_translation_id');
    }

    /**
     * @return BelongsTo<SummaryChapter, $this>
     */
    public function chapter(): BelongsTo
    {
        return $this->belongsTo(SummaryChapter::class, 'summary_chapter_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activity_date' => 'immutable_date:Y-m-d',
            'seconds' => 'integer',
            'last_activity_at' => 'immutable_datetime',
        ];
    }
}
