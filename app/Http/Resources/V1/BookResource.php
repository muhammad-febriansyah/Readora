<?php

namespace App\Http\Resources\V1;

use App\Models\Author;
use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Book
 */
class BookResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->translations->first()->title ?? $this->title,
            'cover_url' => $this->cover_url,
            // A plain array, so cached copies of this resource keep the authors.
            'authors' => $this->authors->map(fn (Author $author): array => [
                'slug' => $author->slug,
                'name' => $author->name,
            ])->values()->all(),
            'category' => [
                'id' => $this->category->id,
                'name' => $this->category->translations->first()->name ?? $this->category->name,
            ],
            'sub_category' => $this->subCategory === null ? null : [
                'id' => $this->subCategory->id,
                'name' => $this->subCategory->translations->first()->name ?? $this->subCategory->name,
            ],
            'rating' => $this->rating === null ? null : (float) $this->rating,
            'rating_count' => $this->rating_count,
            'access_level' => $this->access_level->value,
            'is_featured' => $this->is_featured,
            'is_popular' => $this->is_popular,
            'tier' => $this->tier,
            'is_saved' => $this->whenHas('is_saved'),
        ];
    }
}
