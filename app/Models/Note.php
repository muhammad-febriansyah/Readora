<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int $book_id
 * @property int|null $summary_chapter_id
 * @property string $body
 * @property string $source Who wrote it: `reader` or `libbi`.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Book $book
 */
#[Fillable(['user_id', 'book_id', 'summary_chapter_id', 'body', 'source'])]
class Note extends Model
{
    public const array SOURCES = ['reader', 'libbi'];

    /**
     * @return BelongsTo<Book, $this>
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /**
     * @return BelongsTo<SummaryChapter, $this>
     */
    public function chapter(): BelongsTo
    {
        return $this->belongsTo(SummaryChapter::class, 'summary_chapter_id');
    }
}
