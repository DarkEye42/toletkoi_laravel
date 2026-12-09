<?php

namespace App\Services;

use App\Exceptions\InvalidPaymentCallbackException;
use App\Models\CreditPackage;
use App\Models\CreditTransaction;
use App\Models\Listing;
use App\Models\ListingPromotion;
use App\Models\PaymentTransaction;
use App\Models\RevenueEntry;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionTransaction;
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

    public function checkoutSubscription(User $user, SubscriptionPlan $plan, string $billingCycle, string $gatewayKey, ?string $ip = null): array
    {
        abort_unless($plan->is_active, 404);

        if (! in_array($billingCycle, ['monthly', 'yearly'], true)) {
            throw ValidationException::withMessages(['billing_cycle' => 'Choose a valid billing cycle.']);
        }

        $price = $billingCycle === 'yearly' ? $plan->price_yearly : $plan->price_monthly;

        if ((float) $price <= 0.0) {
            throw ValidationException::withMessages([
                'billing_cycle' => 'This billing cycle is not available for the selected plan.',
            ]);
        }

        $gateway = $this->availableGateway($gatewayKey);

        $payment = PaymentTransaction::create([
            'order_id' => (new PaymentTransaction)->generateOrderId(),
            'user_id' => $user->id,
            'type' => PaymentTransaction::TYPE_SUBSCRIPTION,
            'gateway' => $gatewayKey,
            'amount' => $price,
            'currency' => config('payments.currency', 'BDT'),
            'status' => PaymentTransaction::PENDING,
            'description' => $plan->name.' '.$billingCycle.' subscription',
            'payable_type' => SubscriptionPlan::class,
            'payable_id' => $plan->id,
            'payment_method' => $gatewayKey,
            'ip_address' => $ip,
            'metadata' => [
                'plan_id' => $plan->id,
                'billing_cycle' => $billingCycle,
                'audience' => $plan->audience,
            ],
        ]);

        return [
            'transaction' => $payment,
            'initiation' => $gateway->initiate($payment),
        ];
    }

    public function checkoutPromotion(User $user, Listing $listing, string $type, int $days, string $gatewayKey, ?string $ip = null): array
    {
        $typeConfig = config("promotions.types.{$type}");

        if (! is_array($typeConfig) || ! isset($typeConfig['durations'])) {
            throw ValidationException::withMessages(['type' => 'Choose a valid promotion type.']);
        }

        if (! array_key_exists($days, $typeConfig['durations'])) {
            throw ValidationException::withMessages(['days' => 'Invalid duration for this promotion type.']);
        }

        if ($listing->promotions()->active()->exists()) {
            throw ValidationException::withMessages(['promotion' => 'This listing already has an active promotion.']);
        }

        $gateway = $this->availableGateway($gatewayKey);
        $price = $typeConfig['durations'][$days];

        $payment = PaymentTransaction::create([
            'order_id' => (new PaymentTransaction)->generateOrderId(),
            'user_id' => $user->id,
            'type' => PaymentTransaction::TYPE_PROMOTION,
            'gateway' => $gatewayKey,
            'amount' => $price,
            'currency' => config('payments.currency', 'BDT'),
            'status' => PaymentTransaction::PENDING,
            'description' => $listing->title.' '.$days.'-day '.$typeConfig['label'].' promotion',
            'payable_type' => Listing::class,
            'payable_id' => $listing->id,
            'payment_method' => $gatewayKey,
            'ip_address' => $ip,
            'metadata' => [
                'promotion_type' => $type,
                'days' => $days,
            ],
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
            PaymentTransaction::TYPE_SUBSCRIPTION => $this->fulfillSubscription($payment),
            PaymentTransaction::TYPE_PROMOTION => $this->fulfillPromotion($payment),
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

    protected function fulfillSubscription(PaymentTransaction $payment): void
    {
        if (SubscriptionTransaction::where('transaction_id', $payment->order_id)->exists()) {
            return;
        }

        $plan = $payment->payable;

        if (! $plan instanceof SubscriptionPlan) {
            throw new RuntimeException('This subscription payment has no valid plan.');
        }

        $billingCycle = $payment->metadata['billing_cycle'] ?? 'monthly';

        if (! in_array($billingCycle, ['monthly', 'yearly'], true)) {
            throw new RuntimeException('This subscription payment has an invalid billing cycle.');
        }

        $previous = Subscription::where('user_id', $payment->user_id)
            ->where('status', 'active')
            ->lockForUpdate()
            ->first();

        if ($previous) {
            $previous->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'ends_at' => now(),
            ]);
        }

        $startsAt = now();
        $endsAt = $billingCycle === 'yearly'
            ? $startsAt->copy()->addYear()
            : $startsAt->copy()->addMonth();

        $subscription = Subscription::create([
            'user_id' => $payment->user_id,
            'subscription_plan_id' => $plan->id,
            'status' => 'active',
            'billing_cycle' => $billingCycle,
            'amount' => $payment->amount,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'next_billing_at' => $endsAt,
            'payment_method' => $payment->gateway,
            'external_subscription_id' => $payment->order_id,
        ]);

        SubscriptionTransaction::create([
            'subscription_id' => $subscription->id,
            'user_id' => $payment->user_id,
            'type' => $previous ? 'renewal' : 'subscription',
            'amount' => $payment->amount,
            'currency' => $payment->currency,
            'status' => 'completed',
            'payment_method' => $payment->gateway,
            'transaction_id' => $payment->order_id,
            'metadata' => [
                'payment_id' => $payment->id,
                'gateway_transaction_id' => $payment->gateway_transaction_id,
                'billing_cycle' => $billingCycle,
            ],
        ]);
    }

    protected function fulfillPromotion(PaymentTransaction $payment): void
    {
        if (ListingPromotion::where('payment_transaction_id', $payment->id)->exists()) {
            return;
        }

        $listing = $payment->payable;

        if (! $listing instanceof Listing) {
            throw new RuntimeException('This promotion payment has no valid listing.');
        }

        $type = $payment->metadata['promotion_type'] ?? null;
        $days = (int) ($payment->metadata['days'] ?? 0);
        $typeConfig = config("promotions.types.{$type}");

        if (! is_array($typeConfig) || $days <= 0) {
            throw new RuntimeException('This promotion payment has invalid metadata.');
        }

        $endsAt = now()->addDays($days);
        $update = [];

        if (! empty($typeConfig['flag_boost'])) {
            $update['is_promoted'] = true;
            $update['promoted_until'] = $endsAt;
        }

        if (! empty($typeConfig['flag_featured'])) {
            $update['is_featured'] = true;
            $update['featured_until'] = $endsAt;
        }

        if ($update !== []) {
            $listing->update($update);
        }

        ListingPromotion::create([
            'listing_id' => $listing->id,
            'user_id' => $payment->user_id,
            'payment_transaction_id' => $payment->id,
            'type' => $type,
            'price' => $payment->amount,
            'starts_at' => now(),
            'ends_at' => $endsAt,
            'status' => ListingPromotion::STATUS_ACTIVE,
            'metadata' => [
                'days' => $days,
                'payment_order_id' => $payment->order_id,
            ],
        ]);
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
