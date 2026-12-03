<?php

use App\Enums\CouponType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Coupon;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentWebhookEvent;
use App\Models\User;
use App\Notifications\PaymentFailedNotification;
use App\Notifications\PaymentSucceededNotification;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;

const SINGAPAY_TEST_SECRET = 'rahasia-uji-singapay';

beforeEach(function () {
    config(['services.singapay' => [
        'base_url' => 'https://singapay.test',
        'partner_id' => 'partner-uji',
        'client_id' => 'client-uji',
        'client_secret' => SINGAPAY_TEST_SECRET,
        'account_id' => 'ACCOUNT01',
    ]]);
    Cache::forget('singapay:access-token');
});

function fakeSingaPay(): void
{
    Http::fake([
        'singapay.test/api/v1.1/access-token/b2b' => Http::response(['status' => 200, 'success' => true, 'data' => ['access_token' => 'token-uji', 'token_type' => 'Bearer', 'expires_in' => '3600']]),
        'singapay.test/api/v2.0/payment-link/*' => Http::response(['status' => 200, 'success' => true, 'data' => ['payment_url' => 'https://pay.singapay.test/b2b/link', 'status' => 'open']]),
    ]);
}

/**
 * @return array<string, mixed>
 */
function paymentLinkPayload(string $reference, string $amount = '100000.00', string $status = 'paid', string $transaction = 'TRX0001', string $currency = 'IDR'): array
{
    return [
        'status' => 200,
        'success' => true,
        'data' => [
            'transaction' => ['reff_no' => $transaction, 'type' => 'pl', 'status' => $status, 'amount' => ['value' => $amount, 'currency' => $currency]],
            'payment' => ['method' => 'payment_link', 'additional_info' => ['payment_link' => ['reff_no' => $reference]]],
        ],
    ];
}

function sortedForSignature(array $values): array
{
    if (! array_is_list($values)) {
        ksort($values, SORT_STRING);
    }

    return array_map(fn (mixed $value): mixed => is_array($value) ? sortedForSignature($value) : $value, $values);
}

/**
 * @param  array<string, mixed>  $payload
 */
