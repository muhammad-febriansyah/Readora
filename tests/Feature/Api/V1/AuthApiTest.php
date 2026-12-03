<?php

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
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

/**
 * Answer Google's tokeninfo endpoint as if it checked a token for this Google account.
 *
 * @param  array<string, mixed>  $claims
 */
function fakeGoogleToken(array $claims = []): void
{
    config(['services.google.client_ids' => ['web-client.apps.googleusercontent.com']]);

    Http::fake(['oauth2.googleapis.com/*' => Http::response([
        'iss' => 'https://accounts.google.com',
        'aud' => 'web-client.apps.googleusercontent.com',
        'sub' => '1234567890',
        'email' => 'Sari@Gmail.com',
        'email_verified' => 'true',
        'name' => 'Sari Wulandari',
        'exp' => (string) now()->addHour()->getTimestamp(),
        ...$claims,
    ])]);
}

test('a new reader signs up with Google and starts verified', function () {
    Notification::fake();
    fakeGoogleToken();

    $this->postJson(route('api.v1.auth.google'), ['id_token' => 'google-token', 'device_name' => 'Pixel 9', 'device_id' => 'phone-one'])
        ->assertCreated()
        ->assertJsonPath('user.email', 'sari@gmail.com')
        ->assertJsonPath('user.name', 'Sari Wulandari');

    $user = User::query()->where('email', 'sari@gmail.com')->firstOrFail();
    expect($user->hasVerifiedEmail())->toBeTrue()
        ->and($user->tokens()->pluck('device_id')->all())->toBe(['phone-one']);
    Notification::assertNotSentTo($user, VerifyEmailNotification::class);
});

test('a reader with the same email signs in with Google', function () {
    $user = User::factory()->create(['email' => 'sari@gmail.com']);
    fakeGoogleToken();

    $this->postJson(route('api.v1.auth.google'), ['id_token' => 'google-token', 'device_name' => 'Pixel 9'])
        ->assertOk()
        ->assertJsonPath('user.id', $user->id);

    expect(User::query()->count())->toBe(1)
        ->and(Hash::check('password', $user->fresh()->password))->toBeTrue();
});

test('google takes back an unverified account from whoever registered the email', function () {
    $user = User::factory()->unverified()->create(['email' => 'sari@gmail.com']);
    $user->createToken('someone else');
    fakeGoogleToken();

    $this->postJson(route('api.v1.auth.google'), ['id_token' => 'google-token', 'device_name' => 'Pixel 9', 'device_id' => 'phone-one'])
        ->assertOk();

    $user->refresh();
    expect($user->hasVerifiedEmail())->toBeTrue()
        ->and(Hash::check('password', $user->password))->toBeFalse()
        ->and($user->tokens()->pluck('device_id')->all())->toBe(['phone-one']);
});

test('google tokens that cannot be trusted are rejected', function (array $claims) {
    fakeGoogleToken($claims);

    $this->postJson(route('api.v1.auth.google'), ['id_token' => 'google-token', 'device_name' => 'Pixel 9'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('id_token');

    expect(User::query()->count())->toBe(0);
})->with([
    'another app' => [['aud' => 'other-client.apps.googleusercontent.com']],
    'another issuer' => [['iss' => 'https://evil.example']],
    'expired' => [['exp' => '1']],
    'unverified email' => [['email_verified' => 'false']],
]);

test('google sign in fails when google rejects the token', function () {
    config(['services.google.client_ids' => ['web-client.apps.googleusercontent.com']]);
    Http::fake(['oauth2.googleapis.com/*' => Http::response(['error' => 'invalid_token'], 400)]);

    $this->postJson(route('api.v1.auth.google'), ['id_token' => 'bad-token', 'device_name' => 'Pixel 9'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('id_token');
});

test('google sign in keeps the account rules of a password sign in', function () {
    fakeGoogleToken();
    $login = fn (string $deviceId) => $this->postJson(route('api.v1.auth.google'), ['id_token' => 'google-token', 'device_name' => 'Pixel 9', 'device_id' => $deviceId]);

    $user = User::factory()->create(['email' => 'sari@gmail.com']);
    $user->createToken('phone-one')->accessToken->forceFill(['device_id' => 'phone-one'])->save();
    $login('phone-two')->assertConflict()->assertJsonPath('code', 'signed_in_elsewhere');

    $user->tokens()->delete();
    $user->forceFill(['deactivated_at' => now()])->save();
    $login('phone-two')->assertForbidden();

    $user->forceFill(['deactivated_at' => null, 'two_factor_secret' => encrypt('secret'), 'two_factor_confirmed_at' => now()])->save();
    $login('phone-two')->assertConflict()->assertJsonPath('code', 'two_factor_required');
    expect($user->tokens()->count())->toBe(0);
});
