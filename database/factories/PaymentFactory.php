<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'provider' => 'singapay',
            'provider_reference' => 'RDR'.Str::upper(Str::random(16)),
            'payment_url' => fake()->url(),
            'amount' => 100000,
            'status' => PaymentStatus::Pending,
            'expires_at' => now()->addDay(),
        ];
    }
}
