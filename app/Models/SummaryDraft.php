<?php

namespace App\Models;

use App\Enums\ContentLocale;
use App\Enums\SummaryDraftStatus;
use App\Enums\SummaryWritingStyle;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * An AI-written draft for one duration and language, kept apart from the saved chapters until an admin uses it.
 *
 * @property int $id
 * @property int $summary_id
 * @property ContentLocale $locale
 * @property SummaryDraftStatus $status
 * @property string|null $notes
 * @property int|null $chapter_count
 * @property int|null $target_words Total length to write; null uses the summary duration.
 * @property SummaryWritingStyle|null $style
 * @property bool $auto_apply
 * @property bool $auto_voice
 * @property list<array{title: string, content: string}>|null $chapters
 * @property list<string>|null $key_points
 * @property string|null $reflection
 * @property string|null $knowledge How well the AI knew the book: high, medium, or low.
 * @property list<string>|null $claims Specific claims the admin should check against the book.
 * @property list<string>|null $flagged_phrases Stock AI phrases still present after revision.
 * @property string|null $model
 * @property string|null $error_message
 * @property int|null $requested_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Summary $summary
 */
#[Fillable(['summary_id', 'locale', 'status', 'notes', 'chapter_count', 'target_words', 'style', 'auto_apply', 'auto_voice', 'chapters', 'key_points', 'reflection', 'knowledge', 'claims', 'flagged_phrases', 'model', 'error_message', 'requested_by'])]
class SummaryDraft extends Model
{
    /**
     * After this long a queued or running draft is treated as abandoned and can be retried.
     */
    public const int STALE_AFTER_MINUTES = 10;

    /**
     * @return BelongsTo<Summary, $this>
     */
    public function summary(): BelongsTo
    {
        return $this->belongsTo(Summary::class);
    }

    public function isRunning(): bool
    {
        return in_array($this->status, [SummaryDraftStatus::Queued, SummaryDraftStatus::Generating], true)
            && $this->updated_at?->greaterThan(now()->subMinutes(self::STALE_AFTER_MINUTES)) === true;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'locale' => ContentLocale::class,
            'status' => SummaryDraftStatus::class,
            'chapters' => 'array',
            'key_points' => 'array',
            'claims' => 'array',
            'flagged_phrases' => 'array',
            'chapter_count' => 'integer',
            'target_words' => 'integer',
            'style' => SummaryWritingStyle::class,
            'auto_apply' => 'boolean',
            'auto_voice' => 'boolean',
        ];
    }
}
