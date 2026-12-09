<?php

namespace App\Payments\Gateways;

use App\Exceptions\InvalidPaymentCallbackException;
use App\Models\PaymentTransaction;
use App\Payments\Contracts\PaymentGateway;
use App\Payments\PaymentCallbackResult;
use App\Payments\PaymentInitiation;
use Illuminate\Http\Request;

class ManualGateway implements PaymentGateway
{
    public function key(): string
    {
        return 'manual';
    }

    public function isAvailable(): bool
    {
        return (bool) config('payments.gateways.manual.enabled', true);
    }

    public function initiate(PaymentTransaction $transaction): PaymentInitiation
    {
        return new PaymentInitiation(
            PaymentInitiation::PENDING,
            null,
            config('payments.gateways.manual.instructions'),
        );
    }

    public function verifyCallback(Request $request): PaymentCallbackResult
    {
        throw new InvalidPaymentCallbackException('Manual payments require admin confirmation.');
    }
}
