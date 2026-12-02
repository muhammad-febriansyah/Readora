<?php

use App\Enums\SettingGroup;
use App\Models\AiTopUpPackage;
use App\Models\Order;
use App\Models\User;
use App\Repositories\SettingRepository;
use App\Services\Ai\AiTokenWallet;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

/**
 * @return array<string, mixed>
 */
function topUpPayload(array $overrides = []): array
{
    return ['name' => 'Paket Hemat', 'tokens' => 500, 'price' => 45000, 'compare_at_price' => 60000, 'sort_order' => 2, 'is_active' => '1', ...$overrides];
}

test('non admins cannot manage ai top-ups', function () {
    $package = AiTopUpPackage::factory()->create();
    $this->actingAs(User::factory()->create());

    $this->get(route('admin.ai-top-ups.index'))->assertForbidden();
    $this->post(route('admin.ai-top-ups.store'), topUpPayload())->assertForbidden();
    $this->put(route('admin.ai-top-ups.update', $package), topUpPayload())->assertForbidden();
    $this->delete(route('admin.ai-top-ups.destroy', $package))->assertForbidden();
    $this->get(route('admin.ai-token-costs.edit'))->assertForbidden();
    $this->put(route('admin.ai-token-costs.update'), ['assistant_message' => 5, 'deep_dive' => 5])->assertForbidden();

    expect(AiTopUpPackage::query()->pluck('id')->all())->toBe([$package->id]);
});

test('admins can create a package with an automatic slug', function () {
    $this->post(route('admin.ai-top-ups.store'), topUpPayload())->assertRedirect(route('admin.ai-top-ups.index'));

    $package = AiTopUpPackage::query()->where('slug', 'paket-hemat')->firstOrFail();

    expect($package)->tokens->toBe(500)->price->toBe(45000)->compare_at_price->toBe(60000)->sort_order->toBe(2)->is_active->toBeTrue();
});

test('admins can update and deactivate a package', function () {
    $package = AiTopUpPackage::factory()->create(['slug' => 'paket-hemat']);

    $this->put(route('admin.ai-top-ups.update', $package), topUpPayload(['slug' => 'paket-hemat', 'tokens' => 750, 'is_active' => '0']))->assertSessionHasNoErrors();

    expect($package->refresh())->tokens->toBe(750)->is_active->toBeFalse();
});

test('admins can delete a package', function () {
    $package = AiTopUpPackage::factory()->create();

    $this->delete(route('admin.ai-top-ups.destroy', $package))->assertRedirect(route('admin.ai-top-ups.index'));

    $this->assertModelMissing($package);
});

test('packages are validated', function (array $payload, string $field) {
    AiTopUpPackage::factory()->create(['slug' => 'sudah-ada']);

    $this->post(route('admin.ai-top-ups.store'), topUpPayload($payload))->assertSessionHasErrors($field);

    expect(AiTopUpPackage::query()->count())->toBe(1);
})->with([
    'no tokens' => [['tokens' => 0], 'tokens'],
    'too many tokens' => [['tokens' => 1000001], 'tokens'],
    'too cheap' => [['price' => 999], 'price'],
    'compare price not above price' => [['compare_at_price' => 45000], 'compare_at_price'],
    'duplicate slug' => [['slug' => 'sudah-ada'], 'slug'],
]);

test('the list can be searched and sorted', function () {
    AiTopUpPackage::factory()->create(['name' => 'Hemat Kecil', 'tokens' => 100]);
    AiTopUpPackage::factory()->create(['name' => 'Hemat Besar', 'tokens' => 900]);
    AiTopUpPackage::factory()->create(['name' => 'Lainnya', 'tokens' => 500]);

    $this->get(route('admin.ai-top-ups.index', ['search' => 'hemat', 'sort' => 'tokens', 'direction' => 'desc']))
        ->assertInertia(fn (Assert $page) => $page->component('admin/ai-top-ups/index')
            ->has('packages.data', 2)
            ->where('packages.data.0.name', 'Hemat Besar')
            ->where('packages.data.1.name', 'Hemat Kecil'));
});

