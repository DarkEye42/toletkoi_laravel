<?php

namespace App\Services;

use App\Exceptions\InvalidPaymentCallbackException;
use App\Models\PaymentTransaction;
use App\Payments\GatewayManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function __construct(
        protected GatewayManager $gateways,
    ) {}

    public function handleCallback(string $gatewayKey, Request $request): PaymentTransaction
    {
        $gateway = $this->gateways->driver($gatewayKey);

        if (! $gateway->isAvailable()) {
            throw new InvalidPaymentCallbackException('This payment gateway is not available.');
        }

        $result = $gateway->verifyCallback($request);

        return DB::transaction(function () use ($result) {
            $payment = PaymentTransaction::where('order_id', $result->orderId)
                ->lockForUpdate()
                ->firstOrFail();

            $terminal = in_array($payment->status, [
                PaymentTransaction::SUCCESS,
                PaymentTransaction::REFUNDED,
                PaymentTransaction::PARTIALLY_REFUNDED,
                PaymentTransaction::FAILED,
                PaymentTransaction::CANCELLED,
            ], true);

            if ($terminal) {
                return $payment;
            }

            $payment->update([
                'status' => $result->status,
                'gateway_transaction_id' => $result->gatewayTransactionId,
                'gateway_response' => $result->payload,
                'failure_reason' => $result->status === PaymentTransaction::FAILED ? $result->message : null,
                'paid_at' => $result->status === PaymentTransaction::SUCCESS ? now() : null,
            ]);

            return $payment->fresh();
        });
    }
}
