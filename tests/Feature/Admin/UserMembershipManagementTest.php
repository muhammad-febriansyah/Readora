<?php

use App\Enums\AffiliateStatus;
use App\Enums\MembershipStatus;
use App\Enums\UserRole;
use App\Models\Affiliate;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\Order;
use App\Models\ReferralConversion;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function userPayload(array $overrides = []): array
{
    return [
        'name' => 'Budi Santoso',
        'email' => 'budi@readora.test',
        'phone' => '081234567890',
        'address' => 'Jakarta',
        'role' => 'user',
        'is_verified' => '1',
        'password' => 'Password-Kuat-123!',
        'password_confirmation' => 'Password-Kuat-123!',
        ...$overrides,
    ];
}

test('non admins cannot manage users or memberships', function () {
    $member = User::factory()->create();
    $other = User::factory()->create();
    $membership = Membership::factory()->for($other)->create();
    $this->actingAs($member);

    $this->get(route('admin.users.create'))->assertForbidden();
    $this->post(route('admin.users.store'), userPayload())->assertForbidden();
    $this->put(route('admin.users.update', $other), userPayload())->assertForbidden();
    $this->delete(route('admin.users.destroy', $other))->assertForbidden();
    $this->post(route('admin.users.memberships.store', $member), ['membership_plan_id' => $membership->membership_plan_id, 'access_type' => 'lifetime'])->assertForbidden();
    $this->post(route('admin.users.memberships.revoke', [$other, $membership]))->assertForbidden();

    expect($other->fresh())->not->toBeNull()
        ->and($member->hasActiveMembership())->toBeFalse()
        ->and($membership->refresh()->status)->toBe(MembershipStatus::Active);
});

test('admins can create a user', function () {
    $this->post(route('admin.users.store'), userPayload(['role' => 'admin']))->assertSessionHasNoErrors();

    $user = User::query()->where('email', 'budi@readora.test')->firstOrFail();

    expect($user->role)->toBe(UserRole::Admin)
        ->and($user->phone)->toBe('081234567890')
        ->and($user->email_verified_at)->not->toBeNull()
        ->and(Hash::check('Password-Kuat-123!', $user->password))->toBeTrue();
});

test('a new user can start unverified', function () {
    $this->post(route('admin.users.store'), userPayload(['is_verified' => null]))->assertSessionHasNoErrors();

    expect(User::query()->where('email', 'budi@readora.test')->firstOrFail()->email_verified_at)->toBeNull();
});

test('new users need valid details', function (array $overrides, string $field) {
    User::factory()->create(['email' => 'dipakai@readora.test']);

    $this->post(route('admin.users.store'), userPayload($overrides))->assertSessionHasErrors($field);

    expect(User::query()->where('email', 'budi@readora.test')->exists())->toBeFalse();
})->with([
    'missing name' => [['name' => ''], 'name'],
    'used email' => [['email' => 'dipakai@readora.test'], 'email'],
    'bad phone' => [['phone' => 'abc'], 'phone'],
    'bad role' => [['role' => 'owner'], 'role'],
    'missing password' => [['password' => '', 'password_confirmation' => ''], 'password'],
    'password mismatch' => [['password_confirmation' => 'Berbeda-123!'], 'password'],
]);

test('editing a user without a password keeps the old one and their sessions', function () {
    $user = User::factory()->create();
    $user->createToken('app');
    $oldHash = $user->password;

    $this->put(route('admin.users.update', $user), userPayload(['password' => '', 'password_confirmation' => '']))->assertSessionHasNoErrors();

    expect($user->refresh()->name)->toBe('Budi Santoso')
        ->and($user->password)->toBe($oldHash)
        ->and($user->tokens()->count())->toBe(1);
});

