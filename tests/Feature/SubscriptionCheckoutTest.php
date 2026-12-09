<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\District;
use App\Models\Division;
use App\Models\Listing;
use App\Models\PaymentTransaction;
use App\Models\PropertyType;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SubscriptionCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function makeUser(): User
    {
        return User::factory()->create(['email_verified_at' => now()]);
    }

    protected function makeListing(User $owner): Listing
    {
        $type = PropertyType::create(['name' => 'Apartment', 'name_bn' => 'Apartment', 'slug' => 'apartment-'.uniqid(), 'icon' => 'apartment']);
        $division = Division::create(['name' => 'Dhaka', 'name_bn' => 'Dhaka', 'slug' => 'dhaka-'.uniqid()]);
        $district = District::create(['name' => 'Gulshan', 'name_bn' => 'Gulshan', 'slug' => 'gulshan-'.uniqid(), 'division_id' => $division->id]);
        $area = Area::create(['name' => 'Gulshan 1', 'name_bn' => 'Gulshan 1', 'slug' => 'gulshan-1-'.uniqid(), 'district_id' => $district->id]);

        return Listing::create([
            'user_id' => $owner->id,
            'property_type_id' => $type->id,
            'division_id' => $division->id,
            'district_id' => $district->id,
            'area_id' => $area->id,
            'title' => 'Subscription Test Listing',
            'slug' => 'subscription-test-'.uniqid(),
            'description' => 'A listing used by subscription tests.',
            'listing_type' => 'rent',
            'price' => 25000,
            'bedrooms' => 2,
            'bathrooms' => 1,
            'address' => '123 Test Road',
            'status' => 'active',
        ]);
    }

    protected function makePlan(array $overrides = []): SubscriptionPlan
    {
        return SubscriptionPlan::create(array_merge([
            'name' => 'Owner Test '.uniqid(),
            'slug' => 'owner-test-'.uniqid(),
            'audience' => 'owner',
            'description' => 'Test plan',
            'price_monthly' => 299,
            'price_yearly' => 2999,
            'max_listings' => 10,
            'max_images_per_listing' => 5,
            'contact_unlocks_per_month' => 20,
            'features' => ['10 listings'],
            'is_active' => true,
        ], $overrides));
    }

    protected function fakeCallbackUrl(PaymentTransaction $payment): string
    {
        return URL::temporarySignedRoute('payments.callback', now()->addMinutes(10), [
            'gateway' => 'fake',
            'order_id' => $payment->order_id,
        ]);
    }

    protected function checkoutAndPay(User $user, SubscriptionPlan $plan, string $cycle = 'monthly'): PaymentTransaction
    {
        $this->actingAs($user)->post(route('dashboard.subscription.checkout', $plan), [
            'billing_cycle' => $cycle,
            'gateway' => 'fake',
        ])->assertRedirect();

        $payment = PaymentTransaction::latest('id')->firstOrFail();
        $this->actingAs($user)->get($this->fakeCallbackUrl($payment))->assertRedirect();

        return $payment->fresh();
    }

    public function test_subscription_index_only_lists_plans_for_detected_audience(): void
    {
        $owner = $this->makeUser();
        $this->makeListing($owner);
        $this->seed(SubscriptionPlanSeeder::class);

        $this->actingAs($owner)->get(route('dashboard.subscription.index'))
            ->assertOk()
            ->assertSee('Owner Pro')
            ->assertDontSee('Tenant Pro');
    }

    public function test_paid_plan_checkout_creates_pending_payment_and_activation_replaces_active_plan(): void
    {
        $user = $this->makeUser();
        $plan = $this->makePlan();

        $this->actingAs($user)->post(route('dashboard.subscription.checkout', $plan), [
            'billing_cycle' => 'monthly',
            'gateway' => 'fake',
        ])->assertRedirect();

        $payment = PaymentTransaction::sole();
        $this->assertSame('299.00', $payment->amount);
        $this->assertSame(PaymentTransaction::PENDING, $payment->status);
        $this->assertSame(PaymentTransaction::TYPE_SUBSCRIPTION, $payment->type);

        $this->actingAs($user)->get($this->fakeCallbackUrl($payment))->assertRedirect();

        $subscription = Subscription::sole();
        $this->assertSame($plan->id, $subscription->subscription_plan_id);
        $this->assertSame('monthly', $subscription->billing_cycle);
        $this->assertTrue($subscription->isActive());
        $this->assertSame(PaymentTransaction::SUCCESS, $payment->fresh()->status);
        $this->assertDatabaseHas('subscription_transactions', [
            'user_id' => $user->id,
            'status' => 'completed',
            'transaction_id' => $payment->order_id,
        ]);
    }

    public function test_buying_another_plan_cancels_previous_active_subscription_immediately(): void
    {
        $user = $this->makeUser();
        $firstPlan = $this->makePlan(['name' => 'First Plan', 'slug' => 'first-plan-'.uniqid()]);
        $secondPlan = $this->makePlan(['name' => 'Second Plan', 'slug' => 'second-plan-'.uniqid()]);

        $this->checkoutAndPay($user, $firstPlan);
        $first = Subscription::sole();

        $this->checkoutAndPay($user, $secondPlan);

        $first->refresh();
        $this->assertSame('cancelled', $first->status);
        $this->assertSame($secondPlan->id, $user->fresh()->activeSubscription->subscription_plan_id);
        $this->assertSame(1, Subscription::where('user_id', $user->id)->where('status', 'active')->count());
    }

    public function test_free_plan_activation_cancels_paid_plan_without_payment(): void
    {
        $user = $this->makeUser();
        $paidPlan = $this->makePlan();
        $freePlan = $this->makePlan([
            'name' => 'Owner Free Test',
            'slug' => 'owner-free-test-'.uniqid(),
            'price_monthly' => 0,
            'price_yearly' => 0,
        ]);

        $this->checkoutAndPay($user, $paidPlan);
        $paymentCount = PaymentTransaction::count();

        $this->actingAs($user)->post(route('dashboard.subscription.checkout', $freePlan), [
            'billing_cycle' => 'monthly',
        ])->assertRedirect();

        $this->assertSame($paymentCount, PaymentTransaction::count());
        $this->assertSame($freePlan->id, $user->fresh()->activeSubscription->subscription_plan_id);
        $this->assertNull($user->fresh()->activeSubscription->ends_at);
        $this->assertSame(1, Subscription::where('user_id', $user->id)->where('status', 'active')->count());
    }

    public function test_paid_checkout_rejects_inactive_plan_and_missing_cycle_price(): void
    {
        $user = $this->makeUser();
        $inactive = $this->makePlan(['is_active' => false]);
        $noYearly = $this->makePlan(['name' => 'No Yearly', 'slug' => 'no-yearly-'.uniqid(), 'price_yearly' => 0]);

        $this->actingAs($user)
            ->post(route('dashboard.subscription.checkout', $inactive), ['billing_cycle' => 'monthly', 'gateway' => 'fake'])
            ->assertNotFound();

        $this->actingAs($user)
            ->post(route('dashboard.subscription.checkout', $noYearly), ['billing_cycle' => 'yearly', 'gateway' => 'fake'])
            ->assertSessionHasErrors('billing_cycle');

        $this->assertSame(0, PaymentTransaction::count());
    }
}
