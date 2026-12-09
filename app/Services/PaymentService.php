<?php

namespace App\Services;

use App\Exceptions\InvalidPaymentCallbackException;
use App\Models\CreditPackage;
use App\Models\CreditTransaction;
use App\Models\PaymentTransaction;
use App\Models\RevenueEntry;
use App\Models\User;
use App\Payments\Contracts\PaymentGateway;
use App\Payments\GatewayManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class PaymentService
{
    public function __construct(
        protected GatewayManager $gateways,
    ) {}

    public function checkoutCreditPackage(User $user, CreditPackage $package, string $gatewayKey, ?string $ip = null): array
    {
        abort_unless($package->is_active, 404);

        $gateway = $this->availableGateway($gatewayKey);

        $payment = PaymentTransaction::create([
            'order_id' => (new PaymentTransaction)->generateOrderId(),
            'user_id' => $user->id,
            'type' => PaymentTransaction::TYPE_CREDIT,
            'gateway' => $gatewayKey,
            'amount' => $package->price,
            'currency' => config('payments.currency', 'BDT'),
            'status' => PaymentTransaction::PENDING,
            'description' => $package->name.' credit package',
            'payable_type' => CreditPackage::class,
            'payable_id' => $package->id,
            'payment_method' => $gatewayKey,
            'ip_address' => $ip,
            'metadata' => ['credits' => (int) $package->getTotalCredits()],
        ]);

        return [
            'transaction' => $payment,
            'initiation' => $gateway->initiate($payment),
        ];
    }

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

            if ($result->status === PaymentTransaction::SUCCESS) {
                $this->fulfill($payment);
                $this->recordRevenue($payment);
            }

            return $payment->fresh();
        });
    }

    public function gatewayFee(PaymentTransaction $payment): float
    {
        $percent = (float) config("payments.gateways.{$payment->gateway}.fee_percent", 0);
        $fixed = (float) config("payments.gateways.{$payment->gateway}.fee_fixed", 0);

        return round(((float) $payment->amount * $percent / 100) + $fixed, 2);
    }

    public function revenueSource(string $type): string
    {
        return match ($type) {
            PaymentTransaction::TYPE_CREDIT => RevenueEntry::CREDIT,
            PaymentTransaction::TYPE_SUBSCRIPTION => RevenueEntry::SUBSCRIPTION,
            PaymentTransaction::TYPE_PROMOTION => RevenueEntry::PROMOTION,
            default => $type,
        };
    }

    protected function availableGateway(string $gatewayKey): PaymentGateway
    {
        try {
            $gateway = $this->gateways->driver($gatewayKey);
        } catch (\InvalidArgumentException) {
            throw ValidationException::withMessages(['gateway' => 'This payment method is not available.']);
        }

        if (! $gateway->isAvailable()) {
            throw ValidationException::withMessages(['gateway' => 'This payment method is not available.']);
        }

        return $gateway;
    }

    protected function fulfill(PaymentTransaction $payment): void
    {
        match ($payment->type) {
            PaymentTransaction::TYPE_CREDIT => $this->fulfillCredit($payment),
            default => throw new RuntimeException("Unsupported payment product [{$payment->type}]."),
        };
    }

    protected function fulfillCredit(PaymentTransaction $payment): void
    {
        $alreadyCredited = CreditTransaction::where('reference_type', PaymentTransaction::class)
            ->where('reference_id', $payment->id)
            ->where('type', 'purchase')
            ->exists();

        if ($alreadyCredited) {
            return;
        }

        $package = $payment->payable;
        $credits = $package instanceof CreditPackage
            ? (int) $package->getTotalCredits()
            : (int) ($payment->metadata['credits'] ?? 0);

        if ($credits <= 0) {
            throw new RuntimeException('This credit payment has no credits to fulfil.');
        }

        app(CreditService::class)->addPurchasedCredits($payment->user, $credits, $payment, $payment->description ?? 'Credit purchase');
    }

    protected function recordRevenue(PaymentTransaction $payment): void
    {
        if ($payment->revenueEntry()->exists()) {
            return;
        }

        $gross = (float) $payment->amount;
        $fee = $this->gatewayFee($payment);

        $payment->update([
            'gateway_fee' => $fee,
            'net_amount' => $gross - $fee,
        ]);

        RevenueEntry::create([
            'payment_transaction_id' => $payment->id,
            'user_id' => $payment->user_id,
            'source' => $this->revenueSource($payment->type),
            'gross_amount' => $gross,
            'gateway_fee' => $fee,
            'refund_amount' => 0,
            'net_amount' => $gross - $fee,
            'currency' => $payment->currency,
            'recognized_at' => $payment->paid_at ?? now(),
            'metadata' => ['gateway' => $payment->gateway, 'type' => $payment->type],
        ]);
    }
}
