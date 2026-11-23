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
 */
#[Fillable(['content_page_id', 'locale', 'title', 'excerpt', 'body'])]
class ContentPageTranslation extends Model
{
    /**
     * @return BelongsTo<ContentPage, $this>
     */
    public function page(): BelongsTo
    {
        return $this->belongsTo(ContentPage::class, 'content_page_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['locale' => ContentLocale::class];
    }
}
