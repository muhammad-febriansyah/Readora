<?php

namespace Database\Factories;

use App\Models\SummaryChapter;
use App\Models\SummaryTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SummaryChapter>
 */
class SummaryChapterFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'summary_translation_id' => SummaryTranslation::factory(),
            'position' => 1,
            'title' => fake()->sentence(3),
            'content' => fake()->paragraphs(2, true),
        ];
    }
}
