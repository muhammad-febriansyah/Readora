<?php

namespace App\Models;

use App\Enums\ContentLocale;
use App\Enums\SummaryStatus;
use App\Services\HtmlSanitizer;
use Database\Factories\SummaryTranslationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $summary_id
 * @property ContentLocale $locale
 * @property SummaryStatus $status
 * @property int $word_count
 * @property list<string>|null $key_points Short takeaways shown above the chapters; may hold <em> and <strong>.
 * @property string|null $reflection Closing reflection after the chapters, as sanitized HTML; narrated after the last chapter.
 * @property int|null $reflection_audio_start_seconds
 * @property Carbon|null $published_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Summary $summary
 * @property-read SummaryAudio|null $audio
 */
#[Fillable(['summary_id', 'locale', 'status', 'word_count', 'key_points', 'reflection', 'reflection_audio_start_seconds', 'published_at'])]
class SummaryTranslation extends Model
{
    /** @use HasFactory<SummaryTranslationFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Summary, $this>
     */
    public function summary(): BelongsTo
    {
        return $this->belongsTo(Summary::class);
    }

    /**
     * @return HasMany<SummaryChapter, $this>
     */
    public function chapters(): HasMany
    {
        return $this->hasMany(SummaryChapter::class)->orderBy('position');
    }

    /**
     * @return HasOne<SummaryAudio, $this>
     */
    public function audio(): HasOne
    {
        return $this->hasOne(SummaryAudio::class);
    }

    /**
     * Fingerprint of the narrated text, used to detect voice that no longer matches it.
     * It is taken from the plain text that is read aloud, so formatting-only edits keep the voice current.
     *
     * @param  iterable<SummaryChapter|array{title: string, content: string}>  $chapters
     */
    public static function hashChapters(iterable $chapters, ?string $reflection = null): string
    {
        $text = [];

        foreach ($chapters as $chapter) {
            $text[] = [trim((string) $chapter['title']), HtmlSanitizer::toPlainText((string) $chapter['content'])];
        }

        $reflectionText = HtmlSanitizer::toPlainText($reflection);

        // Without a reflection the hash stays as it was before reflections were narrated, so older voices stay current.
        return hash('sha256', json_encode($reflectionText === '' ? $text : ['chapters' => $text, 'reflection' => $reflectionText], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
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
            'status' => SummaryStatus::class,
            'word_count' => 'integer',
            'key_points' => 'array',
            'published_at' => 'datetime',
        ];
    }
}
