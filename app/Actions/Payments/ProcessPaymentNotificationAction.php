<?php

namespace App\Actions\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentWebhookEvent;
use App\Notifications\PaymentFailedNotification;
use App\Services\Payments\PaymentNotification;
use Illuminate\Support\Facades\DB;

class ProcessPaymentNotificationAction
{
    public function __construct(private CompleteOrderAction $completeOrder) {}

    /**
     * Apply a verified payment notification, safely ignoring repeated deliveries.
     */
    public function handle(string $provider, PaymentNotification $notification): void
    {
        DB::transaction(function () use ($provider, $notification): void {
            $event = PaymentWebhookEvent::query()->createOrFirst(
                ['provider' => $provider, 'event_key' => $notification->eventKey],
                ['payload' => $notification->payload],
            );
            $event = PaymentWebhookEvent::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();

            if ($event->processed_at !== null) {
                return;
            }

            $event->update([
                'processed_at' => now(),
                'error_message' => $this->apply($provider, $notification),
            ]);
        });
    }

    /**
     * @return string|null A note when the notification could not be applied.
     */
    private function apply(string $provider, PaymentNotification $notification): ?string
    {
        $payment = Payment::query()
            ->with('order:id,total,currency,status')
            ->where('provider', $provider)
            ->where('provider_reference', $notification->reference)
            ->lockForUpdate()
            ->first();

        if ($payment === null) {
            return 'Payment reference not found.';
        }

        if ($notification->status === PaymentStatus::Paid) {
            if ($notification->currency !== $payment->order->currency || $notification->amountInCents !== $payment->order->total * 100) {
                return 'Paid amount does not match the order.';
            }

            $payment->update([
                'status' => PaymentStatus::Paid,
                'provider_transaction_id' => $notification->transactionId,
                'paid_at' => now(),
            ]);
            $this->completeOrder->handle($payment->order);

            return null;
        }

        if ($payment->status === PaymentStatus::Pending && $notification->status !== PaymentStatus::Pending) {
            $payment->update(['status' => $notification->status]);

            if ($payment->order->status === OrderStatus::Pending) {
                $payment->order->update([
                    'status' => $notification->status === PaymentStatus::Expired ? OrderStatus::Expired : OrderStatus::Failed,
                ]);
                $this->tellPayer($payment->order_id);
            }
        }

        return null;
    }

    /**
     * Email the payer that the order did not go through, once the change is saved.
     */
    private function tellPayer(int $orderId): void
    {
        $order = Order::query()->with('user')->find($orderId);

        $order?->user?->notify((new PaymentFailedNotification($order))->afterCommit());
    }
}
