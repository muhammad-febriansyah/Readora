<?php

namespace Database\Factories;

use App\Models\AiTopUpPackage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<AiTopUpPackage>
 */
class AiTopUpPackageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'slug' => Str::slug($name),
            'name' => ucfirst($name),
            'tokens' => 100,
            'price' => 25000,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