test('token costs start at their defaults and can be changed, including to free', function () {
    $this->get(route('admin.ai-token-costs.edit'))->assertInertia(fn (Assert $page) => $page->component('admin/ai-token-costs/edit')
        ->where('features.0.key', 'assistant_message')->where('features.0.cost', 1)
        ->where('features.1.key', 'deep_dive')->where('features.1.cost', 0));

    $this->put(route('admin.ai-token-costs.update'), ['assistant_message' => '0', 'deep_dive' => '10'])->assertSessionHasNoErrors()->assertRedirect(route('admin.ai-token-costs.edit'));

    $this->get(route('admin.ai-token-costs.edit'))->assertInertia(fn (Assert $page) => $page->where('features.0.cost', 0)->where('features.1.cost', 10));
});

test('changing token costs keeps the other ai settings', function () {
    app(SettingRepository::class)->save(SettingGroup::Ai, ['assistant_daily_limit' => 7]);

    $this->put(route('admin.ai-token-costs.update'), ['assistant_message' => 3, 'deep_dive' => 0])->assertSessionHasNoErrors();

    expect(app(SettingRepository::class)->group(SettingGroup::Ai)['assistant_daily_limit'])->toBe(7);
});

test('token costs are validated', function (mixed $cost) {
    $this->put(route('admin.ai-token-costs.update'), ['assistant_message' => $cost, 'deep_dive' => 0])->assertSessionHasErrors('assistant_message');
})->with(['negative' => -1, 'too high' => 10001, 'decimal' => 1.5, 'empty' => '']);

test('a package that was bought cannot be deleted', function () {
    $order = Order::factory()->topUp()->create();

    $this->delete(route('admin.ai-top-ups.destroy', $order->aiTopUpPackage))->assertRedirect();

    $this->assertModelExists($order->aiTopUpPackage);
});

test('top-up orders show in the order pages, the user page, and the report', function () {
    $order = Order::factory()->paid()->topUp(500)->create(['total' => 45000, 'subtotal' => 45000]);
    $order->aiTopUpPackage->update(['name' => 'Paket Hemat']);
    app(AiTokenWallet::class)->creditPurchase($order);

    $this->get(route('admin.orders.index'))->assertInertia(fn (Assert $page) => $page->where('orders.data.0.plan', 'Paket Hemat'));
    $this->get(route('admin.orders.show', $order))->assertInertia(fn (Assert $page) => $page->where('order.is_top_up', true)->where('order.ai_tokens', 500));
    $this->get(route('admin.users.show', $order->user))->assertInertia(fn (Assert $page) => $page
        ->where('orders.0.plan', 'Paket Hemat')
        ->where('aiTokens.balance', 500)
        ->where('aiTokens.transactions.0.order.order_number', $order->order_number));
    $this->get(route('admin.reports.transactions'))->assertInertia(fn (Assert $page) => $page
        ->where('byPlan', [['name' => 'Paket Hemat', 'orders' => 1, 'revenue' => 45000]])
        ->where('transactions.data.0.plan', 'Paket Hemat'));
    expect($this->get(route('admin.reports.transactions.export'))->streamedContent())->toContain('Paket Hemat');
});

test('price errors are written in rupiah', function (string $routeName, array $payload, string $field, string $message) {
    $this->post(route($routeName), $payload)->assertSessionHasErrors([$field => $message]);
})->with([
    'top-up too cheap' => ['admin.ai-top-ups.store', ['name' => 'A', 'tokens' => 1, 'price' => 999], 'price', 'Kolom harga harus minimal Rp 1.000.'],
    'top-up too expensive' => ['admin.ai-top-ups.store', ['name' => 'A', 'tokens' => 1, 'price' => 100000001], 'price', 'Kolom harga tidak boleh lebih dari Rp 100.000.000.'],
    'top-up compare price' => ['admin.ai-top-ups.store', ['name' => 'A', 'tokens' => 1, 'price' => 45000, 'compare_at_price' => 45000], 'compare_at_price', 'Kolom harga coret harus lebih dari Rp 45.000.'],
    'plan compare price' => ['admin.plans.store', ['name' => 'A', 'seats' => 1, 'price' => 99500, 'compare_at_price' => 1], 'compare_at_price', 'Kolom harga coret harus lebih dari Rp 99.500.'],
    'fixed coupon' => ['admin.coupons.store', ['code' => 'A', 'type' => 'fixed', 'value' => 100000001], 'value', 'Kolom nilai tidak boleh lebih dari Rp 100.000.000.'],
    'percent coupon stays a percentage' => ['admin.coupons.store', ['code' => 'A', 'type' => 'percent', 'value' => 101], 'value', 'Kolom nilai tidak boleh lebih dari 100%.'],
]);
