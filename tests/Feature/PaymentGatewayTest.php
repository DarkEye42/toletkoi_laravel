<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\District;
use App\Models\Division;
use App\Models\Listing;
use App\Models\ListingPromotion;
use App\Models\PaymentTransaction;
use App\Models\PropertyType;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Payments\GatewayManager;
use App\Payments\Gateways\FakeGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PaymentGatewayTest extends TestCase
{
    use RefreshDatabase;

    protected function makeUser(): User
    {
        return User::factory()->create(['email_verified_at' => now()]);
    }

    protected function makeListing(?User $owner = null, array $overrides = []): Listing
    {
        $owner ??= $this->makeUser();

        $type = PropertyType::create(['name' => 'Apartment', 'name_bn' => 'Apartment', 'slug' => 'apartment-'.uniqid(), 'icon' => 'apartment']);
        $division = Division::create(['name' => 'Dhaka', 'name_bn' => 'Dhaka', 'slug' => 'dhaka-'.uniqid()]);
        $district = District::create(['name' => 'Gulshan', 'name_bn' => 'Gulshan', 'slug' => 'gulshan-'.uniqid(), 'division_id' => $division->id]);
        $area = Area::create(['name' => 'Gulshan 1', 'name_bn' => 'Gulshan 1', 'slug' => 'gulshan-1-'.uniqid(), 'district_id' => $district->id]);

        return Listing::create(array_merge([
            'user_id' => $owner->id,
            'property_type_id' => $type->id,
            'division_id' => $division->id,
            'district_id' => $district->id,
            'area_id' => $area->id,
            'title' => 'Payment Gateway Listing',
            'slug' => 'payment-gateway-'.uniqid(),
            'description' => 'A listing used by payment gateway tests.',
            'listing_type' => 'rent',
            'price' => 25000,
            'bedrooms' => 2,
            'bathrooms' => 1,
            'address' => '123 Test Road',
            'status' => 'active',
        ], $overrides));
    }

    public function test_payment_transaction_status_constants_and_payable_relation(): void
    {
        $user = $this->makeUser();
        $listing = $this->makeListing($user);

        $payment = PaymentTransaction::create([
            'order_id' => 'TLK-TEST-1',
            'user_id' => $user->id,
            'type' => PaymentTransaction::TYPE_PROMOTION,
            'gateway' => 'manual',
            'amount' => 99,
            'currency' => 'BDT',
            'status' => PaymentTransaction::SUCCESS,
            'payable_type' => Listing::class,
            'payable_id' => $listing->id,
            'paid_at' => now(),
        ]);

        $this->assertSame('SUCCESS', PaymentTransaction::SUCCESS);
        $this->assertTrue($payment->payable->is($listing));
        $this->assertSame(PaymentTransaction::TYPE_PROMOTION, $payment->type);
    }

    public function test_listing_promotion_active_scope(): void
    {
        $listing = $this->makeListing();

        $active = ListingPromotion::create([
            'listing_id' => $listing->id,
            'user_id' => $listing->user_id,
            'type' => 'boost',
            'price' => 49,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addDays(3),
            'status' => ListingPromotion::STATUS_ACTIVE,
        ]);

        ListingPromotion::create([
            'listing_id' => $listing->id,
            'user_id' => $listing->user_id,
            'type' => 'featured',
            'price' => 149,
            'starts_at' => now()->subDays(10),
            'ends_at' => now()->subDay(),
            'status' => ListingPromotion::STATUS_EXPIRED,
        ]);

        $this->assertSame([$active->id], ListingPromotion::active()->pluck('id')->all());
        $this->assertTrue($active->isActive());
    }

    public function test_subscription_plan_audience_scope(): void
    {
        SubscriptionPlan::create(['name' => 'Tenant Free', 'slug' => 'tenant-free', 'audience' => 'tenant', 'price_monthly' => 0, 'price_yearly' => 0]);
        SubscriptionPlan::create(['name' => 'Owner Pro', 'slug' => 'owner-pro', 'audience' => 'owner', 'price_monthly' => 199, 'price_yearly' => 1999]);

        $this->assertSame(['owner-pro'], SubscriptionPlan::audience('owner')->pluck('slug')->all());
    }

    public function test_fake_gateway_is_available_in_testing_and_manual_is_available(): void
    {
        $manager = app(GatewayManager::class);

        $this->assertTrue($manager->driver('fake')->isAvailable());
        $this->assertTrue($manager->driver('manual')->isAvailable());
        $this->assertContains('fake', array_keys($manager->available()));
        $this->assertContains('manual', array_keys($manager->available()));
    }

    public function test_sslcommerz_is_unavailable_without_credentials(): void
    {
        config()->set('payments.gateways.sslcommerz.enabled', false);

        $this->assertFalse(app(GatewayManager::class)->driver('sslcommerz')->isAvailable());
    }

    public function test_sslcommerz_sandbox_can_run_outside_production_without_verification_flag(): void
    {
        config()->set('payments.gateways.sslcommerz', array_merge(
            config('payments.gateways.sslcommerz'),
            [
                'enabled' => true,
                'store_id' => 'sandbox-store',
                'store_password' => 'sandbox-password',
                'sandbox' => true,
                'verified' => false,
            ]
        ));

        $this->assertTrue(app(GatewayManager::class)->driver('sslcommerz')->isAvailable());
    }

    public function test_sslcommerz_is_blocked_in_production_until_verified_and_live(): void
    {
        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            config()->set('payments.gateways.sslcommerz', array_merge(
                config('payments.gateways.sslcommerz'),
                [
                    'enabled' => true,
                    'store_id' => 'live-store',
                    'store_password' => 'live-password',
                    'sandbox' => false,
                    'verified' => false,
                ]
            ));

            $manager = app(GatewayManager::class);
            $gateway = $manager->driver('sslcommerz');

            $this->assertFalse($gateway->isAvailable());
            $this->assertNotContains('sslcommerz', array_keys($manager->available()));

            config()->set('payments.gateways.sslcommerz.verified', true);

            $this->assertTrue($gateway->isAvailable());
            $this->assertContains('sslcommerz', array_keys($manager->available()));

            config()->set('payments.gateways.sslcommerz.sandbox', true);

            $this->assertFalse($gateway->isAvailable());
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }

    public function test_fake_gateway_verifies_signed_callback(): void
    {
        $payment = $this->makePendingPayment();
        $url = URL::temporarySignedRoute('payments.callback', now()->addMinutes(10), [
            'gateway' => 'fake',
            'order_id' => $payment->order_id,
        ]);

        $result = app(FakeGateway::class)->verifyCallback(Request::create($url));

        $this->assertSame($payment->order_id, $result->orderId);
        $this->assertSame(PaymentTransaction::SUCCESS, $result->status);
    }

    public function test_fake_callback_requires_a_valid_signature(): void
    {
        $payment = $this->makePendingPayment();
        $url = URL::temporarySignedRoute('payments.callback', now()->addMinutes(10), [
            'gateway' => 'fake',
            'order_id' => $payment->order_id,
        ]);

        $this->get($url.'&tampered=1')->assertStatus(400);

        $this->assertSame(PaymentTransaction::PENDING, $payment->fresh()->status);
    }

    public function test_unknown_gateway_returns_not_found(): void
    {
        $this->get('/payments/callback/nope')->assertNotFound();
    }

    protected function makePendingPayment(): PaymentTransaction
    {
        $user = $this->makeUser();

        return PaymentTransaction::create([
            'order_id' => 'TLK-PENDING-'.uniqid(),
            'user_id' => $user->id,
            'type' => PaymentTransaction::TYPE_CREDIT,
            'gateway' => 'fake',
            'amount' => 49,
            'currency' => 'BDT',
            'status' => PaymentTransaction::PENDING,
            'description' => 'Starter credit package',
        ]);
    }
}
