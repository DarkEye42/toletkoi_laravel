<?php

namespace Tests\Feature;

use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\CreditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreditServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function subscribe(User $user, ?array $features): Subscription
    {
        $plan = SubscriptionPlan::create([
            'name' => 'Test Plan',
            'slug' => 'test-plan-'.uniqid(),
            'price_monthly' => 500,
            'features' => $features,
        ]);

        return Subscription::create([
            'user_id' => $user->id,
            'subscription_plan_id' => $plan->id,
            'status' => 'active',
            'billing_cycle' => 'monthly',
            'amount' => 500,
            'starts_at' => now(),
            'ends_at' => now()->addMonth(),
        ]);
    }

    public function test_null_plan_features_do_not_raise_an_error(): void
    {
        $user = User::factory()->create();
        $this->subscribe($user, null);

        set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
            throw new \ErrorException($message, 0, $severity, $file, $line);
        });

        try {
            $hasAllowance = app(CreditService::class)->hasSubscriptionAllowance($user);
        } finally {
            restore_error_handler();
        }

        $this->assertFalse($hasAllowance);
    }

    public function test_subscription_allowance_is_granted_when_feature_limit_is_set(): void
    {
        $user = User::factory()->create();
        $this->subscribe($user, ['contact_unlocks_per_month' => 10]);

        $this->assertTrue(app(CreditService::class)->hasSubscriptionAllowance($user));
    }

    public function test_subscription_allowance_is_denied_when_feature_limit_is_zero(): void
    {
        $user = User::factory()->create();
        $this->subscribe($user, ['contact_unlocks_per_month' => 0]);

        $this->assertFalse(app(CreditService::class)->hasSubscriptionAllowance($user));
    }
}
