<?php

namespace App\Models;

use App\Enums\ContentPageType;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property ContentPageType $type
 * @property string $slug
 * @property string|null $cover_image_path
 * @property-read string|null $cover_url
 * @property bool $is_published
 * @property int $views_count
 * @property Carbon|null $published_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['type', 'slug', 'cover_image_path', 'is_published', 'published_at'])]
#[Hidden(['cover_image_path'])]
#[Appends(['cover_url'])]
class ContentPage extends Model
{
    /**
     * Legal pages the mobile apps link to, which must always exist.
     *
     * @var list<string>
     */
    public const array REQUIRED_SLUGS = ['privacy', 'terms', 'refund'];

    /**
     * @return HasMany<ContentPageTranslation, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(ContentPageTranslation::class);
    }

    public function isRequired(): bool
    {
        return $this->type === ContentPageType::Page && in_array($this->slug, self::REQUIRED_SLUGS, true);
    }

    /**
     * The public URL of the cover image.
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
            'type' => ContentPageType::class,
            'is_published' => 'boolean',
            'views_count' => 'integer',
            'published_at' => 'datetime',
        ];
    }
}