test('a new password signs the user out of the app', function () {
    $user = User::factory()->create();
    $user->createToken('app');

    $this->put(route('admin.users.update', $user), userPayload())->assertSessionHasNoErrors();

    expect(Hash::check('Password-Kuat-123!', $user->refresh()->password))->toBeTrue()
        ->and($user->tokens()->count())->toBe(0);
});

test('verification can be removed and keeps its date when unchanged', function () {
    $user = User::factory()->create(['email_verified_at' => '2026-01-01 10:00:00']);

    $this->put(route('admin.users.update', $user), userPayload(['password' => '', 'password_confirmation' => '']));
    expect($user->refresh()->email_verified_at->toDateString())->toBe('2026-01-01');

    $this->put(route('admin.users.update', $user), userPayload(['is_verified' => null, 'password' => '', 'password_confirmation' => '']));
    expect($user->refresh()->email_verified_at)->toBeNull();
});

test('admins can edit their own profile but not their role or password', function (array $field, string $error) {
    $this->put(route('admin.users.update', $this->admin), ['name' => 'Admin', 'email' => $this->admin->email, ...$field])->assertSessionHasErrors($error);

    expect($this->admin->refresh()->role)->toBe(UserRole::Admin);
})->with([
    'role' => [['role' => 'user'], 'role'],
    'password' => [['password' => 'Password-Kuat-123!', 'password_confirmation' => 'Password-Kuat-123!'], 'password'],
    'verification' => [['is_verified' => '0'], 'is_verified'],
]);

test('admins can update their own name', function () {
    $this->put(route('admin.users.update', $this->admin), ['name' => 'Admin Baru', 'email' => $this->admin->email])->assertSessionHasNoErrors();

    expect($this->admin->refresh()->name)->toBe('Admin Baru')
        ->and($this->admin->email_verified_at)->not->toBeNull();
});

test('deleting a user keeps their order records', function () {
    $user = User::factory()->create();
    $order = Order::factory()->paid()->for($user)->create();
    Membership::factory()->for($user)->create(['order_id' => $order->id]);

    $this->delete(route('admin.users.destroy', $user))->assertRedirect(route('admin.users.index'));

    expect(User::query()->find($user->id))->toBeNull()
        ->and($order->refresh()->user_id)->toBeNull()
        ->and(Membership::query()->where('user_id', $user->id)->exists())->toBeFalse();
});

test('deleting an owner ends the seats shared from their plan', function () {
    $owner = User::factory()->create();
    $guest = User::factory()->create();
    $membership = Membership::factory()->for($owner)->create();
    Membership::factory()->for($guest)->create(['parent_membership_id' => $membership->id]);

    $this->delete(route('admin.users.destroy', $owner))->assertRedirect();

    expect($guest->hasActiveMembership())->toBeFalse();
});

test('admins cannot delete themselves', function () {
    User::factory()->admin()->create();

    $this->delete(route('admin.users.destroy', $this->admin))->assertRedirect();

    expect($this->admin->fresh())->not->toBeNull();
});

test('deleting an account with commission history keeps the records', function () {
    $partner = User::factory()->create();
    $affiliate = Affiliate::query()->create(['user_id' => $partner->id, 'code' => 'RHAPUS12', 'commission_percent' => 10, 'status' => AffiliateStatus::Active]);
    ReferralConversion::query()->create(['affiliate_id' => $affiliate->id, 'order_id' => Order::factory()->paid()->create()->id, 'order_total' => 100000, 'commission' => 10000, 'status' => 'earned', 'available_at' => now()]);

    $this->delete(route('admin.users.destroy', $partner))->assertRedirect(route('admin.users.index'));

    expect($partner->fresh())->toBeNull()
        ->and($affiliate->refresh()->user_id)->toBeNull()
        ->and($affiliate->status)->toBe(AffiliateStatus::Suspended)
        ->and($affiliate->conversions()->count())->toBe(1);
});

