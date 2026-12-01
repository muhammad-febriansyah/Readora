<?php

use App\Models\Coupon;
use App\Models\MembershipPlan;
use App\Models\Order;
use App\Models\User;

beforeEach(fn () => $this->withHeader('Accept-Language', 'id'));

test('a coupon shows the new price without ordering anything', function () {
    $plan = MembershipPlan::factory()->create(['price' => 100000, 'is_active' => true]);
    Coupon::factory()->create(['code' => 'HEMAT20', 'type' => 'percent', 'value' => 20]);

    $this->actingAs(User::factory()->create(), 'sanctum')
        ->postJson(route('api.v1.coupons.check'), ['plan' => $plan->slug, 'coupon' => ' hemat20 '])
        ->assertOk()
        ->assertExactJson(['data' => ['code' => 'HEMAT20', 'subtotal' => 100000, 'discount' => 20000, 'total' => 80000]]);

    expect(Order::query()->count())->toBe(0);
});

test('a coupon that cannot be used is refused', function (array $attributes) {
    $plan = MembershipPlan::factory()->create(['is_active' => true]);
    Coupon::factory()->create(['code' => 'LAMA', ...$attributes]);

    $this->actingAs(User::factory()->create(), 'sanctum')
        ->postJson(route('api.v1.coupons.check'), ['plan' => $plan->slug, 'coupon' => 'LAMA'])
        ->assertJsonValidationErrors(['coupon' => 'Kupon tidak valid atau sudah habis.']);
})->with([
    'inactive' => [['is_active' => false]],
    'expired' => [['expires_at' => '2020-01-01']],
    'another code' => [['code' => 'BARU']],
]);

test('guests and inactive plans cannot check coupons', function () {
    $plan = MembershipPlan::factory()->create(['is_active' => false]);

    $this->postJson(route('api.v1.coupons.check'))->assertUnauthorized();

    $this->actingAs(User::factory()->create(), 'sanctum')
        ->postJson(route('api.v1.coupons.check'), ['plan' => $plan->slug, 'coupon' => 'X'])
        ->assertJsonValidationErrors('plan');
});
