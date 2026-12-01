<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int $book_id
 * @property string $body
 * @property bool $is_hidden
 * @property Carbon|null $created_at
 * @property-read User $user
 * @property-read Book $book
 */
#[Fillable(['user_id', 'book_id', 'body', 'is_hidden'])]
class BookComment extends Model
{
    /**
     * This many reports hide a comment until an admin has looked at it.
     */
    public const int REPORTS_TO_HIDE = 3;

    protected static function booted(): void
    {
        static::deleting(fn (BookComment $comment) => CommentPhoto::deleteFilesOf(CommentPhoto::query()->where('book_comment_id', $comment->id)));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Book, $this>
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /**
     * @return HasMany<CommentPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(CommentPhoto::class);
    }

    /**
     * @return HasMany<CommentReaction, $this>
     */
    public function reactions(): HasMany
    {
        return $this->hasMany(CommentReaction::class);
    }

    /**
     * @return HasMany<CommentReport, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(CommentReport::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_hidden' => 'boolean'];
    }

    /**
     * Comments this reader may see: not hidden, from active users they have not blocked, and with something to show.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, ?User $reader): void
    {
        $query->where('is_hidden', false)
            ->where(fn ($query) => $query
                ->where('body', '!=', '')
                ->orWhereHas('photos', fn ($query) => $query->whereNotNull('approved_at'))
                ->when($reader !== null, fn ($query) => $query->orWhere('user_id', $reader->id)))
            ->whereHas('user', fn ($query) => $query->whereNull('deactivated_at'))
            ->when($reader !== null, fn ($query) => $query->whereNotIn('user_id', UserBlock::query()->select('blocked_user_id')->where('user_id', $reader->id)));
    }
}
