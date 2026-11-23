<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Summary;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Summary>
 */
class SummaryFactory extends Factory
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
            'duration_minutes' => 5,
        ];
    }
}