test('the user list can filter members', function () {
    $member = User::factory()->create(['name' => 'Punya Akses']);
    Membership::factory()->for($member)->create();
    $expired = User::factory()->create(['name' => 'Sudah Lewat']);
    Membership::factory()->for($expired)->create(['ends_at' => now()->subDay()]);

    $this->get(route('admin.users.index', ['membership' => 'active']))->assertInertia(fn (Assert $page) => $page
        ->has('users.data', 1)
        ->where('users.data.0.name', 'Punya Akses')
        ->where('users.data.0.has_active_membership', true));

    $this->get(route('admin.users.index', ['membership' => 'none', 'search' => 'Sudah']))->assertInertia(fn (Assert $page) => $page
        ->has('users.data', 1)
        ->where('users.data.0.has_active_membership', false));
});

test('the detail page shows memberships and orders', function () {
    $user = User::factory()->create();
    $plan = MembershipPlan::factory()->create(['name' => 'Paket Detail']);
    $order = Order::factory()->paid()->for($user)->create(['membership_plan_id' => $plan->id]);
    Membership::factory()->for($user)->create(['membership_plan_id' => $plan->id, 'order_id' => $order->id]);

    $this->get(route('admin.users.show', $user))->assertInertia(fn (Assert $page) => $page
        ->component('admin/users/show')
        ->where('managedUser.has_active_membership', true)
        ->where('memberships.0.plan', 'Paket Detail')
        ->where('memberships.0.source', 'order')
        ->where('memberships.0.order_number', $order->order_number)
        ->where('orders.0.id', $order->id)
        ->missing('managedUser.password'));
});

test('a membership can be granted by plan duration, date, or lifetime', function (string $accessType, ?string $endsAt, ?int $expectedDays) {
    $this->freezeTime();
    $user = User::factory()->create();
    $plan = MembershipPlan::factory()->create(['duration_days' => 30]);

    $this->post(route('admin.users.memberships.store', $user), ['membership_plan_id' => $plan->id, 'access_type' => $accessType, 'ends_at' => $endsAt, 'note' => 'Kompensasi'])
        ->assertSessionHasNoErrors();

    $membership = $user->memberships()->firstOrFail();

    expect($membership->granted_by)->toBe($this->admin->id)
        ->and($membership->order_id)->toBeNull()
        ->and($membership->note)->toBe('Kompensasi')
        ->and($user->hasActiveMembership())->toBeTrue();

    if ($expectedDays === null) {
        expect($membership->ends_at)->toBeNull();
    } else {
        expect($membership->ends_at->toDateString())->toBe(now()->addDays($expectedDays)->toDateString());
    }
})->with([
    'plan' => ['plan', null, 30],
    'date' => fn () => ['until', now()->addDays(10)->format('Y-m-d\TH:i'), 10],
    'lifetime' => ['lifetime', null, null],
]);

test('a lifetime plan stays lifetime when following the plan', function () {
    $user = User::factory()->create();
    $plan = MembershipPlan::factory()->create(['duration_days' => null]);

    $this->post(route('admin.users.memberships.store', $user), ['membership_plan_id' => $plan->id, 'access_type' => 'plan'])->assertSessionHasNoErrors();

    expect($user->memberships()->firstOrFail()->ends_at)->toBeNull();
});

test('a membership cannot be granted twice or with bad input', function (Closure $payload, string $field) {
    $user = User::factory()->create();
    $plan = MembershipPlan::factory()->create();
    $data = $payload($plan, $user);

    $this->post(route('admin.users.memberships.store', $user), $data)->assertSessionHasErrors($field);
})->with([
    'already active' => [function (MembershipPlan $plan, User $user) {
        Membership::factory()->for($user)->create();

        return ['membership_plan_id' => $plan->id, 'access_type' => 'lifetime'];
    }, 'membership_plan_id'],
    'inactive plan' => [fn (MembershipPlan $plan) => ['membership_plan_id' => MembershipPlan::factory()->create(['is_active' => false])->id, 'access_type' => 'lifetime'], 'membership_plan_id'],
    'date missing' => [fn (MembershipPlan $plan) => ['membership_plan_id' => $plan->id, 'access_type' => 'until'], 'ends_at'],
    'date in the past' => [fn (MembershipPlan $plan) => ['membership_plan_id' => $plan->id, 'access_type' => 'until', 'ends_at' => now()->subDay()->format('Y-m-d\TH:i')], 'ends_at'],
]);

