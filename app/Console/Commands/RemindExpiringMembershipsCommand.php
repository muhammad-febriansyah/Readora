<?php

namespace App\Console\Commands;

use App\Enums\MembershipStatus;
use App\Models\Membership;
use App\Notifications\MembershipEndingNotification;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;

#[Signature('readora:remind-expiring-memberships')]
#[Description('Email members whose plan ends in 7 days or tomorrow, unless they already have a plan that lasts longer')]
class RemindExpiringMembershipsCommand extends Command
{
    /**
     * Days before the end date on which a reminder goes out. The schedule runs once a day.
     */
    private const array REMIND_DAYS_BEFORE = [7, 1];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $sent = 0;

        foreach (self::REMIND_DAYS_BEFORE as $daysLeft) {
            $day = today()->addDays($daysLeft);

            Membership::query()
                ->where('status', MembershipStatus::Active)
                ->whereNull('revoked_at')
                ->whereNull('parent_membership_id')
                ->whereBetween('ends_at', [$day->startOfDay(), $day->endOfDay()])
                ->with('user')
                ->chunkById(200, function (Collection $memberships) use ($daysLeft, &$sent): void {
                    foreach ($memberships as $membership) {
                        if ($this->lastsLonger($membership)) {
                            continue;
                        }

                        $membership->user->notify(new MembershipEndingNotification($membership, $daysLeft));
                        $sent++;
                    }
                });
        }

        $this->components->info("{$sent} pengingat dikirim.");

        return self::SUCCESS;
    }

    /**
     * Whether the member already renewed: another plan of theirs is active past this end date.
     */
    private function lastsLonger(Membership $membership): bool
    {
        return Membership::query()
            ->currentlyActive()
            ->where('user_id', $membership->user_id)
            ->whereKeyNot($membership->id)
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', $membership->ends_at))
            ->exists();
    }
}
