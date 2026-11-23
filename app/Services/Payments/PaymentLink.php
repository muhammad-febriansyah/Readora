<?php

namespace App\Services\Payments;

readonly class PaymentLink
{
    public function __construct(
        public string $reference,
        public string $url,
    ) {}
}
