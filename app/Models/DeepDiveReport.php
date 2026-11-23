<?php

namespace App\Models;

use App\Enums\ContentLocale;
use App\Enums\DeepDiveStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $book_id
 * @property ContentLocale $locale
 * @property DeepDiveStatus $status
 * @property string|null $content
 * @property string|null $model
 * @property string|null $error_message
 * @property int|null $requested_by
 * @property CarbonImmutable|null $published_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['book_id', 'locale', 'status', 'content', 'model', 'error_message', 'requested_by', 'published_at'])]
class DeepDiveReport extends Model
{
    /**
     * After this long a queued or running report is treated as abandoned and can be retried.
     */
    public const int STALE_AFTER_MINUTES = 10;

    /**
     * @return BelongsTo<Book, $this>
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /**
     * Whether a worker is expected to still be producing this report.
     */
    public function isRunning(): bool
    {
        return in_array($this->status, [DeepDiveStatus::Queued, DeepDiveStatus::Generating], true)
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
            'status' => DeepDiveStatus::class,
            'published_at' => 'immutable_datetime',
        ];
    }
}
