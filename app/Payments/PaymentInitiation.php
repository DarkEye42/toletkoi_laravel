<?php

namespace App\Payments;

final class PaymentInitiation
{
    public const REDIRECT = 'redirect';

    public const FORM = 'form';

    public const PENDING = 'pending';

    public const COMPLETED = 'completed';

    public function __construct(
        public string $mode,
        public ?string $redirectUrl = null,
        public ?string $message = null,
        public array $payload = [],
    ) {}
}
