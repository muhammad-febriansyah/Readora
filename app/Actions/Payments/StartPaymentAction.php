<?php

namespace App\Actions\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\PaymentGatewayException;
use Illuminate\Support\Str;

class StartPaymentAction
{
    private const int ORDER_LIFETIME_HOURS = 24;

    public function __construct(private PaymentGateway $gateway) {}

    /**
     * Fields every new order shares.
     *
     * @return array<string, mixed>
     */
    public function orderDefaults(): array
    {
        return [
            'order_number' => 'RDR'.now()->format('ymd').Str::upper(Str::random(12)),
            'currency' => 'IDR',
            'status' => OrderStatus::Pending,
            'expires_at' => now()->addHours(self::ORDER_LIFETIME_HOURS),
        ];
    }

    /**
     * Open the hosted payment page of an order.
     *
     * @throws PaymentGatewayException
     */
    public function handle(Order $order): Order
    {
        try {
            $paymentLink = $this->gateway->createPaymentLink($order);
        } catch (PaymentGatewayException $exception) {
            $order->update(['status' => OrderStatus::Failed]);

            throw $exception;
        }

        $order->payments()->create([
            'provider' => $this->gateway->provider(),
            'provider_reference' => $paymentLink->reference,
            'payment_url' => $paymentLink->url,
            'amount' => $order->total,
            'status' => PaymentStatus::Pending,
            'expires_at' => $order->expires_at,
        ]);

        return $order->load('payments');
    }
}
