<?php

use App\Actions\Payments\CheckoutAction;
use App\Actions\Payments\CompleteOrderAction;
use App\Actions\Payments\ResolveRefundAction;
use App\Enums\AffiliateStatus;
use App\Enums\RefundStatus;
use App\Enums\WithdrawalStatus;
use App\Models\Affiliate;
use App\Models\Membership;
use App\Models\MembershipInvite;
use App\Models\MembershipPlan;
use App\Models\Order;
use App\Models\ReferralConversion;
use App\Models\RefundRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

function duoOwner(): User
{
    $owner = User::factory()->create();
    Membership::factory()->for($owner)->create(['membership_plan_id' => MembershipPlan::factory()->create(['seats' => 2])->id]);

    return $owner;
}

function activeAffiliate(array $overrides = []): Affiliate
{
    return Affiliate::query()->create([
        'user_id' => User::factory()->create()->id,
        'code' => 'RKODE123',
        'commission_percent' => 20,
        'status' => AffiliateStatus::Active,
        ...$overrides,
    ]);
}

function earnCommission(Affiliate $affiliate, int $commission, ?string $availableAt = null): ReferralConversion
{
    return ReferralConversion::query()->create([
        'affiliate_id' => $affiliate->id,
        'order_id' => Order::factory()->paid()->create()->id,
        'order_total' => $commission * 5,
        'commission' => $commission,
        'status' => 'earned',
        'available_at' => $availableAt ?? now()->subDay(),
    ]);
}

/**
 * @return array<string, string|int>
 */
function withdrawalPayload(int $amount = 60000): array
{
    return ['amount' => $amount, 'bank_name' => 'BCA', 'account_number' => '1234567890', 'account_holder' => 'Budi Santoso'];
}

test('a duo owner can invite a second member who gains access', function () {
    $owner = duoOwner();
    $guest = User::factory()->create();

    $code = $this->actingAs($owner, 'sanctum')->postJson(route('api.v1.seats.invite'))->assertCreated()->json('data.code');

    $this->actingAs($guest, 'sanctum')->postJson(route('api.v1.seats.redeem'), ['code' => $code])->assertCreated();

    expect($guest->hasActiveMembership())->toBeTrue();
});

test('the seat list shows each member with their photo', function () {
    $owner = duoOwner();
    $guest = User::factory()->create(['name' => 'Rina', 'avatar' => 'avatars/rina.jpg']);
    $code = $this->actingAs($owner, 'sanctum')->postJson(route('api.v1.seats.invite'))->json('data.code');
    $this->actingAs($guest, 'sanctum')->postJson(route('api.v1.seats.redeem'), ['code' => $code])->assertCreated();

    $response = $this->actingAs($owner, 'sanctum')->getJson(route('api.v1.seats.index'));

    $response->assertOk()
        ->assertJsonPath('data.members.0.name', 'Rina')
        ->assertJsonPath('data.members.0.avatar_url', Storage::disk('public')->url('avatars/rina.jpg'));
});

test('a duo plan cannot exceed its seats', function () {
    $owner = duoOwner();

    $this->actingAs($owner, 'sanctum')->postJson(route('api.v1.seats.invite'))->assertCreated();
    $this->postJson(route('api.v1.seats.invite'))->assertUnprocessable();
});

test('solo plans cannot invite', function () {
    $owner = User::factory()->create();
    Membership::factory()->for($owner)->create();

    $this->actingAs($owner, 'sanctum')->postJson(route('api.v1.seats.invite'))->assertUnprocessable();
});

test('an invite code works only once', function () {
    $owner = duoOwner();
    $invite = MembershipInvite::query()->create(['membership_id' => $owner->memberships()->firstOrFail()->id, 'code' => 'KODEUNDANG']);

    $this->actingAs(User::factory()->create(), 'sanctum')->postJson(route('api.v1.seats.redeem'), ['code' => $invite->code])->assertCreated();
    $this->actingAs(User::factory()->create(), 'sanctum')->postJson(route('api.v1.seats.redeem'), ['code' => $invite->code])->assertUnprocessable();
});

