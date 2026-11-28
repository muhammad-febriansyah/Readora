<?php

namespace App\Models;

use App\Enums\FaqCategory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A frequently asked question with its answer per content language.
 *
 * @property int $id
 * @property FaqCategory $category
 * @property array<string, string|null> $question
 * @property array<string, string|null> $answer
 * @property bool $is_active
 * @property int $sort_order
 */
#[Fillable(['category', 'question', 'answer', 'is_active', 'sort_order'])]
class Faq extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => FaqCategory::class,
            'question' => 'array',
            'answer' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
