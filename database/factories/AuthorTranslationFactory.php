<?php

namespace Database\Factories;

use App\Enums\ContentLocale;
use App\Models\Author;
use App\Models\AuthorTranslation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuthorTranslation>
 */
class AuthorTranslationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'author_id' => Author::factory(),
            'locale' => ContentLocale::Indonesian,
            'bio' => fake()->paragraph(),
        ];
    }
}
