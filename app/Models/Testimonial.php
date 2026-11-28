<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * A reader quote shown in the app, written per content language.
 *
 * @property int $id
 * @property string $name
 * @property array<string, string|null>|null $role
 * @property array<string, string|null> $quote
 * @property string|null $avatar_path
 * @property-read string|null $avatar_url
 * @property int|null $rating
 * @property bool $is_active
 * @property int $sort_order
 */
#[Fillable(['name', 'role', 'quote', 'avatar_path', 'rating', 'is_active', 'sort_order'])]
#[Hidden(['avatar_path'])]
#[Appends(['avatar_url'])]
class Testimonial extends Model
{
    /**
     * The public URL of the reader's photo.
     *
     * @return Attribute<string|null, never>
     */
    protected function avatarUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->avatar_path === null ? null : Storage::disk('public')->url($this->avatar_path));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => 'array',
            'quote' => 'array',
            'rating' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