test('removing a seat ends that member access', function () {
    $owner = duoOwner();
    $guest = User::factory()->create();
    $seat = Membership::factory()->for($guest)->create(['parent_membership_id' => $owner->memberships()->firstOrFail()->id]);

    $this->actingAs($owner, 'sanctum')->deleteJson(route('api.v1.seats.remove', $seat))->assertOk();

    expect($guest->hasActiveMembership())->toBeFalse();
});

test('members cannot remove seats from another plan', function () {
    $owner = duoOwner();
    $seat = Membership::factory()->for(User::factory()->create())->create(['parent_membership_id' => $owner->memberships()->firstOrFail()->id]);

    $this->actingAs(duoOwner(), 'sanctum')->deleteJson(route('api.v1.seats.remove', $seat))->assertNotFound();

    expect($seat->refresh()->revoked_at)->toBeNull();
});

test('refunding the owner also ends shared seats and reverses commission', function () {
    $owner = User::factory()->create();
    $affiliate = activeAffiliate();
    $plan = MembershipPlan::factory()->create(['seats' => 2]);
    $order = Order::factory()->for($owner)->create(['membership_plan_id' => $plan->id, 'affiliate_id' => $affiliate->id, 'total' => 100000]);
    app(CompleteOrderAction::class)->handle($order);
    $guest = User::factory()->create();
    Membership::factory()->for($guest)->create(['parent_membership_id' => $owner->memberships()->firstOrFail()->id]);
    $refund = RefundRequest::factory()->for($order)->for($owner)->create();

    app(ResolveRefundAction::class)->handle($refund, User::factory()->admin()->create(), RefundStatus::Approved, null);

    expect($guest->hasActiveMembership())->toBeFalse()
        ->and(ReferralConversion::query()->firstOrFail()->status)->toBe('reversed')
        ->and($affiliate->availableBalance())->toBe(0);
});

test('a paid referral earns commission that unlocks after the refund window', function () {
    $affiliate = activeAffiliate();
    $buyer = User::factory()->create();
    $order = Order::factory()->for($buyer)->create(['affiliate_id' => $affiliate->id, 'total' => 100000]);

    app(CompleteOrderAction::class)->handle($order);
    app(CompleteOrderAction::class)->handle($order);

    expect(ReferralConversion::query()->count())->toBe(1)
        ->and(ReferralConversion::query()->firstOrFail()->commission)->toBe(20000)
        ->and($affiliate->availableBalance())->toBe(0);

    $this->travel(RefundRequest::WINDOW_DAYS + 1)->days();

    expect($affiliate->availableBalance())->toBe(20000);
});

test('commission from an order with a pending refund is not withdrawable', function () {
    $affiliate = activeAffiliate();
    $conversion = earnCommission($affiliate, 60000);
    RefundRequest::factory()->create(['order_id' => $conversion->order_id]);

    expect($affiliate->availableBalance())->toBe(0);
});

test('members cannot use their own referral code', function () {
    $affiliate = activeAffiliate();

    expect(fn () => app(CheckoutAction::class)->handle($affiliate->user, MembershipPlan::factory()->create(), null, $affiliate->code))
        ->toThrow(ValidationException::class);
});

