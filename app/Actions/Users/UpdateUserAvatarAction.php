<?php

namespace App\Actions\Users;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class UpdateUserAvatarAction
{
    public const string DISK = 'public';

    /**
     * Replace the avatar, or remove it when no file is given.
     */
    public function handle(User $user, ?UploadedFile $avatar): void
    {
        $previousPath = $user->avatar;
        $path = $avatar === null ? null : $this->store($avatar);

        $user->forceFill(['avatar' => $path])->save();

        if ($previousPath !== null) {
            Storage::disk(self::DISK)->delete($previousPath);
        }
    }

    private function store(UploadedFile $avatar): string
    {
        return $avatar->store('avatars', self::DISK)
            ?: throw new RuntimeException('The avatar could not be stored.');
    }
}
