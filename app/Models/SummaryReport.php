<?php

namespace App\Models;

use App\Enums\SummaryReportCategory;
use App\Enums\SummaryReportStatus;
use Database\Factories\SummaryReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A reader's report about a mistake in one language version of a summary.
 *
 * @property int $id
 * @property int $summary_translation_id
 * @property int|null $summary_chapter_id
 * @property int|null $user_id
 * @property SummaryReportCategory $category
 * @property string|null $message
 * @property SummaryReportStatus $status
 * @property string|null $admin_note
 * @property int|null $resolved_by
 * @property Carbon|null $resolved_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read SummaryTranslation $translation
 * @property-read SummaryChapter|null $chapter
 * @property-read User|null $user
 * @property-read User|null $resolver
 */
#[Fillable(['summary_translation_id', 'summary_chapter_id', 'user_id', 'category', 'message', 'status', 'admin_note', 'resolved_by', 'resolved_at'])]
class SummaryReport extends Model
{
    /** @use HasFactory<SummaryReportFactory> */
    use HasFactory;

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
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => SummaryReportCategory::class,
            'status' => SummaryReportStatus::class,
            'resolved_at' => 'datetime',
        ];
    }
}
