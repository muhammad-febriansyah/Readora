<?php

namespace App\Models;

use App\Enums\AudioStatus;
use Database\Factories\SummaryAudioFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $summary_translation_id
 * @property AudioStatus $status
 * @property string|null $content_hash
 * @property string|null $file_path
 * @property int|null $duration_seconds
 * @property int|null $file_size
 * @property string|null $voice_name
 * @property string|null $model
 * @property string|null $error_message
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read SummaryTranslation $translation
 */
#[Table('summary_audio')]
#[Fillable(['summary_translation_id', 'status', 'content_hash', 'file_path', 'duration_seconds', 'file_size', 'voice_name', 'model', 'error_message'])]
class SummaryAudio extends Model
{
    /** @use HasFactory<SummaryAudioFactory> */
    use HasFactory;

    public const int STALLED_AFTER_SECONDS = 2100;

    /**
     * @return BelongsTo<SummaryTranslation, $this>
     */
    public function translation(): BelongsTo
    {
        return $this->belongsTo(SummaryTranslation::class, 'summary_translation_id');
    }

    /**
     * A job that stopped without reporting back no longer blocks a new attempt.
     */
    public function isInProgress(): bool
    {
        return in_array($this->status, [AudioStatus::Pending, AudioStatus::Processing], true)
            && $this->updated_at?->greaterThan(now()->subSeconds(self::STALLED_AFTER_SECONDS));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AudioStatus::class,
            'duration_seconds' => 'integer',
            'file_size' => 'integer',
        ];
    }
}
