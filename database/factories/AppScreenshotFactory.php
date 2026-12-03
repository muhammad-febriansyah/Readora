<?php

namespace Database\Factories;

use App\Models\AppScreenshot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AppScreenshot>
 */
class AppScreenshotFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => ['id' => fake()->words(2, true)],
            'caption' => ['id' => fake()->sentence()],
            'image_path' => 'app-screenshots/'.fake()->uuid().'.webp',
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
