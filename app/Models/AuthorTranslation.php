<?php

namespace App\Models;

use App\Enums\ContentLocale;
use Database\Factories\AuthorTranslationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $author_id
 * @property ContentLocale $locale
 * @property string $bio
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Author $author
 */
#[Fillable(['author_id', 'locale', 'bio'])]
class AuthorTranslation extends Model
{
    /** @use HasFactory<AuthorTranslationFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Author, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class);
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
