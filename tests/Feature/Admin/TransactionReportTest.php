<?php

use App\Enums\OrderStatus;
use App\Models\Coupon;
use App\Models\MembershipPlan;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->withHeader('Accept-Language', 'id'));

/**
 * @return array{yearly: MembershipPlan, monthly: MembershipPlan}
 */
function transactionsInNovember(): array
{
    $yearly = MembershipPlan::factory()->create(['name' => 'Tahunan']);
    $monthly = MembershipPlan::factory()->create(['name' => 'Bulanan']);
    $coupon = Coupon::factory()->create(['code' => 'HEMAT']);
    $reader = User::factory()->create(['name' => 'Rina', 'email' => 'rina@contoh.test']);

    Order::factory()->paid()->for($yearly, 'plan')->for($reader)->for($coupon)->create(['order_number' => 'RDR-A', 'subtotal' => 300000, 'discount' => 30000, 'total' => 270000, 'created_at' => '2026-11-03 10:00:00']);
    Order::factory()->paid()->for($monthly, 'plan')->create(['order_number' => 'RDR-B', 'subtotal' => 50000, 'total' => 50000, 'created_at' => '2026-11-03 12:00:00']);
    Order::factory()->for($monthly, 'plan')->create(['order_number' => 'RDR-C', 'status' => OrderStatus::Refunded, 'subtotal' => 50000, 'total' => 50000, 'created_at' => '2026-11-05 09:00:00']);
    Order::factory()->for($monthly, 'plan')->create(['order_number' => 'RDR-D', 'status' => OrderStatus::Expired, 'created_at' => '2026-11-06 09:00:00']);
    Order::factory()->for($monthly, 'plan')->create(['order_number' => 'RDR-E', 'created_at' => '2026-11-07 09:00:00']);
    Order::factory()->paid()->for($monthly, 'plan')->create(['order_number' => 'RDR-OLD', 'created_at' => '2026-10-30 09:00:00']);

    return compact('yearly', 'monthly');
}

test('non admins cannot see or export the transaction report', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('admin.reports.transactions'))->assertForbidden();
    $this->get(route('admin.reports.transactions.export'))->assertForbidden();
});

test('the report totals, trend, and breakdowns cover only the chosen range', function () {
    transactionsInNovember();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.reports.transactions', ['from' => '2026-11-01', 'to' => '2026-11-07']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/reports/transactions')
            ->where('summary', [
                'orders' => 5, 'paid' => 2, 'pending' => 1, 'unpaid' => 1, 'refunded' => 1,
                'gross' => 400000, 'discount' => 30000, 'net' => 320000, 'refunded_amount' => 50000,
                'average' => 160000, 'conversion' => 60,
            ])
            ->where('trend.granularity', 'day')
            ->has('trend.series', 7)
            ->where('trend.series.2', ['date' => '2026-11-03', 'revenue' => 320000, 'orders' => 2, 'refunded' => 0])
            ->where('byPlan', [['name' => 'Tahunan', 'orders' => 1, 'revenue' => 270000], ['name' => 'Bulanan', 'orders' => 1, 'revenue' => 50000]])
            ->where('byCoupon', [['code' => 'HEMAT', 'orders' => 1, 'discount' => 30000, 'revenue' => 270000]])
            ->where('transactions.total', 5)
            ->where('transactions.data.0.order_number', 'RDR-E'));
});

test('the report can be filtered by status, plan, and customer', function () {
    ['yearly' => $yearly] = transactionsInNovember();
    $this->actingAs(User::factory()->admin()->create());
    $range = ['from' => '2026-11-01', 'to' => '2026-11-30'];

    $this->get(route('admin.reports.transactions', [...$range, 'status' => 'paid']))->assertInertia(fn (Assert $page) => $page->where('summary.orders', 2));
    $this->get(route('admin.reports.transactions', [...$range, 'plan' => $yearly->id]))->assertInertia(fn (Assert $page) => $page->where('summary.net', 270000));
    $this->get(route('admin.reports.transactions', [...$range, 'search' => 'rina@']))->assertInertia(fn (Assert $page) => $page->where('transactions.data.0.order_number', 'RDR-A')->where('transactions.total', 1));
});

test('long ranges are grouped per month and ranges are validated', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('admin.reports.transactions', ['from' => '2026-01-01', 'to' => '2026-11-30']))
        ->assertInertia(fn (Assert $page) => $page->where('trend.granularity', 'month')->has('trend.series', 11));
    $this->get(route('admin.reports.transactions', ['from' => '2026-11-10', 'to' => '2026-11-01']))->assertSessionHasErrors(['to' => 'Tanggal akhir harus sama atau setelah tanggal awal.']);
    $this->get(route('admin.reports.transactions', ['from' => '2024-01-01', 'to' => '2026-11-30']))->assertSessionHasErrors('from');
});

test('the export streams the filtered transactions as csv', function () {
    transactionsInNovember();
    Payment::factory()->create(['order_id' => Order::query()->where('order_number', 'RDR-A')->value('id'), 'provider' => 'singapay']);

    $response = $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.reports.transactions.export', ['from' => '2026-11-01', 'to' => '2026-11-30', 'status' => 'paid']))
        ->assertOk()
        ->assertDownload('transaksi-2026-11-01-sd-2026-11-30.csv');

    $lines = array_values(array_filter(explode("\n", $response->streamedContent())));

    expect($lines)->toHaveCount(3)
        ->and($lines[0])->toStartWith("\u{FEFF}\"No. order\",Dibuat,Dibayar,Status")
        ->and($lines[2])->toContain('RDR-A', 'Lunas', 'Rina', 'Tahunan', 'HEMAT', '300000,30000,270000', 'singapay');
});
