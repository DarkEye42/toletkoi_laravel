<?php

namespace App\Http\Controllers\Concerns;

use App\Models\PaymentTransaction;
use App\Payments\PaymentInitiation;

trait HandlesPaymentInitiation
{
    protected function paymentInitiationResponse(PaymentTransaction $payment, PaymentInitiation $initiation)
    {
        return match ($initiation->mode) {
            PaymentInitiation::REDIRECT => redirect()->to($initiation->redirectUrl),
            PaymentInitiation::FORM => view('dashboard.payments.redirect', [
                'url' => $initiation->redirectUrl,
                'payload' => $initiation->payload,
            ]),
            default => redirect()->route('dashboard.payments.show', $payment)
                ->with('status', $initiation->message ?? 'Payment is awaiting confirmation.'),
        };
    }
}
