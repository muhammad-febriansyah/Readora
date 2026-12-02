<?php

namespace App\Notifications;

use App\Models\Order;
use App\Notifications\Concerns\BuildsBrandedMail;
use App\Repositories\SettingRepository;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The receipt of a paid order: a membership plan or a top-up of Libbi tokens.
 */
class PaymentSucceededNotification extends Notification implements ShouldQueue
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

    public function toMail(object $notifiable): MailMessage
    {
        $order = $this->order->loadMissing(['plan', 'aiTopUpPackage', 'coupon', 'membership']);
        $isTopUp = $order->isTopUp();
        $tokens = number_format((int) ($order->ai_tokens ?? $order->aiTopUpPackage->tokens ?? 0), 0, ',', '.');
        $plan = $order->plan->name ?? $order->itemName();

        $rows = [
            ['label' => __('emails.payment_succeeded.order_number'), 'value' => $order->order_number],
            ['label' => __('emails.payment_succeeded.item'), 'value' => $this->itemLabel($order)],
            ['label' => __('emails.payment_succeeded.price'), 'value' => $this->rupiah($order->subtotal)],
        ];

        if ($order->discount > 0) {
            $rows[] = [
                'label' => $order->coupon !== null ? __('emails.payment_succeeded.coupon', ['code' => $order->coupon->code]) : __('emails.payment_succeeded.discount'),
                'value' => '−'.$this->rupiah($order->discount),
            ];
        }

        return $this->brandedMail(
            $isTopUp ? __('emails.payment_succeeded.subject_tokens', ['tokens' => $tokens]) : __('emails.payment_succeeded.subject_membership', ['plan' => $plan]),
            [
                'badge' => ['text' => __('emails.payment_succeeded.badge'), 'tone' => 'success'],
                'title' => $isTopUp ? __('emails.payment_succeeded.title_tokens', ['tokens' => $tokens]) : __('emails.payment_succeeded.title_membership', ['plan' => $plan]),
                'paragraphs' => [$this->intro($order)],
                'rows' => $rows,
                'total' => ['label' => __('emails.payment_succeeded.total'), 'value' => $this->rupiah($order->total), 'highlight' => true],
                'button' => ['label' => __('emails.payment_succeeded.button'), 'url' => route('payment.return', ['order' => $order->id, 'hasil' => 'berhasil'])],
                'note' => __('emails.payment_succeeded.note'),
                'reason' => __('emails.payment_succeeded.reason'),
                'links' => [
                    ...$this->defaultLinks(app(SettingRepository::class)),
                    ['label' => __('emails.footer.refund'), 'url' => route('pages.show', 'refund')],
                ],
            ],
        );
    }

    private function intro(Order $order): string
    {
        if ($order->isTopUp()) {
            return __('emails.payment_succeeded.intro_tokens');
        }

        $endsAt = $order->membership?->ends_at;

        return $endsAt !== null
            ? __('emails.payment_succeeded.intro_until', ['date' => $this->longDate($endsAt)])
            : __('emails.payment_succeeded.intro_forever');
    }

    private function itemLabel(Order $order): string
    {
        $days = $order->plan?->duration_days;

        return $days !== null ? $order->itemName().' · '.__('emails.payment_succeeded.days', ['days' => $days]) : $order->itemName();
    }
}
