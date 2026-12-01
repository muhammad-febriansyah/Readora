<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Users\UpdateUserAvatarAction;
use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProfileController extends Controller
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Show the signed-in member.
     */
    public function show(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    /**
     * Update the member's name, email, phone, and address.
     */
    public function update(Request $request): UserResource
    {
        $user = $request->user();

        $user->fill($request->validate([...$this->profileRules($user->id), ...$this->contactRules()], $this->contactMessages()));

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($user->wasChanged('email')) {
            $user->sendEmailVerificationNotification();
        }

        return new UserResource($user);
    }

    /**
     * Upload or replace the member's avatar.
     */
    public function updateAvatar(Request $request, UpdateUserAvatarAction $updateAvatar): UserResource
    {
        $request->validate(['avatar' => ['required', ...$this->avatarRules()]], $this->contactMessages());

        $updateAvatar->handle($request->user(), $request->file('avatar'));

        return new UserResource($request->user());
    }

    /**
     * Remove the member's avatar.
     */
    public function destroyAvatar(Request $request, UpdateUserAvatarAction $updateAvatar): UserResource
    {
        $updateAvatar->handle($request->user(), null);

        return new UserResource($request->user());
    }

    /**
     * Change the password and sign out other devices.
     */
    public function updatePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password:sanctum'],
            'password' => $this->passwordRules(),
        ]);

        $user = $request->user();
        $user->update(['password' => $validated['password']]);
        $user->tokens()->whereKeyNot($user->currentAccessToken()->getKey())->delete();

        return response()->json(['message' => __('Kata sandi berhasil diubah.')]);
    }

    /**
     * Delete the account, as required for apps on Google Play and the App Store.
     */
    public function destroy(Request $request): JsonResponse
    {
        $request->validate(['password' => ['required', 'string', 'current_password:sanctum']]);

        $user = $request->user();

        if ($user->isAdmin()) {
            return response()->json(['message' => __('Akun admin dihapus dari panel admin.')], 403);
        }

        DB::transaction(function () use ($user): void {
            $user->tokens()->delete();
            $user->delete();
        });

        return response()->json(['message' => __('Akun berhasil dihapus.')]);
    }
}
