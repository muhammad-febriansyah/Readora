<?php

namespace App\Models;

use App\Enums\ContentLocale;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $content_page_id
 * @property ContentLocale $locale
 * @property string $title
 * @property string|null $excerpt
 * @property string $body
 * @property int $reading_minutes
 */
#[Fillable(['content_page_id', 'locale', 'title', 'excerpt', 'body'])]
class ContentPageTranslation extends Model
{
    private const int WORDS_PER_MINUTE = 200;

    /**
     * @return BelongsTo<ContentPage, $this>
     */
    public function page(): BelongsTo
    {
        return $this->belongsTo(ContentPage::class, 'content_page_id');
    }

    /**
     * About how long a body takes to read, at least a minute.
     */
    public static function minutesFor(string $body): int
    {
        $text = html_entity_decode(strip_tags(str_replace('<', ' <', $body)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $words = count(preg_split('/[\s\p{Z}]+/u', trim($text), flags: PREG_SPLIT_NO_EMPTY) ?: []);

        return max(1, (int) ceil($words / self::WORDS_PER_MINUTE));
    }

    /**
     * Keeps the reading time in step with the body.
     */
    protected static function booted(): void
    {
        static::saving(function (self $translation): void {
            $translation->reading_minutes = self::minutesFor($translation->body);
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['locale' => ContentLocale::class, 'reading_minutes' => 'integer'];
    }
}
