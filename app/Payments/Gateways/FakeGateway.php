<?php

namespace App\Payments\Gateways;

use App\Exceptions\InvalidPaymentCallbackException;
use App\Models\PaymentTransaction;
use App\Payments\Contracts\PaymentGateway;
use App\Payments\PaymentCallbackResult;
use App\Payments\PaymentInitiation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class FakeGateway implements PaymentGateway
{
    public function key(): string
    {
        return 'fake';
    }

    public function isAvailable(): bool
    {
        return (bool) config('payments.gateways.fake.enabled', false)
            && app()->environment(['local', 'testing']);
    }

    public function initiate(PaymentTransaction $transaction): PaymentInitiation
    {
        $url = URL::temporarySignedRoute('payments.callback', now()->addMinutes(30), [
            'gateway' => $this->key(),
            'order_id' => $transaction->order_id,
        ]);

        return new PaymentInitiation(PaymentInitiation::REDIRECT, $url);
    }

    public function verifyCallback(Request $request): PaymentCallbackResult
    {
        if (! $request->hasValidSignature()) {
            throw new InvalidPaymentCallbackException('Invalid payment callback signature.');
        }

        $orderId = (string) $request->query('order_id', '');
        if ($orderId === '') {
            throw new InvalidPaymentCallbackException('Missing payment order id.');
        }

        $status = strtoupper((string) $request->query('status', PaymentTransaction::SUCCESS));
        if (! in_array($status, [PaymentTransaction::SUCCESS, PaymentTransaction::FAILED, PaymentTransaction::CANCELLED], true)) {
            throw new InvalidPaymentCallbackException('Unsupported payment callback status.');
        }

        $payload = $request->query();
        unset($payload['signature']);

        return new PaymentCallbackResult(
            $orderId,
            $status,
            'FAKE-'.$orderId,
            $payload,
            $status === PaymentTransaction::SUCCESS ? null : 'Test payment was not completed.',
        );
    }
}
