<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Fortify\CreateNewUser;
use App\Concerns\PasswordValidationRules;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\UserResource;
use App\Models\User;
use App\Notifications\NewDeviceSignInNotification;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;

class AuthController extends Controller
{
    use PasswordValidationRules;

    private const int TOKEN_LIFETIME_DAYS = 90;

    /**
     * Register a member and issue a device token.
     */
    public function register(Request $request, CreateNewUser $createUser): JsonResponse
    {
        $device = $request->validate([
            'device_name' => ['required', 'string', 'max:100'],
            'device_id' => ['nullable', 'string', 'alpha_dash', 'max:64'],
        ]);

        $user = $createUser->create($request->only(['name', 'email', 'password', 'password_confirmation']));

        event(new Registered($user));

        return $this->tokenResponse($user, $device['device_name'], $device['device_id'] ?? null, 201);
    }

    /**
     * Exchange credentials for a device token.
     */
    public function login(Request $request, TwoFactorAuthenticationProvider $twoFactor): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:100'],
            'device_id' => ['nullable', 'string', 'alpha_dash', 'max:64'],
            'code' => ['nullable', 'string', 'max:10'],
            'recovery_code' => ['nullable', 'string', 'max:64'],
        ]);

        $user = User::query()->where('email', Str::lower($credentials['email']))->first();

        if ($user === null || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => __('Email atau kata sandi salah.')]);
        }

        if (! $user->isActive()) {
            return response()->json(['message' => __('Akun kamu dinonaktifkan. Hubungi admin untuk bantuan.')], 403);
        }

        if ($this->isSignedInElsewhere($user, $credentials['device_id'] ?? null)) {
            return response()->json([
                'message' => __('Akun ini sedang dipakai di perangkat lain. Keluar dulu dari perangkat itu, atau atur ulang kata sandi untuk mengeluarkan semua perangkat.'),
                'code' => 'signed_in_elsewhere',
            ], 409);
        }

        if ($user->hasEnabledTwoFactorAuthentication()) {
            $this->verifyTwoFactor($user, $credentials['code'] ?? null, $credentials['recovery_code'] ?? null, $twoFactor);
        }

        return $this->tokenResponse($user, $credentials['device_name'], $credentials['device_id'] ?? null);
    }

    /**
     * Revoke the token used for this request.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => __('Berhasil keluar.')]);
    }

    /**
     * Send a password reset link without revealing whether the email exists.
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'string', 'email']]);

        Password::sendResetLink($request->only('email'));

        return response()->json(['message' => __('Kalau email terdaftar, tautan atur ulang sudah dikirim.')]);
    }

    /**
     * Reset a password and revoke every device token.
     */
    public function resetPassword(Request $request): JsonResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => $this->passwordRules(),
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                $user->tokens()->delete();

                event(new PasswordReset($user));
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __('Tautan atur ulang tidak valid atau kedaluwarsa.')]);
        }

        return response()->json(['message' => __('Kata sandi berhasil diubah.')]);
    }

    /**
     * Resend the email verification link.
     */
    public function resendVerification(Request $request): JsonResponse
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $request->user()->sendEmailVerificationNotification();
        }

        return response()->json(['message' => __('Tautan verifikasi dikirim bila email belum terverifikasi.')]);
    }

    /**
     * Verify an email from the signed link opened on any device.
     */
    public function verifyEmail(string $id, string $hash): Response
    {
        $user = User::query()->findOrFail($id);

        abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403);

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return response()->view('email-verified');
    }

    /**
     * @throws ValidationException
     */
    private function verifyTwoFactor(User $user, ?string $code, ?string $recoveryCode, TwoFactorAuthenticationProvider $twoFactor): void
    {
        if (filled($code) && $twoFactor->verify(decrypt($user->two_factor_secret), $code)) {
            return;
        }

        if (filled($recoveryCode)) {
            $matchedCode = collect($user->recoveryCodes())->first(fn (string $storedCode): bool => hash_equals($storedCode, $recoveryCode));

            if ($matchedCode !== null) {
                $user->replaceRecoveryCode($matchedCode);

                return;
            }
        }

        throw ValidationException::withMessages(['code' => __('Kode autentikasi dua faktor wajib dan harus benar.')]);
    }

    /**
     * An account may be signed in on one device. Tokens of this same install are
     * replaced, so a phone that lost its token can sign in again; expired ones no
     * longer count.
     */
    private function isSignedInElsewhere(User $user, ?string $deviceId): bool
    {
        $user->tokens()->where('expires_at', '<=', now())->delete();

        if ($deviceId !== null) {
            $user->tokens()->where('device_id', $deviceId)->delete();
        }

        return $user->tokens()->exists();
    }

    /**
     * Remember the app language and the device of this sign-in, and warn the reader by email when the
     * account signs in on a device it has not used before. Apps that send no device id are not compared.
     */
    private function rememberDevice(User $user, string $deviceName, ?string $deviceId): void
    {
        $isNewDevice = $deviceId !== null && $user->last_device_id !== null && $user->last_device_id !== $deviceId;

        $user->forceFill(['locale' => app()->getLocale(), 'last_device_id' => $deviceId ?? $user->last_device_id])->save();

        if ($isNewDevice) {
            $user->notify(new NewDeviceSignInNotification($deviceName, now()));
        }
    }

    private function tokenResponse(User $user, string $deviceName, ?string $deviceId, int $status = 200): JsonResponse
    {
        $this->rememberDevice($user, $deviceName, $deviceId);
        $token = $user->createToken($deviceName, ['*'], now()->addDays(self::TOKEN_LIFETIME_DAYS));
        $token->accessToken->forceFill(['device_id' => $deviceId])->save();

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->accessToken->expires_at?->toIso8601String(),
            'user' => new UserResource($user),
        ], $status);
    }
}
