<?php

use App\Enums\CouponType;
use App\Enums\MembershipStatus;
use App\Enums\OrderStatus;
use App\Enums\RefundStatus;
use App\Models\Coupon;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\Order;
use App\Models\RefundRequest;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
});

test('non admins cannot open sales pages', function (string $routeName) {
    $this->actingAs(User::factory()->create())->get(route($routeName))->assertForbidden();
})->with(['admin.plans.index', 'admin.coupons.index', 'admin.orders.index', 'admin.refunds.index']);

test('admins can create and update a plan', function () {
    $this->post(route('admin.plans.store'), [
        'name' => 'Lifetime Solo',
        'price' => 99500,
        'compare_at_price' => 650000,
        'seats' => 1,
        'is_active' => '1',
    ])->assertRedirect();

    $plan = MembershipPlan::query()->where('slug', 'lifetime-solo')->firstOrFail();

    expect($plan->price)->toBe(99500)->and($plan->duration_days)->toBeNull();

    $this->put(route('admin.plans.update', $plan), ['name' => 'Lifetime Solo', 'slug' => 'lifetime-solo', 'price' => 120000, 'seats' => 1])->assertRedirect();

    expect($plan->refresh()->price)->toBe(120000)->and($plan->is_active)->toBeFalse();
});

test('plan prices are validated', function (array $payload, string $field) {
    $this->post(route('admin.plans.store'), ['name' => 'Paket', 'price' => 100000, 'seats' => 1, ...$payload])->assertSessionHasErrors($field);
})->with([
    'too cheap' => [['price' => 500], 'price'],
    'compare below price' => [['compare_at_price' => 50000], 'compare_at_price'],
    'no seats' => [['seats' => 0], 'seats'],
]);

test('purchased plans cannot be deleted', function () {
    $plan = MembershipPlan::factory()->create();
    Order::factory()->create(['membership_plan_id' => $plan->id]);

    $this->delete(route('admin.plans.destroy', $plan))->assertRedirect();

    expect(MembershipPlan::query()->whereKey($plan->id)->exists())->toBeTrue();
});

test('changing a plan price does not change existing orders', function () {
    $plan = MembershipPlan::factory()->create(['price' => 100000]);
    $order = Order::factory()->create(['membership_plan_id' => $plan->id, 'total' => 100000]);

    $this->put(route('admin.plans.update', $plan), ['name' => $plan->name, 'slug' => $plan->slug, 'price' => 200000, 'seats' => 1])->assertRedirect();

    expect($order->refresh()->total)->toBe(100000);
});

test('admins can create a coupon with a normalized code', function () {
    $this->post(route('admin.coupons.store'), ['code' => 'hemat10', 'type' => 'percent', 'value' => 10, 'is_active' => '1'])->assertRedirect();

    expect(Coupon::query()->where('code', 'HEMAT10')->exists())->toBeTrue();
});

test('percent coupons cannot exceed one hundred', function () {
    $this->post(route('admin.coupons.store'), ['code' => 'BESAR', 'type' => CouponType::Percent->value, 'value' => 101])->assertSessionHasErrors('value');
});

test('used coupons cannot be deleted', function () {
    $coupon = Coupon::factory()->create();
    Order::factory()->create(['coupon_id' => $coupon->id]);

    $this->delete(route('admin.coupons.destroy', $coupon))->assertRedirect();

    expect(Coupon::query()->whereKey($coupon->id)->exists())->toBeTrue();
});

test('admins can filter orders and open details', function () {
    $paid = Order::factory()->paid()->create();
    Order::factory()->create();

    $this->get(route('admin.orders.index', ['status' => 'paid']))
        ->assertInertia(fn (Assert $page) => $page->component('admin/orders/index')->has('orders.data', 1)->where('orders.data.0.id', $paid->id));

    $this->get(route('admin.orders.show', $paid))
        ->assertInertia(fn (Assert $page) => $page->component('admin/orders/show')->where('order.order_number', $paid->order_number));
});

test('orders of deleted accounts still open', function () {
    $order = Order::factory()->paid()->create();
    $order->user->delete();

    $this->get(route('admin.orders.show', $order))->assertOk();
    $this->get(route('admin.orders.index'))->assertOk();
});

test('approving a refund revokes access and marks the order', function () {
    $user = User::factory()->create();
    $order = Order::factory()->paid()->for($user)->create();
    $membership = Membership::factory()->for($user)->create(['order_id' => $order->id]);
    $refund = RefundRequest::factory()->for($order)->for($user)->create();

    $this->post(route('admin.refunds.approve', $refund), ['admin_note' => 'Sudah ditransfer'])->assertRedirect();

    expect($refund->refresh()->status)->toBe(RefundStatus::Approved)
        ->and($refund->processed_by)->toBe($this->admin->id)
        ->and($order->refresh()->status)->toBe(OrderStatus::Refunded)
        ->and($membership->refresh()->status)->toBe(MembershipStatus::Revoked)
        ->and($user->hasActiveMembership())->toBeFalse();
});

test('rejecting a refund needs a note and keeps access', function () {
    $user = User::factory()->create();
    $order = Order::factory()->paid()->for($user)->create();
    Membership::factory()->for($user)->create(['order_id' => $order->id]);
    $refund = RefundRequest::factory()->for($order)->for($user)->create();

    $this->post(route('admin.refunds.reject', $refund), [])->assertSessionHasErrors('admin_note');
    $this->post(route('admin.refunds.reject', $refund), ['admin_note' => 'Di luar ketentuan'])->assertRedirect();

    expect($refund->refresh()->status)->toBe(RefundStatus::Rejected)
        ->and($order->refresh()->status)->toBe(OrderStatus::Paid)
        ->and($user->hasActiveMembership())->toBeTrue();
});

test('a resolved refund cannot be processed again', function () {
    $refund = RefundRequest::factory()->create(['status' => RefundStatus::Rejected]);

    $this->post(route('admin.refunds.approve', $refund))->assertSessionHasErrors('refund');

    expect($refund->refresh()->status)->toBe(RefundStatus::Rejected);
});