test('suspended affiliate codes are rejected at checkout', function () {
    activeAffiliate(['status' => AffiliateStatus::Suspended]);

    $this->actingAs(User::factory()->create(), 'sanctum')
        ->postJson(route('api.v1.orders.store'), ['plan' => MembershipPlan::factory()->create()->slug, 'referral' => 'RKODE123'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('referral');
});

test('members can apply and start as pending', function () {
    $this->actingAs(User::factory()->create(), 'sanctum')
        ->postJson(route('api.v1.affiliate.apply'), ['accept_terms' => true])
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending');
});

test('active affiliates can withdraw their available balance', function () {
    $affiliate = activeAffiliate();
    earnCommission($affiliate, 100000);

    $this->actingAs($affiliate->user, 'sanctum')->postJson(route('api.v1.affiliate.withdraw'), withdrawalPayload())->assertCreated();

    expect($affiliate->availableBalance())->toBe(40000);
});

test('withdrawals cannot exceed the balance or minimum', function (int $amount) {
    $affiliate = activeAffiliate();
    earnCommission($affiliate, 60000);

    $this->actingAs($affiliate->user, 'sanctum')
        ->postJson(route('api.v1.affiliate.withdraw'), withdrawalPayload($amount))
        ->assertUnprocessable();
})->with([70000, 1000]);

test('pending affiliates cannot withdraw', function () {
    $affiliate = activeAffiliate(['status' => AffiliateStatus::Pending]);
    earnCommission($affiliate, 100000);

    $this->actingAs($affiliate->user, 'sanctum')->postJson(route('api.v1.affiliate.withdraw'), withdrawalPayload())->assertUnprocessable();
});

test('bank details are encrypted and not returned by the api', function () {
    $affiliate = activeAffiliate();
    earnCommission($affiliate, 100000);

    $this->actingAs($affiliate->user, 'sanctum')
        ->postJson(route('api.v1.affiliate.withdraw'), withdrawalPayload())
        ->assertCreated()
        ->assertDontSee('1234567890');

    expect(DB::table('withdrawal_requests')->value('account_number'))->not->toContain('1234567890');
});

test('rejecting a withdrawal returns the money to the balance', function () {
    $affiliate = activeAffiliate();
    earnCommission($affiliate, 100000);
    $withdrawal = $affiliate->withdrawals()->create([...withdrawalPayload(), 'status' => WithdrawalStatus::Pending]);
    $this->actingAs(User::factory()->admin()->create());

    $this->post(route('admin.withdrawals.resolve', $withdrawal), ['status' => 'rejected'])->assertSessionHasErrors('admin_note');
    $this->post(route('admin.withdrawals.resolve', $withdrawal), ['status' => 'rejected', 'admin_note' => 'Rekening salah'])->assertRedirect();

    expect($affiliate->availableBalance())->toBe(100000);
});

test('a processed withdrawal cannot be changed', function () {
    $affiliate = activeAffiliate();
    $withdrawal = $affiliate->withdrawals()->create([...withdrawalPayload(), 'status' => WithdrawalStatus::Paid]);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.withdrawals.resolve', $withdrawal), ['status' => 'rejected', 'admin_note' => 'Salah'])
        ->assertSessionHasErrors('status');

    expect($withdrawal->refresh()->status)->toBe(WithdrawalStatus::Paid);
});

test('admins can approve affiliates and non admins cannot', function () {
    $affiliate = activeAffiliate(['status' => AffiliateStatus::Pending]);

    $this->actingAs(User::factory()->create())->put(route('admin.affiliates.update', $affiliate), ['status' => 'active', 'commission_percent' => 15])->assertForbidden();

    $this->actingAs(User::factory()->admin()->create())->put(route('admin.affiliates.update', $affiliate), ['status' => 'active', 'commission_percent' => 15])->assertRedirect();

    expect($affiliate->refresh()->status)->toBe(AffiliateStatus::Active)->and($affiliate->commission_percent)->toBe(15);
});

test('admin lists open', function () {
    $affiliate = activeAffiliate();
    $affiliate->withdrawals()->create([...withdrawalPayload(), 'status' => WithdrawalStatus::Paid]);
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('admin.affiliates.index'))->assertInertia(fn (Assert $page) => $page->component('admin/affiliates/index')->has('affiliates.data', 1));
    $this->get(route('admin.withdrawals.index'))->assertInertia(fn (Assert $page) => $page
        ->component('admin/withdrawals/index')
        ->where('withdrawals.data.0.account_number', '••••7890'));
});

test('a member deleting their account keeps commission and payout records', function (Closure $deleteAccount) {
    $affiliate = activeAffiliate();
    $partner = $affiliate->user;
    $conversion = earnCommission($affiliate, 100000);
    $withdrawal = $affiliate->withdrawals()->create([...withdrawalPayload(), 'status' => WithdrawalStatus::Pending]);

    $deleteAccount($this, $partner);

    expect(User::query()->find($partner->id))->toBeNull()
        ->and($affiliate->refresh()->user_id)->toBeNull()
        ->and($affiliate->status)->toBe(AffiliateStatus::Suspended)
        ->and($conversion->fresh())->not->toBeNull()
        ->and($withdrawal->fresh()->status)->toBe(WithdrawalStatus::Pending)
        ->and($withdrawal->fresh()->account_number)->toBe('1234567890');
})->with([
    'from the app' => [fn ($test, User $partner) => $test->actingAs($partner, 'sanctum')->deleteJson(route('api.v1.me.destroy'), ['password' => 'password'])->assertOk()],
    'from settings' => [fn ($test, User $partner) => $test->actingAs($partner)->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect()],
]);

test('a pending payout from a deleted account can still be paid', function () {
    $affiliate = activeAffiliate();
    earnCommission($affiliate, 100000);
    $withdrawal = $affiliate->withdrawals()->create([...withdrawalPayload(), 'status' => WithdrawalStatus::Pending]);
    $affiliate->user->delete();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.withdrawals.resolve', $withdrawal), ['status' => 'paid', 'admin_note' => 'REF1'])
        ->assertSessionHasNoErrors();

    expect($withdrawal->refresh()->status)->toBe(WithdrawalStatus::Paid);
});

test('admin lists show affiliates whose account was deleted', function () {
    $affiliate = activeAffiliate();
    $affiliate->withdrawals()->create([...withdrawalPayload(), 'status' => WithdrawalStatus::Pending]);
    $affiliate->user->delete();
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('admin.affiliates.index'))->assertInertia(fn (Assert $page) => $page
        ->where('affiliates.data.0.code', 'RKODE123')
        ->where('affiliates.data.0.user', null)
        ->where('affiliates.data.0.status', 'suspended'));
    $this->get(route('admin.withdrawals.index'))->assertInertia(fn (Assert $page) => $page
        ->where('withdrawals.data.0.affiliate.name', 'Akun dihapus')
        ->where('withdrawals.data.0.affiliate.email', null));
});

