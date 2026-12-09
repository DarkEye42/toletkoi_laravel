<?php

namespace App\Payments;

final class PaymentCallbackResult
{
    public function __construct(
        public string $orderId,
        public string $status,
        public ?string $gatewayTransactionId = null,
        public array $payload = [],
        public ?string $message = null,
    ) {}
}
