<?php

namespace Database\Factories;

use App\Enums\ContentLocale;
use App\Models\SubCategory;
use App\Models\SubCategoryTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubCategoryTranslation>
 */
class SubCategoryTranslationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sub_category_id' => SubCategory::factory(),
            'locale' => ContentLocale::Indonesian,
            'name' => fake()->unique()->words(2, true),
            'description' => fake()->sentence(),
        ];
    }
}
