<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int $summary_chapter_id
 * @property int $start_offset
 * @property int $end_offset
 * @property string $quote
 * @property string $color
 * @property string|null $note
 * @property Carbon|null $created_at
 * @property-read SummaryChapter $chapter
 */
#[Fillable(['user_id', 'summary_chapter_id', 'start_offset', 'end_offset', 'quote', 'color', 'note'])]
class Highlight extends Model
{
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
            'start_offset' => 'integer',
            'end_offset' => 'integer',
        ];
    }
}
