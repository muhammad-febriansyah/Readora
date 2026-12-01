<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * A photo in a comment. Until it is approved only its author sees it.
 *
 * @property int $id
 * @property int $book_comment_id
 * @property string $path
 * @property-read string $url
 * @property int $width
 * @property int $height
 * @property Carbon|null $approved_at
 * @property-read BookComment $comment
 */
#[Fillable(['book_comment_id', 'path', 'width', 'height', 'approved_at'])]
class CommentPhoto extends Model
{
    public const string DISK = 'public';

    /**
     * Remove the files of photos that are about to be deleted, also by a cascade in the database.
     *
     * @param  Builder<self>  $photos
     */
    public static function deleteFilesOf(Builder $photos): void
    {
        $paths = $photos->pluck('path')->all();

        if ($paths !== []) {
            DB::afterCommit(fn () => Storage::disk(self::DISK)->delete($paths));
        }
    }

    protected static function booted(): void
    {
        static::deleted(function (CommentPhoto $photo): void {
            DB::afterCommit(fn () => Storage::disk(self::DISK)->delete($photo->path));
        });
    }

    /**
     * @return BelongsTo<BookComment, $this>
     */
    public function comment(): BelongsTo
    {
        return $this->belongsTo(BookComment::class, 'book_comment_id');
    }

    /**
     * @return Attribute<string, never>
     */
    protected function url(): Attribute
    {
        return Attribute::get(fn (): string => Storage::disk(self::DISK)->url($this->path));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['width' => 'integer', 'height' => 'integer', 'approved_at' => 'datetime'];
    }
}
