<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SubscriptionController extends Controller
{
    public function index()
    {
        $plans = SubscriptionPlan::where('is_active', true)->orderBy('price_monthly', 'asc')->get();
        $currentSubscription = Auth::user()->activeSubscription;

        return view('dashboard.subscription', compact('plans', 'currentSubscription'));
    }

    public function subscribe(Request $request, SubscriptionPlan $plan)
    {
        if (! $plan->is_active) {
            return back()->withErrors(['error' => 'This plan is no longer available.']);
        }

        if ((float) $plan->price_monthly > 0.0) {
            return back()->with('error', 'Paid subscription checkout requires live payment gateway activation (Phase 2).');
        }

        $user = Auth::user();

        if ($user->activeSubscription) {
            $user->activeSubscription->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'ends_at' => now(),
            ]);
        }

        Subscription::create([
            'user_id' => $user->id,
            'subscription_plan_id' => $plan->id,
            'status' => 'active',
            'billing_cycle' => 'monthly',
            'amount' => 0,
            'starts_at' => now(),
            'ends_at' => now()->addDays(30),
        ]);

        return back()->with('success', "Switched to {$plan->name} plan.");
    }

    public function cancel()
    {
        $subscription = Auth::user()->activeSubscription;

        if ($subscription) {
            $subscription->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'ends_at' => now(),
            ]);
        }

        return back()->with('success', 'Subscription cancelled successfully.');
    }
}
