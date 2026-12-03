<?php

namespace App\Models;

use App\Enums\BookAccessLevel;
use App\Enums\BookStatus;
use App\Enums\SummaryStatus;
use Database\Factories\BookFactory;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string|null $author
 * @property int $category_id
 * @property int|null $sub_category_id
 * @property string|null $cover_image_path
 * @property-read string|null $cover_url
 * @property string|null $rating
 * @property int $rating_count
 * @property bool $is_featured
 * @property bool $is_popular
 * @property list<string>|null $tags
 * @property string|null $tier
 * @property BookStatus $status
 * @property BookAccessLevel $access_level
 * @property Carbon|null $source_created_at
 * @property Carbon|null $managed_at
 * @property array<string, mixed>|null $ai_profile What the AI knows about this book, reused by every summary draft.
 * @property string|null $ai_profile_signature
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Category $category
 * @property-read SubCategory|null $subCategory
 */
#[Fillable([
    'slug',
    'title',
    'author',
    'category_id',
    'sub_category_id',
    'cover_image_path',
    'rating',
    'rating_count',
    'is_featured',
    'is_popular',
    'tags',
    'tier',
    'status',
    'access_level',
    'source_created_at',
])]
#[Hidden(['cover_image_path'])]
#[Appends(['cover_url'])]
class Book extends Model
{
    /** @use HasFactory<BookFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::deleting(fn (Book $book) => CommentPhoto::deleteFilesOf(CommentPhoto::query()->whereHas('comment', fn ($query) => $query->where('book_id', $book->id))));
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<SubCategory, $this>
     */
    public function subCategory(): BelongsTo
    {
        return $this->belongsTo(SubCategory::class);
    }

    /**
     * @return BelongsToMany<Author, $this>
     */
    public function authors(): BelongsToMany
    {
        return $this->belongsToMany(Author::class)->withPivot('position')->withTimestamps()->orderByPivot('position');
    }

    /**
     * Summary versions (duration × language) of this book.
     *
     * @return HasManyThrough<SummaryTranslation, Summary, $this>
     */
    public function summaryTranslations(): HasManyThrough
    {
        return $this->hasManyThrough(SummaryTranslation::class, Summary::class);
    }

    /**
     * AI drafts for any duration of this book.
     *
     * @return HasManyThrough<SummaryDraft, Summary, $this>
     */
    public function summaryDrafts(): HasManyThrough
    {
        return $this->hasManyThrough(SummaryDraft::class, Summary::class);
    }

    /**
     * @return HasMany<BookTranslation, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(BookTranslation::class);
    }

    /**
     * @return HasMany<Summary, $this>
     */
    public function summaries(): HasMany
    {
        return $this->hasMany(Summary::class);
    }

    public function hasPublishedSummary(): bool
    {
        return SummaryTranslation::query()
            ->where('status', SummaryStatus::Published)
            ->whereHas('summary', fn ($query) => $query->whereBelongsTo($this))
            ->exists();
    }

    /**
     * A published book must always have something to read.
     */
    public function unpublishIfEmpty(): void
    {
        if ($this->status === BookStatus::Published && ! $this->hasPublishedSummary()) {
            $this->update(['status' => BookStatus::Draft]);
        }
    }

    /**
     * The public URL of the locally stored cover.
     *
     * @return Attribute<string|null, never>
     */
    protected function coverUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->cover_image_path === null
            ? null
            : Storage::disk('public')->url($this->cover_image_path));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rating' => 'decimal:2',
            'rating_count' => 'integer',
            'is_featured' => 'boolean',
            'is_popular' => 'boolean',
            'tags' => 'array',
            'status' => BookStatus::class,
            'access_level' => BookAccessLevel::class,
            'source_created_at' => 'datetime',
            'managed_at' => 'datetime',
            'ai_profile' => 'array',
        ];
    }
}
