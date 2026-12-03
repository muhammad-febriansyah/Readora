<?php

use App\Enums\UserRole;
use App\Models\User;
use App\Models\UserLocation;
use Inertia\Testing\AssertableInertia as Assert;

test('non admins cannot manage users', function () {
    $member = User::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($member)->get(route('admin.users.index'))->assertForbidden();
    $this->post(route('admin.users.deactivate', $other))->assertForbidden();

    expect($other->refresh()->isActive())->toBeTrue();
});

test('admins can search and filter users without exposing secrets', function () {
    $admin = User::factory()->admin()->create(['name' => 'Admin Utama']);
    User::factory()->create(['name' => 'Budi Santoso', 'email' => 'budi@example.test']);
    User::factory()->create(['name' => 'Citra', 'deactivated_at' => now()]);

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['search' => 'budi', 'role' => UserRole::User->value, 'state' => 'active']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/users/index')
            ->has('users.data', 1)
            ->where('users.data.0.email', 'budi@example.test')
            ->missing('users.data.0.password')
            ->missing('users.data.0.two_factor_secret'));
});

test('admins can deactivate and reactivate a user', function () {
    $admin = User::factory()->admin()->create();
    $member = User::factory()->create();

    $this->actingAs($admin)->post(route('admin.users.deactivate', $member))->assertRedirect(route('admin.users.show', $member));
    expect($member->refresh()->isActive())->toBeFalse();

    $this->post(route('admin.users.activate', $member))->assertRedirect(route('admin.users.show', $member));
    expect($member->refresh()->isActive())->toBeTrue();
});

test('admins cannot deactivate themselves', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.users.deactivate', $admin))->assertRedirect();

    expect($admin->refresh()->isActive())->toBeTrue();
});

test('deactivated users are signed out on their next request', function () {
    $member = User::factory()->create(['deactivated_at' => now()]);

    $this->actingAs($member)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('status');

    $this->assertGuest();
});

test('deactivated users cannot stay logged in after entering the right password', function () {
    $member = User::factory()->create(['deactivated_at' => now()]);

    $this->post(route('login.store'), ['email' => $member->email, 'password' => 'password']);
    $this->get(route('dashboard'))->assertRedirect(route('login'));

    $this->assertGuest();
});

test('the user page shows where the reader uses the app', function () {
    $location = UserLocation::factory()->create(['city' => 'Kota Bandung', 'province' => 'Jawa Barat', 'country' => 'Indonesia']);
    $withoutPlace = User::factory()->create();

    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('admin.users.show', $location->user))->assertInertia(fn (Assert $page) => $page
        ->where('managedUser.location.city', 'Kota Bandung')
        ->where('managedUser.location.province', 'Jawa Barat')
        ->where('managedUser.location.country', 'Indonesia'));
    $this->get(route('admin.users.show', $withoutPlace))->assertInertia(fn (Assert $page) => $page->where('managedUser.location', null));
});
