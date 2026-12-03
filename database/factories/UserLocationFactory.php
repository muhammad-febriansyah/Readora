<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\UserLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserLocation>
 */
class UserLocationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $place = fake()->randomElement([
            ['Kota Bandung', 'Jawa Barat'],
            ['Kabupaten Sleman', 'Daerah Istimewa Yogyakarta'],
            ['Kota Surabaya', 'Jawa Timur'],
            ['Kota Medan', 'Sumatera Utara'],
        ]);

        return [
            'user_id' => User::factory(),
            'city' => $place[0],
            'province' => $place[1],
            'country' => 'Indonesia',
            'country_code' => 'ID',
        ];
    }
}