function postSignedWebhook(array $payload, ?string $secret = SINGAPAY_TEST_SECRET): TestResponse
{
    $endpoint = '/api/v1/webhooks/singapay';
    $timestamp = (string) now()->timestamp;
    $hash = hash('sha256', (string) json_encode(sortedForSignature($payload), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    $signature = hash_hmac('sha512', "POST:{$endpoint}:token-webhook:{$hash}:{$timestamp}", (string) $secret);

    return test()->withHeaders([
        'Authorization' => 'Bearer token-webhook',
        'X-Signature' => $signature,
        'X-Timestamp' => $timestamp,
    ])->postJson($endpoint, $payload);
}

/**
 * @return array{0: User, 1: Order, 2: Payment}
 */
function pendingOrder(): array
{
    $user = User::factory()->create();
    $order = Order::factory()->for($user)->create(['total' => 100000]);
    $payment = Payment::factory()->for($order)->create(['provider_reference' => $order->order_number]);

    return [$user, $order, $payment];
}

test('checkout creates an order and a single-use payment link', function () {
    fakeSingaPay();
    $user = User::factory()->create();
    $plan = MembershipPlan::factory()->create(['price' => 99500]);

    $this->actingAs($user, 'sanctum')
        ->postJson(route('api.v1.orders.store'), ['plan' => $plan->slug])
        ->assertCreated()
        ->assertJsonPath('data.total', 99500)
        ->assertJsonPath('data.payment_url', 'https://pay.singapay.test/b2b/link');

    $order = Order::query()->firstOrFail();

    Http::assertSent(fn (HttpRequest $request): bool => str_contains($request->url(), '/api/v2.0/payment-link/ACCOUNT01')
        && $request['reff_no'] === $order->order_number
        && $request['total_amount'] === 99500
        && $request['max_usage'] === 1
        && $request['success_redirect_url'] === route('payment.return', ['order' => $order->id, 'hasil' => 'berhasil'])
        && $request['expired_redirect_url'] === route('payment.return', ['order' => $order->id, 'hasil' => 'kedaluwarsa'])
        && $request->hasHeader('X-PARTNER-ID', 'partner-uji'));
});

test('checkout reuses an open order instead of creating duplicates', function () {
    fakeSingaPay();
    $user = User::factory()->create();
    $plan = MembershipPlan::factory()->create();

    $this->actingAs($user, 'sanctum')->postJson(route('api.v1.orders.store'), ['plan' => $plan->slug])->assertCreated();
    $this->postJson(route('api.v1.orders.store'), ['plan' => $plan->slug])->assertCreated();

    expect(Order::query()->count())->toBe(1);
});

test('coupons reduce the total', function () {
    fakeSingaPay();
    $user = User::factory()->create();
    $plan = MembershipPlan::factory()->create(['price' => 100000]);
    Coupon::factory()->create(['code' => 'HEMAT25', 'type' => CouponType::Percent, 'value' => 25]);

    $this->actingAs($user, 'sanctum')
        ->postJson(route('api.v1.orders.store'), ['plan' => $plan->slug, 'coupon' => 'hemat25'])
        ->assertJsonPath('data.discount', 25000)
        ->assertJsonPath('data.total', 75000);
});

test('invalid coupons are rejected', function (array $state) {
    fakeSingaPay();
    $user = User::factory()->create();
    $plan = MembershipPlan::factory()->create();
    Coupon::factory()->create(['code' => 'HABIS', ...$state]);

    $this->actingAs($user, 'sanctum')
        ->postJson(route('api.v1.orders.store'), ['plan' => $plan->slug, 'coupon' => 'HABIS'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('coupon');
})->with([
    'inactive' => [['is_active' => false]],
    'used up' => [['max_redemptions' => 1, 'redeemed_count' => 1]],
    'expired' => [['expires_at' => '2020-01-01 00:00:00']],
]);

test('a full discount grants access without a payment', function () {
    Http::fake();
    $user = User::factory()->create();
    $plan = MembershipPlan::factory()->create(['price' => 100000]);
    Coupon::factory()->create(['code' => 'GRATIS', 'type' => CouponType::Percent, 'value' => 100]);

    $this->actingAs($user, 'sanctum')
        ->postJson(route('api.v1.orders.store'), ['plan' => $plan->slug, 'coupon' => 'GRATIS'])
        ->assertJsonPath('data.status', 'paid');

    Http::assertNothingSent();
    expect($user->hasActiveMembership())->toBeTrue()
        ->and(Coupon::query()->firstOrFail()->redeemed_count)->toBe(1);
});

test('members with active access cannot buy again', function () {
    $user = User::factory()->create();
    Membership::factory()->for($user)->create();
    $plan = MembershipPlan::factory()->create();

    $this->actingAs($user, 'sanctum')->postJson(route('api.v1.orders.store'), ['plan' => $plan->slug])->assertUnprocessable();
});

test('inactive plans cannot be bought', function () {
    $user = User::factory()->create();
    $plan = MembershipPlan::factory()->create(['is_active' => false]);

    $this->actingAs($user, 'sanctum')->postJson(route('api.v1.orders.store'), ['plan' => $plan->slug])->assertUnprocessable();
});

test('gateway failures do not expose details and mark the order failed', function () {
    Http::fake(['singapay.test/*' => Http::response(['error' => 'rahasia internal'], 500)]);
    $user = User::factory()->create();
    $plan = MembershipPlan::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->postJson(route('api.v1.orders.store'), ['plan' => $plan->slug])
        ->assertServiceUnavailable()
        ->assertDontSee('rahasia internal');

    expect(Order::query()->firstOrFail()->status)->toBe(OrderStatus::Failed);
});

test('a valid paid webhook activates the membership', function () {
    [$user, $order, $payment] = pendingOrder();

    postSignedWebhook(paymentLinkPayload($order->order_number))->assertOk()->assertJsonPath('status', 'success');

    expect($order->refresh()->status)->toBe(OrderStatus::Paid)
        ->and($payment->refresh()->status)->toBe(PaymentStatus::Paid)
        ->and($payment->provider_transaction_id)->toBe('TRX0001')
        ->and($user->hasActiveMembership())->toBeTrue();
});

test('repeated webhooks grant access only once', function () {
    $coupon = Coupon::factory()->create();
    [$user, $order] = pendingOrder();
    $order->update(['coupon_id' => $coupon->id]);

    postSignedWebhook(paymentLinkPayload($order->order_number))->assertOk();
    postSignedWebhook(paymentLinkPayload($order->order_number))->assertOk();

    expect($user->memberships()->count())->toBe(1)
        ->and($coupon->refresh()->redeemed_count)->toBe(1)
        ->and(PaymentWebhookEvent::query()->count())->toBe(1);
});

test('webhooks with a bad signature are rejected', function () {
    [$user, $order] = pendingOrder();

    postSignedWebhook(paymentLinkPayload($order->order_number), 'rahasia-salah')->assertUnauthorized();

    expect($order->refresh()->status)->toBe(OrderStatus::Pending)
        ->and($user->hasActiveMembership())->toBeFalse();
});

test('webhooks are rejected when no secret is configured', function () {
    [, $order] = pendingOrder();
    config(['services.singapay.client_secret' => null]);

    postSignedWebhook(paymentLinkPayload($order->order_number), '')->assertUnauthorized();
});

test('webhooks with the wrong amount or currency do not grant access', function (string $amount, string $currency) {
    [$user, $order] = pendingOrder();

    postSignedWebhook(paymentLinkPayload($order->order_number, amount: $amount, currency: $currency))->assertOk();

    expect($order->refresh()->status)->toBe(OrderStatus::Pending)
        ->and($user->hasActiveMembership())->toBeFalse()
        ->and(PaymentWebhookEvent::query()->firstOrFail()->error_message)->toContain('does not match');
})->with([
    'too little' => ['1000.00', 'IDR'],
    'fractional' => ['100000.50', 'IDR'],
    'other currency' => ['100000.00', 'MYR'],
]);

test('expired webhooks close the order without granting access', function () {
    [$user, $order, $payment] = pendingOrder();

    postSignedWebhook(paymentLinkPayload($order->order_number, status: 'expired'))->assertOk();

    expect($order->refresh()->status)->toBe(OrderStatus::Expired)
        ->and($payment->refresh()->status)->toBe(PaymentStatus::Expired)
        ->and($user->hasActiveMembership())->toBeFalse();
});

test('a refunded order is not reactivated by a late webhook', function () {
    [$user, $order] = pendingOrder();
    $order->update(['status' => OrderStatus::Refunded]);

    postSignedWebhook(paymentLinkPayload($order->order_number))->assertOk();

    expect($order->refresh()->status)->toBe(OrderStatus::Refunded)
        ->and($user->hasActiveMembership())->toBeFalse();
});

test('members only see their own orders', function () {
    [, $otherOrder] = pendingOrder();
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')->getJson(route('api.v1.orders.show', $otherOrder))->assertNotFound();
    $this->getJson(route('api.v1.orders.index'))->assertOk()->assertJsonCount(0, 'data');
});

test('paid orders can request a refund inside the window once', function () {
    $user = User::factory()->create();
    $order = Order::factory()->paid()->for($user)->create();

    $this->actingAs($user, 'sanctum')
        ->postJson(route('api.v1.orders.refund', $order), ['reason' => 'Kontennya tidak sesuai harapan saya'])
        ->assertCreated();
    $this->postJson(route('api.v1.orders.refund', $order), ['reason' => 'Kontennya tidak sesuai harapan saya'])
        ->assertUnprocessable();
});

test('an order shows when each step of its refund happened', function (string $decision, string $status, ?string $refundedAt) {
    $this->travelTo(CarbonImmutable::parse('2026-12-01 09:00:00', 'Asia/Jakarta'));
    $user = User::factory()->create();
    $order = Order::factory()->paid()->for($user)->create(['created_at' => now()->subMinutes(10)]);
    $this->travelTo(CarbonImmutable::parse('2026-12-02 10:00:00', 'Asia/Jakarta'));
    $this->actingAs($user, 'sanctum')
        ->postJson(route('api.v1.orders.refund', $order), ['reason' => 'Kontennya tidak sesuai harapan saya'])
        ->assertCreated();
    $this->travelTo(CarbonImmutable::parse('2026-12-03 11:30:00', 'Asia/Jakarta'));
    $this->actingAs(User::factory()->admin()->create())
        ->post(route("admin.refunds.{$decision}", $order->refundRequests()->firstOrFail()), ['admin_note' => 'Catatan admin'])
        ->assertRedirect();

    $response = $this->actingAs($user, 'sanctum')->getJson(route('api.v1.orders.show', $order));

    $response->assertOk()
        ->assertJsonPath('data.created_at', '2026-12-01T08:50:00+07:00')
        ->assertJsonPath('data.paid_at', '2026-12-01T09:00:00+07:00')
        ->assertJsonPath('data.refund_status', $status)
        ->assertJsonPath('data.refund', [
            'id' => $order->refundRequests()->firstOrFail()->id,
            'status' => $status,
            'reason' => 'Kontennya tidak sesuai harapan saya',
            'admin_note' => 'Catatan admin',
            'requested_at' => '2026-12-02T10:00:00+07:00',
            'processed_at' => '2026-12-03T11:30:00+07:00',
            'refunded_at' => $refundedAt,
        ]);
    $this->getJson(route('api.v1.orders.index'))->assertJsonPath('data.0.refund.requested_at', '2026-12-02T10:00:00+07:00');
})->with([
    'approved' => ['approve', 'approved', '2026-12-03T11:30:00+07:00'],
    'rejected' => ['reject', 'rejected', null],
]);

test('an order without a refund has no refund steps', function () {
    $user = User::factory()->create();
    $order = Order::factory()->paid()->for($user)->create();

    $this->actingAs($user, 'sanctum')
        ->getJson(route('api.v1.orders.show', $order))
        ->assertOk()
        ->assertJsonPath('data.refund', null);
});

test('refunds outside the window are rejected', function () {
    $user = User::factory()->create();
    $order = Order::factory()->paid()->for($user)->create(['paid_at' => now()->subDays(8)]);

    $this->actingAs($user, 'sanctum')
        ->postJson(route('api.v1.orders.refund', $order), ['reason' => 'Kontennya tidak sesuai harapan saya'])
        ->assertUnprocessable();
});

test('deleting an account keeps its financial records', function () {
    $user = User::factory()->create();
    $order = Order::factory()->paid()->for($user)->create();
    Membership::factory()->for($user)->create(['order_id' => $order->id]);

    $user->delete();

    expect($order->refresh()->user_id)->toBeNull();
});

test('the access token is requested with a signature dated in Jakarta time', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-02 18:30:00', 'UTC'));
    fakeSingaPay();
    $plan = MembershipPlan::factory()->create();

    $this->actingAs(User::factory()->create(), 'sanctum')->postJson(route('api.v1.orders.store'), ['plan' => $plan->slug])->assertCreated();

    Http::assertSent(fn (HttpRequest $request): bool => str_ends_with($request->url(), '/api/v1.1/access-token/b2b')
        && $request['grant_type'] === 'client_credentials'
        && $request->hasHeader('X-PARTNER-ID', 'partner-uji')
        && $request->hasHeader('X-CLIENT-ID', 'client-uji')
        && $request->hasHeader('X-Signature', hash_hmac('sha512', 'client-uji_'.SINGAPAY_TEST_SECRET.'_20261203', SINGAPAY_TEST_SECRET))
        && ! $request->hasHeader('Authorization'));
});

test('the page singapay returns to leads back into the app', function () {
    $this->get(route('payment.return', ['order' => 42, 'hasil' => 'berhasil']))
        ->assertOk()
        ->assertSee('Pembayaran diterima')
        ->assertSee('readora://payment-status/42', false);

    $this->get(route('payment.return', ['order' => 42, 'hasil' => 'kedaluwarsa']))
        ->assertOk()
        ->assertSee('Waktu pembayaran habis');

    $this->get('/bayar/selesai/bukan-angka')->assertNotFound();
});

test('a paid webhook emails the receipt to the payer once', function () {
    Notification::fake();
    [$user, $order] = pendingOrder();

    postSignedWebhook(paymentLinkPayload($order->order_number))->assertOk();
    postSignedWebhook(paymentLinkPayload($order->order_number))->assertOk();

    Notification::assertSentToTimes($user, PaymentSucceededNotification::class, 1);
    Notification::assertNotSentTo($user, PaymentFailedNotification::class);
});

test('a failed or expired webhook tells the payer the payment did not go through', function (string $status, OrderStatus $orderStatus) {
    Notification::fake();
    [$user, $order] = pendingOrder();

    postSignedWebhook(paymentLinkPayload($order->order_number, status: $status))->assertOk();

    expect($order->refresh()->status)->toBe($orderStatus);
    Notification::assertSentTo($user, PaymentFailedNotification::class, fn (PaymentFailedNotification $notification): bool => $notification->order->is($order));
    Notification::assertNotSentTo($user, PaymentSucceededNotification::class);
})->with([
    'expired' => ['expired', OrderStatus::Expired],
    'failed' => ['failed', OrderStatus::Failed],
]);
