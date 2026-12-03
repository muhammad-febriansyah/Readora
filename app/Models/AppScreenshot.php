<?php

namespace App\Models;

use Database\Factories\AppScreenshotFactory;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * A screenshot of the mobile app shown on the public website.
 *
 * @property int $id
 * @property array<string, string> $title Text per language code; Indonesian is always filled.
 * @property array<string, string>|null $caption
 * @property string $image_path
 * @property-read string $image_url
 * @property bool $is_active
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['title', 'caption', 'image_path', 'is_active', 'sort_order'])]
#[Hidden(['image_path'])]
#[Appends(['image_url'])]
class AppScreenshot extends Model
{
    /** @use HasFactory<AppScreenshotFactory> */
    use HasFactory;

    /**
     * The title in a language, else in Indonesian.
     */
    public function titleIn(string $locale): string
    {
        return $this->title[$locale] ?? $this->title['id'] ?? (string) collect($this->title)->filter()->first();
    }

    /**
     * The caption in a language, else in Indonesian; null when there is none.
     */
    public function captionIn(string $locale): ?string
    {
        $caption = $this->caption ?? [];

        return $caption[$locale] ?? $caption['id'] ?? collect($caption)->filter()->first();
    }

    /**
     * The public URL of the image.
     *
     * @return Attribute<string, never>
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn (): string => Storage::disk('public')->url($this->image_path));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'title' => 'array',
            'caption' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
