<?php

namespace App\Services\Payments;

use App\Models\Order;
use Illuminate\Http\Request;

interface PaymentGateway
{
    /**
     * The provider name stored with each payment.
     */
    public function provider(): string;

    /**
     * Create a hosted payment page for an order.
     *
     * @throws PaymentGatewayException
     */
    public function createPaymentLink(Order $order): PaymentLink;

    /**
     * Verify a webhook request and read its payment result.
     *
     * @throws InvalidPaymentWebhook
     */
    public function parseWebhook(Request $request): ?PaymentNotification;
}
