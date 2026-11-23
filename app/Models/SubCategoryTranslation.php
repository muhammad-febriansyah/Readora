<?php

namespace App\Models;

use App\Enums\ContentLocale;
use Database\Factories\SubCategoryTranslationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $sub_category_id
 * @property ContentLocale $locale
 * @property string $name
 * @property string|null $description
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read SubCategory $subCategory
 */
#[Fillable(['sub_category_id', 'locale', 'name', 'description'])]
class SubCategoryTranslation extends Model
{
    /** @use HasFactory<SubCategoryTranslationFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<SubCategory, $this>
     */
    public function subCategory(): BelongsTo
    {
        return $this->belongsTo(SubCategory::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['locale' => ContentLocale::class];
    }
}
