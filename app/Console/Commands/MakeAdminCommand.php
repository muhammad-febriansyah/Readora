<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('readora:make-admin {email : Email of an already registered user}')]
#[Description('Promote a registered user to admin')]
class MakeAdminCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $user = User::query()->firstWhere('email', $this->argument('email'));

        if ($user === null) {
            $this->components->error('User with that email was not found. Register the account first.');

            return self::FAILURE;
        }

        $user->forceFill([
            'role' => UserRole::Admin,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        $this->components->info("{$user->email} is now an admin.");

        return self::SUCCESS;
    }
}