test('extending a membership also extends its seats', function () {
    $owner = User::factory()->create();
    $membership = Membership::factory()->for($owner)->create(['ends_at' => now()->addDay()]);
    $seat = Membership::factory()->for(User::factory()->create())->create(['parent_membership_id' => $membership->id, 'ends_at' => now()->addDay()]);
    $newEnd = now()->addMonth()->format('Y-m-d\TH:i');

    $this->put(route('admin.users.memberships.update', [$owner, $membership]), ['access_type' => 'until', 'ends_at' => $newEnd])->assertSessionHasNoErrors();

    expect($membership->refresh()->ends_at->format('Y-m-d\TH:i'))->toBe($newEnd)
        ->and($seat->refresh()->ends_at->format('Y-m-d\TH:i'))->toBe($newEnd);
});

test('an expired membership can be restored', function () {
    $user = User::factory()->create();
    $membership = Membership::factory()->for($user)->create(['ends_at' => now()->subDay()]);

    $this->put(route('admin.users.memberships.update', [$user, $membership]), ['access_type' => 'lifetime'])->assertSessionHasNoErrors();

    expect($user->hasActiveMembership())->toBeTrue();
});

test('invalid memberships cannot be extended', function (Closure $state) {
    $user = User::factory()->create();
    $membership = $state($user);

    $this->put(route('admin.users.memberships.update', [$user, $membership]), ['access_type' => 'lifetime'])->assertSessionHasErrors('ends_at');
})->with([
    'revoked' => [fn (User $user) => Membership::factory()->for($user)->revoked()->create()],
    'seat' => [fn (User $user) => Membership::factory()->for($user)->create(['parent_membership_id' => Membership::factory()->create()->id])],
    'another active' => [function (User $user) {
        Membership::factory()->for($user)->create();

        return Membership::factory()->for($user)->create(['ends_at' => now()->subDay()]);
    }],
]);

test('memberships are scoped to their user', function () {
    $user = User::factory()->create();
    $membership = Membership::factory()->create();

    $this->put(route('admin.users.memberships.update', [$user, $membership]), ['access_type' => 'lifetime'])->assertNotFound();
    $this->post(route('admin.users.memberships.revoke', [$user, $membership]))->assertNotFound();

    expect($membership->refresh()->status)->toBe(MembershipStatus::Active);
});

test('revoking a membership ends its seats', function () {
    $owner = User::factory()->create();
    $guest = User::factory()->create();
    $membership = Membership::factory()->for($owner)->create();
    Membership::factory()->for($guest)->create(['parent_membership_id' => $membership->id]);

    $this->post(route('admin.users.memberships.revoke', [$owner, $membership]))->assertRedirect(route('admin.users.show', $owner));

    expect($owner->hasActiveMembership())->toBeFalse()
        ->and($guest->hasActiveMembership())->toBeFalse()
        ->and($membership->refresh()->revoked_at)->not->toBeNull();
});

test('revoking one seat keeps the owner active', function () {
    $owner = User::factory()->create();
    $guest = User::factory()->create();
    $membership = Membership::factory()->for($owner)->create();
    $seat = Membership::factory()->for($guest)->create(['parent_membership_id' => $membership->id]);

    $this->post(route('admin.users.memberships.revoke', [$guest, $seat]))->assertRedirect();

    expect($owner->hasActiveMembership())->toBeTrue()
        ->and($guest->hasActiveMembership())->toBeFalse();
});
