<?php

namespace Database\Factories;

use App\Enums\ContentLocale;
use App\Models\Book;
use App\Models\BookTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookTranslation>
 */
class BookTranslationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'book_id' => Book::factory(),
            'locale' => ContentLocale::Indonesian,
            'title' => fake()->sentence(3),
            'overview' => fake()->paragraph(),
            'learning_points' => fake()->sentences(3),
            'author_bio' => fake()->paragraph(),
            'tags' => fake()->words(2),
        ];
    }
}
