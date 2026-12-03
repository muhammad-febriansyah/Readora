<?php

use App\Enums\OrderStatus;
use App\Models\Coupon;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\MembershipEndingNotification;
use App\Notifications\NewDeviceSignInNotification;
use App\Notifications\PaymentFailedNotification;
use App\Notifications\PaymentSucceededNotification;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Support\Facades\Notification;

/**
 * The HTML of a notification's email, rendered in the given language like the mail channel does.
 */
function renderedEmail(object $notification, User $user, string $locale = 'id'): string
{
    $previous = app()->getLocale();
    app()->setLocale($locale);

    try {
        return (string) $notification->toMail($user)->render();
    } finally {
        app()->setLocale($previous);
    }
}

test('the membership reminder goes out 7 days and 1 day before the end, only to members who did not renew', function () {
    Notification::fake();
    $inAWeek = Membership::factory()->create(['ends_at' => now()->addDays(7)->setTime(15, 0)]);
    $tomorrow = Membership::factory()->create(['ends_at' => now()->addDay()->setTime(8, 0)]);
    $inThreeDays = Membership::factory()->create(['ends_at' => now()->addDays(3)]);
    $renewed = Membership::factory()->create(['ends_at' => now()->addDays(7)]);
    Membership::factory()->for($renewed->user)->create(['ends_at' => now()->addYear()]);
    $seat = Membership::factory()->create(['ends_at' => now()->addDays(7), 'parent_membership_id' => $inAWeek->id]);
    $revoked = Membership::factory()->revoked()->create(['ends_at' => now()->addDays(7)]);

    $this->artisan('readora:remind-expiring-memberships')->assertSuccessful();

    Notification::assertSentTo($inAWeek->user, MembershipEndingNotification::class, fn ($notification): bool => $notification->daysLeft === 7);
    Notification::assertSentTo($tomorrow->user, MembershipEndingNotification::class, fn ($notification): bool => $notification->daysLeft === 1);
    Notification::assertNotSentTo([$inThreeDays->user, $renewed->user, $seat->user, $revoked->user], MembershipEndingNotification::class);
});

test('expired orders email the payer only when a payment page was opened', function () {
    Notification::fake();
    $opened = Order::factory()->create(['expires_at' => now()->subMinute()]);
    Payment::factory()->for($opened)->create(['provider_reference' => $opened->order_number]);
    $browsed = Order::factory()->create(['expires_at' => now()->subMinute()]);

    $this->artisan('readora:expire-orders')->assertSuccessful();

    expect($opened->refresh()->status)->toBe(OrderStatus::Expired)
        ->and($browsed->refresh()->status)->toBe(OrderStatus::Expired);
    Notification::assertSentTo($opened->user, PaymentFailedNotification::class);
    Notification::assertNotSentTo($browsed->user, PaymentFailedNotification::class);
});

test('a failed payment email stays quiet once the reader paid for the same kind of item', function () {
    $failed = Order::factory()->create(['status' => OrderStatus::Expired]);
    $notification = new PaymentFailedNotification($failed);

    expect($notification->shouldSend($failed->user, 'mail'))->toBeTrue();

    Order::factory()->paid()->for($failed->user)->create();

    expect($notification->shouldSend($failed->user, 'mail'))->toBeFalse();
});

test('signing in on a new device warns the reader, but the same or a first device does not', function () {
    Notification::fake();
    $user = User::factory()->create();
    $login = fn (string $deviceId) => $this->postJson(route('api.v1.auth.login'), [
        'email' => $user->email,
        'password' => 'password',
        'device_name' => 'iPhone 17 Pro',
        'device_id' => $deviceId,
    ]);

    $token = $login('ponsel-lama')->assertOk()->json('token');
    $this->withToken($token)->postJson(route('api.v1.auth.logout'))->assertOk();
    $login('ponsel-lama')->assertOk();

    Notification::assertNotSentTo($user, NewDeviceSignInNotification::class);

    $user->tokens()->delete();
    $login('ponsel-baru')->assertOk();

    Notification::assertSentTo($user, NewDeviceSignInNotification::class, fn ($notification): bool => $notification->deviceName === 'iPhone 17 Pro');
    expect($user->fresh()->last_device_id)->toBe('ponsel-baru');
});

test('emails follow the language the reader app asks for', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')->getJson(route('api.v1.me.show'), ['Accept-Language' => 'en'])->assertOk();

    expect($user->fresh()->preferredLocale())->toBe('en');

    $this->actingAs($user->fresh(), 'sanctum')->getJson(route('api.v1.me.show'))->assertOk();

    expect($user->fresh()->preferredLocale())->toBe('en');
});

test('the receipt shows the order, the coupon discount, and the end of the plan', function () {
    $user = User::factory()->create();
    $plan = MembershipPlan::factory()->create(['name' => 'Tahunan', 'duration_days' => 365]);
    $coupon = Coupon::factory()->create(['code' => 'HEMAT10']);
    $order = Order::factory()->paid()->for($user)->for($plan, 'plan')->create(['coupon_id' => $coupon->id, 'subtotal' => 399000, 'discount' => 39900, 'total' => 359100]);
    Membership::factory()->for($user)->create(['order_id' => $order->id, 'membership_plan_id' => $plan->id, 'ends_at' => now()->setDate(2027, 12, 2)]);

    $html = renderedEmail(new PaymentSucceededNotification($order), $user);

    expect($html)->toContain($order->order_number)
        ->toContain('Tahunan · 365 hari')
        ->toContain('Kupon HEMAT10')
        ->toContain('Rp359.100')
        ->toContain('2 Desember 2027')
        ->and((new PaymentSucceededNotification($order))->toMail($user)->subject)->toBe('Pembayaran diterima, paket Tahunan aktif')
        ->and(renderedEmail(new PaymentSucceededNotification($order), $user, 'en'))->toContain('Your Tahunan plan is active');
});

test('every email renders in the Readora template', function () {
    $user = User::factory()->create(['name' => 'Hendra']);
    $membership = Membership::factory()->for($user)->create(['ends_at' => now()->addDays(7)]);
    $expired = Order::factory()->for($user)->create(['status' => OrderStatus::Expired]);

    $emails = [
        renderedEmail(new VerifyEmailNotification, $user),
        renderedEmail(new PaymentFailedNotification($expired), $user),
        renderedEmail(new MembershipEndingNotification($membership, 7), $user),
        renderedEmail(new NewDeviceSignInNotification('iPhone 17 Pro', now()), $user),
    ];

    expect($emails[0])->toContain('Satu langkah lagi, Hendra')
        ->and($emails[1])->toContain('Melewati batas waktu pembayaran')
        ->and($emails[2])->toContain('Berakhir 7 hari lagi')
        ->and($emails[3])->toContain('iPhone 17 Pro');

    foreach ($emails as $html) {
        expect($html)->toContain('Read more. Know more. Grow more.')->toContain(route('pages.show', 'privacy'));
    }
});
