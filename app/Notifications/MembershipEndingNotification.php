<?php

namespace App\Notifications;

use App\Models\Highlight;
use App\Models\Membership;
use App\Models\ReadingProgress;
use App\Models\ReadingStreak;
use App\Notifications\Concerns\BuildsBrandedMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Reminds a member that their plan ends soon, with what they built while reading. Plans do not
 * renew by themselves, and the FAQ promises this reminder.
 */
class MembershipEndingNotification extends Notification implements ShouldQueue
{
    use BuildsBrandedMail, Queueable;

    public function __construct(public Membership $membership, public int $daysLeft) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Stay quiet when the plan was revoked or its end date changed before the email went out.
     */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        $membership = $this->membership->fresh();

        return $membership !== null
            && $membership->revoked_at === null
            && $membership->ends_at?->equalTo($this->membership->ends_at) === true;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $membership = $this->membership->loadMissing('plan');
        $endsAt = $membership->ends_at ?? now();
        $days = $this->daysLeft;

        return $this->brandedMail(trans_choice('emails.membership_ending.subject', $days, ['days' => $days]), [
            'badge' => ['text' => trans_choice('emails.membership_ending.badge', $days, ['days' => $days]), 'tone' => 'warning'],
            'title' => __('emails.membership_ending.title'),
            'plan' => [
                'label' => __('emails.membership_ending.plan_label'),
                'name' => $membership->plan->name,
                'until' => __('emails.membership_ending.plan_until', ['date' => $this->longDate($endsAt)]),
                'days' => $days,
                'days_label' => trans_choice('emails.membership_ending.days_left', $days),
            ],
            'stats' => $this->readingStats($membership->user_id),
            'button' => ['label' => __('emails.membership_ending.button'), 'url' => route('home').'#harga'],
            'note' => __('emails.membership_ending.note'),
            'reason' => __('emails.membership_ending.reason'),
        ]);
    }

    /**
     * Streak, finished books, and highlights, left out entirely for a member who has not read yet.
     *
     * @return list<array{value: string, label: string}>
     */
    private function readingStats(int $userId): array
    {
        $streak = ReadingStreak::query()->where('user_id', $userId)->first()?->currentDaysOn(now()) ?? 0;
        $finished = ReadingProgress::query()->where('user_id', $userId)->whereNotNull('completed_at')->count();
        $highlights = Highlight::query()->where('user_id', $userId)->count();

        if ($streak + $finished + $highlights === 0) {
            return [];
        }

        return [
            ['value' => (string) $streak, 'label' => __('emails.membership_ending.stat_streak')],
            ['value' => (string) $finished, 'label' => __('emails.membership_ending.stat_finished')],
            ['value' => (string) $highlights, 'label' => __('emails.membership_ending.stat_highlights')],
        ];
    }
}
