<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A book a reader loves. Everyone sees how many readers do.
 *
 * @property int $id
 * @property int $user_id
 * @property int $book_id
 * @property-read Book $book
 */
#[Fillable(['user_id', 'book_id'])]
class BookLike extends Model
{
    /**
     * @return BelongsTo<Book, $this>
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }
}
