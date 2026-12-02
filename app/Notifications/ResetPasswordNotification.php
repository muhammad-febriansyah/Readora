<?php

namespace App\Notifications;

use App\Notifications\Concerns\BuildsBrandedMail;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Laravel's password reset email in the Readora template, sent through the queue.
 */
class ResetPasswordNotification extends ResetPassword implements ShouldQueue
{
    use BuildsBrandedMail, Queueable;

    /**
     * @param  mixed  $notifiable
     */
    public function toMail($notifiable): MailMessage
    {
        $minutes = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

        return $this->brandedMail(__('emails.reset.subject'), [
            'title' => __('emails.reset.title'),
            'paragraphs' => [__('emails.reset.intro')],
            'button' => ['label' => __('emails.reset.button'), 'url' => $this->resetUrl($notifiable)],
            'note' => __('emails.reset.note', ['minutes' => $minutes]),
            'reason' => __('emails.reset.reason'),
        ]);
    }
}
