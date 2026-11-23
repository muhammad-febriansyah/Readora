<?php

namespace App\Models;

use Database\Factories\AuthorFactory;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string|null $photo_path
 * @property-read string|null $photo_url
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['slug', 'name', 'photo_path'])]
#[Hidden(['photo_path'])]
#[Appends(['photo_url'])]
class Author extends Model
{
    /** @use HasFactory<AuthorFactory> */
    use HasFactory;

    public const string PHOTO_DISK = 'public';

    /**
     * Build the stable slug used to match an author name.
     */
    public static function slugFor(string $name): string
    {
        return Str::slug($name) ?: 'penulis-'.substr(md5($name), 0, 10);
    }

    /**
     * @return BelongsToMany<Book, $this>
     */
    public function books(): BelongsToMany
    {
        return $this->belongsToMany(Book::class)->withPivot('position')->withTimestamps();
    }

    /**
     * @return HasMany<AuthorTranslation, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(AuthorTranslation::class);
    }

    /**
     * The public URL of the author's photo.
     *
     * @return Attribute<string|null, never>
     */
    protected function photoUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->photo_path === null
            ? null
            : Storage::disk(self::PHOTO_DISK)->url($this->photo_path));
    }
}