test('an affiliate without an account cannot be reactivated', function () {
    $affiliate = activeAffiliate();
    $affiliate->user->delete();

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.affiliates.update', $affiliate), ['status' => 'active', 'commission_percent' => 15])
        ->assertSessionHasErrors('status');

    expect($affiliate->refresh()->status)->toBe(AffiliateStatus::Suspended);
});

test('a deleted partner code no longer works at checkout', function () {
    $affiliate = activeAffiliate();
    $affiliate->user->delete();

    $this->actingAs(User::factory()->create(), 'sanctum')
        ->postJson(route('api.v1.orders.store'), ['plan' => MembershipPlan::factory()->create()->slug, 'referral' => 'RKODE123'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('referral');
});

test('an open order earns no commission after the partner deletes their account', function () {
    $affiliate = activeAffiliate();
    $order = Order::factory()->for(User::factory()->create())->create(['affiliate_id' => $affiliate->id, 'total' => 100000]);
    $affiliate->user->delete();

    app(CompleteOrderAction::class)->handle($order);

    expect($order->refresh()->status->value)->toBe('paid')
        ->and(ReferralConversion::query()->count())->toBe(0);
});

test('the minimum withdrawal is written in rupiah in the language of the app', function (string $language, string $message) {
    $affiliate = activeAffiliate();

    $this->actingAs($affiliate->user, 'sanctum')
        ->withHeader('Accept-Language', $language)
        ->postJson(route('api.v1.affiliate.withdraw'), withdrawalPayload(49999))
        ->assertJsonValidationErrors(['amount' => $message]);
})->with([
    ['id', 'Penarikan minimal Rp 50.000.'],
    ['en', 'The minimum withdrawal is Rp 50.000.'],
    ['ms', 'Pengeluaran minimum ialah Rp 50.000.'],
]);

test('joining needs the rules accepted and records when', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->postJson(route('api.v1.affiliate.apply'))
        ->assertJsonValidationErrors('accept_terms');

    $this->postJson(route('api.v1.affiliate.apply'), ['accept_terms' => true])
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending');

    expect(Affiliate::query()->where('user_id', $user->id)->value('terms_accepted_at'))->not->toBeNull();
});

test('affiliates see what they sold and when it can be withdrawn, never who bought it', function () {
    $this->freezeTime();
    $affiliate = activeAffiliate();
    $plan = MembershipPlan::factory()->create(['name' => 'Tahunan']);
    $this->travelTo(now()->subDays(2), fn () => earnCommission($affiliate, 5000)->update(['status' => 'reversed']));
    $this->travelTo(now()->subDay(), fn () => earnCommission($affiliate, 70000));
    $waiting = earnCommission($affiliate, 30000, now()->addDays(3)->toDateTimeString());
    $waiting->order->update(['membership_plan_id' => $plan->id]);
    $affiliate->withdrawals()->create([...withdrawalPayload(50000), 'status' => WithdrawalStatus::Paid]);

    $this->actingAs(User::query()->findOrFail($affiliate->user_id), 'sanctum')
        ->getJson(route('api.v1.affiliate.show'))
        ->assertOk()
        ->assertJsonPath('data.available_balance', 20000)
        ->assertJsonPath('data.pending_balance', 30000)
        ->assertJsonPath('data.withdrawn_total', 50000)
        ->assertJsonPath('data.next_release_at', now()->addDays(3)->toIso8601String())
        ->assertJsonCount(3, 'data.sales')
        ->assertJsonPath('data.sales.0.product', 'Tahunan')
        ->assertJsonPath('data.sales.0.status', 'waiting')
        ->assertJsonPath('data.sales.2.status', 'reversed')
        ->assertJsonMissingPath('data.sales.0.buyer')
        ->assertJsonMissingPath('data.withdrawals.0.account_number');
});

test('a commission is held, not lost, while its refund is decided', function () {
    $affiliate = activeAffiliate();
    $held = earnCommission($affiliate, 30000);
    earnCommission($affiliate, 70000);
    RefundRequest::factory()->create(['order_id' => $held->order_id, 'status' => RefundStatus::Pending]);

    $this->actingAs(User::query()->findOrFail($affiliate->user_id), 'sanctum')
        ->getJson(route('api.v1.affiliate.show'))
        ->assertOk()
        ->assertJsonPath('data.available_balance', 70000)
        ->assertJsonPath('data.pending_balance', 30000)
        ->assertJsonPath('data.sales.1.status', 'on_hold')
        ->assertJsonPath('data.sales.0.status', 'available');
});

test('affiliates from before the rules agree to them when they apply again', function () {
    $affiliate = activeAffiliate();
    $affiliate->update(['terms_accepted_at' => null]);

    $this->actingAs(User::query()->findOrFail($affiliate->user_id), 'sanctum')
        ->postJson(route('api.v1.affiliate.apply'), ['accept_terms' => true])
        ->assertCreated();

    expect($affiliate->refresh()->terms_accepted_at)->not->toBeNull();
});

test('admins can set one commission for every affiliate and for those who join later', function () {
    $first = activeAffiliate();
    $second = activeAffiliate(['code' => 'RKODE456', 'commission_percent' => 10]);
    $earned = earnCommission($first, 40000);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->put(route('admin.affiliates.commission.update'), ['commission_percent' => 15])
        ->assertRedirect();

    expect($first->fresh()->commission_percent)->toBe(15)
        ->and($second->fresh()->commission_percent)->toBe(15)
        ->and($earned->fresh()->commission)->toBe(40000);

    $this->actingAs(User::factory()->create(), 'sanctum')
        ->postJson(route('api.v1.affiliate.apply'), ['accept_terms' => true])
        ->assertCreated()
        ->assertJsonPath('data.commission_percent', 15);

    $this->actingAs($admin)->get(route('admin.affiliates.index'))->assertInertia(fn (Assert $page) => $page->where('defaultCommission', 15));
});

test('the commission for every affiliate must be between 1 and 50 percent', function (int $percent) {
    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.affiliates.commission.update'), ['commission_percent' => $percent])
        ->assertSessionHasErrors('commission_percent');
})->with([0, 51]);

test('readers cannot set the commission for every affiliate', function () {
    $affiliate = activeAffiliate();

    $this->actingAs(User::factory()->create())
        ->put(route('admin.affiliates.commission.update'), ['commission_percent' => 30])
        ->assertForbidden();

    expect($affiliate->fresh()->commission_percent)->toBe(20);
});
