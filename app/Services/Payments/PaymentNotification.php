<?php

namespace App\Services\Payments;

use App\Enums\PaymentStatus;

readonly class PaymentNotification
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public string $eventKey,
        public string $reference,
        public string $transactionId,
        public PaymentStatus $status,
        public int $amountInCents,
        public string $currency,
        public array $payload,
    ) {}
}
