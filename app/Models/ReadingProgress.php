<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int $summary_translation_id
 * @property int|null $summary_chapter_id
 * @property int $last_audio_second
 * @property int $progress_percent
 * @property Carbon|null $completed_at
 * @property Carbon $last_read_at
 * @property-read SummaryTranslation $translation
 */
#[Table('reading_progress')]
#[Fillable(['user_id', 'summary_translation_id', 'summary_chapter_id', 'last_audio_second', 'progress_percent', 'completed_at', 'last_read_at'])]
class ReadingProgress extends Model
{
    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<SummaryTranslation, $this>
     */
    public function translation(): BelongsTo
    {
        return $this->belongsTo(SummaryTranslation::class, 'summary_translation_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_audio_second' => 'integer',
            'progress_percent' => 'integer',
            'completed_at' => 'datetime',
            'last_read_at' => 'datetime',
        ];
    }
}
