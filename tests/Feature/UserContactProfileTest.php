<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => Storage::fake('public'));

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function profilePayload(User $user, array $overrides = []): array
{
    return ['name' => $user->name, 'email' => $user->email, ...$overrides];
}

test('members can save and clear phone and address from settings', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('profile.update'), profilePayload($user, ['phone' => '+6281234567890', 'address' => 'Jl. Merdeka 1, Jakarta']))
        ->assertSessionHasNoErrors();

    expect($user->refresh()->phone)->toBe('+6281234567890')->and($user->address)->toBe('Jl. Merdeka 1, Jakarta');

    $this->patch(route('profile.update'), profilePayload($user, ['phone' => '', 'address' => '']))->assertSessionHasNoErrors();

    expect($user->refresh()->phone)->toBeNull()->and($user->address)->toBeNull();
});

test('invalid contact details are rejected', function (string $field, string $value) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('profile.update'), profilePayload($user, [$field => $value]))
        ->assertSessionHasErrors($field);
})->with([
    'phone letters' => ['phone', '0812abc4567'],
    'phone too short' => ['phone', '0812'],
    'phone too long' => ['phone', '0812345678901234'],
    'address too long' => ['address', str_repeat('a', 501)],
]);

test('uploading an avatar replaces and deletes the previous file', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->patch(route('profile.update'), profilePayload($user, ['avatar' => UploadedFile::fake()->image('one.png', 200, 200)]))->assertSessionHasNoErrors();
    $firstPath = $user->refresh()->avatar;

    $this->patch(route('profile.update'), profilePayload($user, ['avatar' => UploadedFile::fake()->image('two.png', 200, 200)]))->assertSessionHasNoErrors();

    Storage::disk('public')->assertMissing($firstPath);
    Storage::disk('public')->assertExists($user->refresh()->avatar);
});

test('saving the profile without a file keeps the avatar', function () {
    $user = User::factory()->create(['avatar' => UploadedFile::fake()->image('a.png')->store('avatars', 'public')]);
    $path = $user->avatar;

    $this->actingAs($user)->patch(route('profile.update'), profilePayload($user))->assertSessionHasNoErrors();

    expect($user->refresh()->avatar)->toBe($path);
    Storage::disk('public')->assertExists($path);
});

test('members can remove their avatar from settings', function () {
    $user = User::factory()->create(['avatar' => UploadedFile::fake()->image('a.png')->store('avatars', 'public')]);
    $path = $user->avatar;

    $this->actingAs($user)->patch(route('profile.update'), profilePayload($user, ['remove_avatar' => '1']))->assertSessionHasNoErrors();

    expect($user->refresh()->avatar)->toBeNull();
    Storage::disk('public')->assertMissing($path);
});

test('unsafe or oversized avatars are rejected', function (Closure $file) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('profile.update'), profilePayload($user, ['avatar' => $file()]))
        ->assertSessionHasErrors('avatar');

    expect($user->refresh()->avatar)->toBeNull();
})->with([
    'svg' => [fn () => UploadedFile::fake()->createWithContent('a.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>')],
    'text' => [fn () => UploadedFile::fake()->create('a.txt', 10, 'text/plain')],
    'too large' => [fn () => UploadedFile::fake()->image('a.png', 200, 200)->size(2049)],
]);

test('deleting an account removes the avatar file', function () {
    $user = User::factory()->create(['avatar' => UploadedFile::fake()->image('a.png')->store('avatars', 'public')]);
    $path = $user->avatar;

    $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect();

    Storage::disk('public')->assertMissing($path);
});

test('the api updates contact details and returns them', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->patchJson(route('api.v1.me.update'), profilePayload($user, ['phone' => '081234567890', 'address' => 'Bandung']))
        ->assertOk()
        ->assertJsonPath('data.phone', '081234567890')
        ->assertJsonPath('data.address', 'Bandung');
});

test('the api cannot set an avatar path directly', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->patchJson(route('api.v1.me.update'), profilePayload($user, ['avatar' => '../../.env']))
        ->assertOk();

    expect($user->refresh()->avatar)->toBeNull();
});

test('the api uploads and removes an avatar', function () {
    $user = User::factory()->create();
    $this->actingAs($user, 'sanctum');

    $url = $this->post(route('api.v1.me.avatar.update'), ['avatar' => UploadedFile::fake()->image('a.webp', 200, 200)], ['Accept' => 'application/json'])
        ->assertOk()
        ->json('data.avatar_url');
    $path = $user->refresh()->avatar;

    expect($url)->toContain($path);

    $this->deleteJson(route('api.v1.me.avatar.destroy'))->assertOk()->assertJsonPath('data.avatar_url', null);

    Storage::disk('public')->assertMissing($path);
});

test('guests cannot change an avatar', function () {
    $this->postJson(route('api.v1.me.avatar.update'))->assertUnauthorized();
    $this->deleteJson(route('api.v1.me.avatar.destroy'))->assertUnauthorized();
});

test('contact details stay out of shared page props', function () {
    $user = User::factory()->create(['phone' => '081234567890', 'address' => 'Rahasia', 'avatar' => 'avatars/a.png']);

    $this->actingAs($user)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->missing('auth.user.phone')
        ->missing('auth.user.address')
        ->missing('auth.user.avatar')
        ->where('auth.user.avatar_url', Storage::disk('public')->url('avatars/a.png')));
});

test('admins see contact details only on the user detail page', function () {
    $user = User::factory()->create(['phone' => '081234567890', 'address' => 'Jakarta']);
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('admin.users.show', $user))->assertInertia(fn (Assert $page) => $page
        ->where('managedUser.phone', '081234567890')
        ->where('managedUser.address', 'Jakarta'));

    $this->get(route('admin.users.index'))->assertInertia(fn (Assert $page) => $page
        ->missing('users.data.0.phone')
        ->missing('users.data.0.address'));
});
