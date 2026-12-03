<?php

namespace App\Models;

use Database\Factories\SummaryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $book_id
 * @property int $duration_minutes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Book $book
 */
#[Fillable(['book_id', 'duration_minutes'])]
class Summary extends Model
{
    /** @use HasFactory<SummaryFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Book, $this>
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /**
     * AI drafts per language that are waiting to be reviewed or applied.
     *
     * @return HasMany<SummaryDraft, $this>
     */
    public function drafts(): HasMany
    {
        return $this->hasMany(SummaryDraft::class);
    }

    /**
     * @return HasMany<SummaryTranslation, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(SummaryTranslation::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
        ];
    }
}
