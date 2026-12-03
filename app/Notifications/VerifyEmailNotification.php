<?php

namespace App\Notifications;

use App\Models\User;
use App\Notifications\Concerns\BuildsBrandedMail;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Laravel's verification email in the Readora template, sent through the queue. The link still
 * comes from VerifyEmail::createUrlUsing in AppServiceProvider.
 */
class VerifyEmailNotification extends VerifyEmail implements ShouldQueue
{
    use BuildsBrandedMail, Queueable;

    /**
     * @param  User  $notifiable
     */
    public function toMail($notifiable): MailMessage
    {
        $minutes = (int) config('auth.verification.expire', 60);

        return $this->brandedMail(__('emails.verify.subject'), [
            'title' => __('emails.verify.title', ['name' => $notifiable->name]),
            'paragraphs' => [__('emails.verify.intro')],
            'button' => ['label' => __('emails.verify.button'), 'url' => $this->verificationUrl($notifiable)],
            'note' => __('emails.verify.note', ['minutes' => $minutes]),
            'reason' => __('emails.verify.reason'),
        ]);
    }
}
