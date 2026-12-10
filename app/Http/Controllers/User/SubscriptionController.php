<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Concerns\HandlesPaymentInitiation;
use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Payments\GatewayManager;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SubscriptionController extends Controller
{
    use HandlesPaymentInitiation;

    public function index(Request $request, GatewayManager $gateways)
    {
        $user = $request->user();

        $audience = $request->query('audience');

        if (! in_array($audience, ['tenant', 'owner'], true)) {
            $audience = $user->listings()->exists()
                || $user->hasAnyRole(['Landlord', 'Agent', 'Premium Landlord', 'Property Manager', 'Corporate'])
                ? 'owner'
                : 'tenant';
        }

        $plans = SubscriptionPlan::active()->audience($audience)->ordered()->get();
        $currentSubscription = $user->activeSubscription?->load('plan');

        if ($currentSubscription && ! $currentSubscription->isActive()) {
            $currentSubscription = null;
        }

        $availableGateways = $gateways->available();
        $defaultGateway = $gateways->defaultKey();

        return view('dashboard.subscription', compact(
            'plans',
            'currentSubscription',
            'audience',
            'availableGateways',
            'defaultGateway',
        ));
    }

    public function checkout(
        Request $request,
        SubscriptionPlan $plan,
        PaymentService $payments,
        GatewayManager $gateways,
    ) {
        abort_unless($plan->is_active, 404);

        $data = $request->validate([
            'billing_cycle' => ['required', Rule::in(['monthly', 'yearly'])],
        ]);

        $billingCycle = $data['billing_cycle'];
        $price = $billingCycle === 'yearly' ? $plan->price_yearly : $plan->price_monthly;

        $isFreePlan = (float) $plan->price_monthly <= 0.0 && (float) $plan->price_yearly <= 0.0;

        if ($isFreePlan) {
            $this->activateFreePlan($request->user(), $plan, $billingCycle);

            return back()->with('success', "Switched to {$plan->name} plan.");
        }

        if ((float) $price <= 0.0) {
            throw ValidationException::withMessages([
                'billing_cycle' => 'This billing cycle is not available for the selected plan.',
            ]);
        }

        $gatewayData = $request->validate([
            'gateway' => ['required', 'string', Rule::in(array_keys($gateways->available()))],
            'promo_code' => ['nullable', 'string', 'max:40'],
        ]);

        ['transaction' => $payment, 'initiation' => $initiation] = $payments->checkoutSubscription(
            $request->user(),
            $plan,
            $billingCycle,
            $gatewayData['gateway'],
            $gatewayData['promo_code'] ?? null,
            $request->ip(),
        );

        return $this->paymentInitiationResponse($payment, $initiation);
    }

    public function cancel()
    {
        $subscription = request()->user()->activeSubscription;

        if ($subscription) {
            $subscription->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'ends_at' => now(),
            ]);
        }

        return back()->with('success', 'Subscription cancelled successfully.');
    }

    protected function activateFreePlan($user, SubscriptionPlan $plan, string $billingCycle): void
    {
        DB::transaction(function () use ($user, $plan, $billingCycle) {
            Subscription::where('user_id', $user->id)
                ->where('status', 'active')
                ->update([
                    'status' => 'cancelled',
                    'cancelled_at' => now(),
                    'ends_at' => now(),
                ]);

            Subscription::create([
                'user_id' => $user->id,
                'subscription_plan_id' => $plan->id,
                'status' => 'active',
                'billing_cycle' => $billingCycle,
                'amount' => 0,
                'starts_at' => now(),
                'ends_at' => null,
                'payment_method' => null,
                'external_subscription_id' => null,
            ]);
        });
    }
}
