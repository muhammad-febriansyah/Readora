<?php

namespace App\Models;

use App\Services\HtmlSanitizer;
use Database\Factories\SummaryChapterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $summary_translation_id
 * @property int $position
 * @property string $title
 * @property string $content
 * @property int|null $audio_start_seconds
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read SummaryTranslation $translation
 */
#[Fillable(['summary_translation_id', 'position', 'title', 'content', 'audio_start_seconds'])]
class SummaryChapter extends Model
{
    /** @use HasFactory<SummaryChapterFactory> */
    use HasFactory;

    /**
     * The chapter text without HTML, as read aloud and as used for highlight offsets.
     */
    public function plainText(): string
    {
        return HtmlSanitizer::toPlainText($this->content);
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
            'position' => 'integer',
            'audio_start_seconds' => 'integer',
        ];
    }
}
