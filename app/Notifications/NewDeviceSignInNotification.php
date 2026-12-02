<?php

namespace App\Notifications;

use App\Notifications\Concerns\BuildsBrandedMail;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Warns the reader that their account signed in on a device it had not used before. A security
 * email, so it is always sent.
 */
class NewDeviceSignInNotification extends Notification implements ShouldQueue
{
    use BuildsBrandedMail, Queueable;

    public function __construct(public string $deviceName, public CarbonInterface $signedInAt) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $signedInAt = $this->signedInAt->copy()->setTimezone((string) config('app.timezone'));

        return $this->brandedMail(__('emails.new_device.subject'), [
            'badge' => ['text' => __('emails.new_device.badge'), 'tone' => 'danger'],
            'title' => __('emails.new_device.title'),
            'paragraphs' => [__('emails.new_device.intro')],
            'device' => [
                'name' => $this->deviceName,
                'detail' => __('emails.new_device.signed_in_at', [
                    'date' => $this->longDate($signedInAt),
                    'time' => $signedInAt->format('H.i T'),
                ]),
            ],
            'closing' => [__('emails.new_device.its_you')],
            'button' => ['label' => __('emails.new_device.button'), 'url' => route('password.request'), 'tone' => 'danger'],
            'note' => __('emails.new_device.note'),
            'reason' => __('emails.new_device.reason'),
        ]);
    }
}
