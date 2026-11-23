<?php

namespace Database\Factories;

use App\Enums\ContentLocale;
use App\Enums\SummaryStatus;
use App\Models\Summary;
use App\Models\SummaryTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SummaryTranslation>
 */
class SummaryTranslationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'summary_id' => Summary::factory(),
            'locale' => ContentLocale::Indonesian,
            'status' => SummaryStatus::Draft,
            'word_count' => 0,
            'published_at' => null,
        ];
    }

    /**
     * Indicate that the translation is published.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => SummaryStatus::Published,
            'published_at' => now(),
        ]);
    }
}
