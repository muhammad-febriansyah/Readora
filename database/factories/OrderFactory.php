<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\AiTopUpPackage;
use App\Models\MembershipPlan;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_number' => 'RDR'.Str::upper(Str::random(16)),
            'user_id' => User::factory(),
            'membership_plan_id' => MembershipPlan::factory(),
            'subtotal' => 100000,
            'discount' => 0,
            'total' => 100000,
            'currency' => 'IDR',
            'status' => OrderStatus::Pending,
            'expires_at' => now()->addDay(),
        ];
    }

    /**
     * Indicate that the order has been paid.
     */
    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::Paid,
            'paid_at' => now(),
        ]);
    }

    /**
     * Indicate that the order buys AI tokens instead of a membership.
     */
    public function topUp(int $tokens = 100): static
    {
        return $this->state(fn (array $attributes) => [
            'membership_plan_id' => null,
            'ai_top_up_package_id' => AiTopUpPackage::factory()->state(['tokens' => $tokens]),
            'ai_tokens' => $tokens,
        ]);
    }
}
