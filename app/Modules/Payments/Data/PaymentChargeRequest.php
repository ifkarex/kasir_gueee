<?php

namespace App\Modules\Payments\Data;

final readonly class PaymentChargeRequest
{
    public function __construct(
        public string $reference,
        public string $orderNumber,
        public int $amount,
        public int $expiresInSeconds = 900,
    ) {}
}
