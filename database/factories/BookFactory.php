<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->sentence(3);

        return [
            'slug' => Str::slug($title),
            'title' => $title,
            'author' => fake()->name(),
            'category_id' => Category::factory(),
            'sub_category_id' => null,
            'rating' => fake()->randomFloat(2, 3, 5),
            'rating_count' => fake()->numberBetween(0, 500),
            'is_featured' => false,
            'is_popular' => false,
            'tags' => fake()->words(3),
            'tier' => fake()->randomElement(['iconic', 'mainstream', 'hidden_gem', 'underrated']),
            'source_created_at' => now()->subMonth(),
        ];
    }
}
