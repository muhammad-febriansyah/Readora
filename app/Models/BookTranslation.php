<?php

namespace App\Models;

use App\Enums\ContentLocale;
use Database\Factories\BookTranslationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $book_id
 * @property ContentLocale $locale
 * @property string $title
 * @property string|null $overview
 * @property list<string>|null $learning_points
 * @property list<string>|null $target_readers
 * @property string|null $author_bio
 * @property list<string>|null $tags
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Book $book
 */
#[Fillable(['book_id', 'locale', 'title', 'overview', 'learning_points', 'target_readers', 'author_bio', 'tags'])]
class BookTranslation extends Model
{
    /** @use HasFactory<BookTranslationFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Book, $this>
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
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
            'learning_points' => 'array',
            'target_readers' => 'array',
            'tags' => 'array',
        ];
    }
}
