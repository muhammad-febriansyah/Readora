<?php

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;

test('members can register and receive a token and verification email', function () {
    Notification::fake();

    $response = $this->postJson(route('api.v1.auth.register'), [
        'name' => 'Budi',
        'email' => 'budi@example.test',
        'password' => 'password-kuat',
        'password_confirmation' => 'password-kuat',
        'device_name' => 'Pixel 9',
    ])->assertCreated()->assertJsonPath('user.email', 'budi@example.test');

    expect($response->json('token'))->toBeString();
    Notification::assertSentTo(User::query()->where('email', 'budi@example.test')->firstOrFail(), VerifyEmailNotification::class);
});

test('members can log in, use the token, and log out', function () {
    $user = User::factory()->create();

    $token = $this->postJson(route('api.v1.auth.login'), [
        'email' => $user->email,
        'password' => 'password',
        'device_name' => 'iPhone',
    ])->assertOk()->json('token');

    $this->withToken($token)->getJson(route('api.v1.me.show'))->assertOk()->assertJsonPath('data.email', $user->email);
    $this->withToken($token)->postJson(route('api.v1.auth.logout'))->assertOk();

    expect($user->tokens()->count())->toBe(0);
});

test('a second device cannot sign in while the first one is signed in', function () {
    $user = User::factory()->create();
    $login = fn (string $deviceId) => $this->postJson(route('api.v1.auth.login'), [
        'email' => $user->email,
        'password' => 'password',
        'device_name' => 'Readora android',
        'device_id' => $deviceId,
    ]);

    $firstToken = $login('phone-one')->assertOk()->json('token');

    $login('phone-two')->assertConflict()->assertJsonPath('code', 'signed_in_elsewhere');
    expect($user->tokens()->pluck('device_id')->all())->toBe(['phone-one']);

    // Signing out on the first phone frees the account.
    $this->withToken($firstToken)->postJson(route('api.v1.auth.logout'))->assertOk();
    $this->app['auth']->forgetGuards();
    $login('phone-two')->assertOk();
});

test('the same device can sign in again and replaces its old token', function () {
    $user = User::factory()->create();
    $payload = ['email' => $user->email, 'password' => 'password', 'device_name' => 'Readora iOS', 'device_id' => 'phone-one'];

    $this->postJson(route('api.v1.auth.login'), $payload)->assertOk();
    $this->postJson(route('api.v1.auth.login'), $payload)->assertOk();

    expect($user->tokens()->count())->toBe(1);
});

test('an expired token does not keep a new device out', function () {
    $user = User::factory()->create();
    $user->createToken('old phone', ['*'], now()->subDay());

    $this->postJson(route('api.v1.auth.login'), ['email' => $user->email, 'password' => 'password', 'device_name' => 'Readora iOS'])->assertOk();

    expect($user->tokens()->count())->toBe(1);
});

test('the second device learns nothing before the password is right', function () {
    $user = User::factory()->create();
    $user->createToken('first phone');

    $this->postJson(route('api.v1.auth.login'), ['email' => $user->email, 'password' => 'salah', 'device_name' => 'Readora iOS'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

test('wrong credentials are rejected', function () {
    $user = User::factory()->create();

    $this->postJson(route('api.v1.auth.login'), ['email' => $user->email, 'password' => 'salah', 'device_name' => 'iPhone'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

test('deactivated accounts cannot log in or keep using a token', function () {
    $user = User::factory()->create();
    $token = $user->createToken('phone')->plainTextToken;
    $user->forceFill(['deactivated_at' => now()])->save();

    $this->postJson(route('api.v1.auth.login'), ['email' => $user->email, 'password' => 'password', 'device_name' => 'iPhone'])->assertForbidden();
    $this->withToken($token)->getJson(route('api.v1.me.show'))->assertForbidden();
});

test('accounts with two factor need a valid code for a token', function () {
    $user = User::factory()->withTwoFactor()->create();
    $payload = ['email' => $user->email, 'password' => 'password', 'device_name' => 'iPhone'];
    $provider = Mockery::mock(TwoFactorAuthenticationProvider::class);
    $provider->shouldReceive('verify')->andReturnUsing(fn (string $secret, string $code): bool => $code === '123456');
    $this->app->instance(TwoFactorAuthenticationProvider::class, $provider);

    $this->postJson(route('api.v1.auth.login'), $payload)->assertUnprocessable()->assertJsonValidationErrors('code');
    $this->postJson(route('api.v1.auth.login'), [...$payload, 'code' => '000000'])->assertUnprocessable();
    $this->postJson(route('api.v1.auth.login'), [...$payload, 'code' => '123456'])->assertOk();
});

test('forgot password does not reveal whether an email exists', function () {
    Notification::fake();
    $user = User::factory()->create();

    $known = $this->postJson(route('api.v1.auth.forgot-password'), ['email' => $user->email])->assertOk()->json('message');
    $unknown = $this->postJson(route('api.v1.auth.forgot-password'), ['email' => 'tidak-ada@example.test'])->assertOk()->json('message');

    expect($known)->toBe($unknown);
    Notification::assertSentTo($user, ResetPasswordNotification::class);
});

test('members verify their email from a signed link without a session', function () {
    $user = User::factory()->unverified()->create();
    $url = URL::temporarySignedRoute('api.v1.auth.email.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);

    $this->get($url)->assertOk()->assertSee('Email terverifikasi');

    expect($user->refresh()->hasVerifiedEmail())->toBeTrue();
});

test('tampered verification links are rejected', function () {
    $user = User::factory()->unverified()->create();
    $url = URL::temporarySignedRoute('api.v1.auth.email.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1('lain@example.test')]);

    $this->get($url)->assertForbidden();
    $this->get(route('api.v1.auth.email.verify', ['id' => $user->id, 'hash' => sha1($user->email)]))->assertForbidden();

    expect($user->refresh()->hasVerifiedEmail())->toBeFalse();
});

test('changing the password signs out other devices', function () {
    $user = User::factory()->create();
    $current = $user->createToken('current')->plainTextToken;
    $user->createToken('other');

    $this->withToken($current)->putJson(route('api.v1.me.password'), [
        'current_password' => 'password',
        'password' => 'password-baru-kuat',
        'password_confirmation' => 'password-baru-kuat',
    ])->assertOk();

    expect($user->tokens()->count())->toBe(1);
});

test('members can delete their account with their password', function () {
    $user = User::factory()->create();
    $token = $user->createToken('phone')->plainTextToken;

    $this->withToken($token)->deleteJson(route('api.v1.me.destroy'), ['password' => 'salah'])->assertUnprocessable();
    $this->withToken($token)->deleteJson(route('api.v1.me.destroy'), ['password' => 'password'])->assertOk();

    expect(User::query()->whereKey($user->id)->exists())->toBeFalse();
});
