<?php

namespace App\Notifications;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Notifications\Concerns\BuildsBrandedMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the reader that an order expired or was declined, so they can try again.
 */
class PaymentFailedNotification extends Notification implements ShouldQueue
{
    use BuildsBrandedMail, Queueable;

    public function __construct(public Order $order) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Checked when the queued email is sent: stay quiet once the order was paid after all, or once the
     * reader paid for the same kind of item with a newer order.
     */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        $order = $this->order->fresh();

        if ($order === null || ! in_array($order->status, [OrderStatus::Failed, OrderStatus::Expired], true)) {
            return false;
        }

        return ! Order::query()
            ->where('user_id', $order->user_id)
            ->where('status', OrderStatus::Paid)
            ->where('id', '>', $order->id)
            ->when(
                $order->isTopUp(),
                fn ($query) => $query->whereNotNull('ai_top_up_package_id'),
                fn ($query) => $query->whereNotNull('membership_plan_id'),
            )
            ->exists();
    }

    public function toMail(object $notifiable): MailMessage
    {
        $order = $this->order->loadMissing(['plan', 'aiTopUpPackage']);
        $reason = $order->status === OrderStatus::Expired ? __('emails.payment_failed.reason_expired') : __('emails.payment_failed.reason_failed');

        return $this->brandedMail(__('emails.payment_failed.subject', ['item' => $order->itemName()]), [
            'badge' => ['text' => __('emails.payment_failed.badge'), 'tone' => 'danger'],
            'title' => __('emails.payment_failed.title'),
            'paragraphs' => [__('emails.payment_failed.intro')],
            'rows' => [
                ['label' => __('emails.payment_succeeded.order_number'), 'value' => $order->order_number],
                ['label' => __('emails.payment_succeeded.item'), 'value' => $order->itemName()],
                ['label' => __('emails.payment_failed.reason_label'), 'value' => $reason, 'tone' => 'danger'],
            ],
            'total' => ['label' => __('emails.payment_failed.total'), 'value' => $this->rupiah($order->total), 'highlight' => false],
            'button' => ['label' => __('emails.payment_failed.button'), 'url' => route('payment.return', ['order' => $order->id])],
            'note' => __('emails.payment_failed.note'),
            'reason' => __('emails.payment_failed.reason'),
        ]);
    }
}
