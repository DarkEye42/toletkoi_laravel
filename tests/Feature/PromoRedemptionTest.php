<?php

namespace Tests\Feature;

use App\Models\CreditPackage;
use App\Models\PaymentTransaction;
use App\Models\PromoCode;
use App\Models\PromoRedemption;
use App\Models\RevenueEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\CreatesDashboardFixtures;
use Tests\TestCase;

class PromoRedemptionTest extends TestCase
{
    use CreatesDashboardFixtures, RefreshDatabase;

    protected function checkoutWithPromo(User $user, string $code, string $type = 'credit'): PaymentTransaction
    {
        $package = CreditPackage::create(['name' => 'Standard', 'credits' => 150, 'price' => 129, 'is_active' => true]);

        $this->actingAs($user)->post(route('dashboard.credits.checkout', $package), [
            'gateway' => 'fake',
            'promo_code' => $code,
        ])->assertRedirect();

        return PaymentTransaction::sole();
    }

    public function test_percent_code_discounts_the_charged_amount(): void
    {
        $user = $this->verifiedUser();
        PromoCode::create(['code' => 'TEN', 'type' => 'percent', 'value' => 10, 'applies_to' => ['credit_package'],
            'per_user_limit' => 1, 'starts_at' => now()->subDay(), 'is_active' => true, 'created_by' => $user->id]);

        $payment = $this->checkoutWithPromo($user, 'TEN');

        $this->assertSame('116.10', $payment->amount);
        $this->assertSame('reserved', PromoRedemption::sole()->status);
        $this->assertSame(1, PromoCode::sole()->redemptions_count);
    }

    public function test_fixed_code_discounts_by_amount(): void
    {
        $user = $this->verifiedUser();
        PromoCode::create(['code' => 'BAK20', 'type' => 'fixed', 'value' => 20, 'applies_to' => ['credit_package'],
            'per_user_limit' => 1, 'starts_at' => now()->subDay(), 'is_active' => true, 'created_by' => $user->id]);

        $payment = $this->checkoutWithPromo($user, 'BAK20');
        $this->assertSame('109.00', $payment->amount);
    }

    public function test_successful_payment_applies_the_redemption(): void
    {
        $user = $this->verifiedUser();
        PromoCode::create(['code' => 'TEN', 'type' => 'percent', 'value' => 10, 'applies_to' => ['credit_package'],
            'per_user_limit' => 1, 'starts_at' => now()->subDay(), 'is_active' => true, 'created_by' => $user->id]);

        $payment = $this->checkoutWithPromo($user, 'TEN');
        $url = URL::temporarySignedRoute('payments.callback', now()->addMinutes(10), ['gateway' => 'fake', 'order_id' => $payment->order_id]);
        $this->actingAs($user)->get($url);

        $this->assertSame('applied', PromoRedemption::sole()->status);
        $this->assertSame('116.10', RevenueEntry::sole()->gross_amount);
    }

    public function test_replayed_callback_does_not_redeem_twice(): void
    {
        $user = $this->verifiedUser();
        PromoCode::create(['code' => 'TEN', 'type' => 'percent', 'value' => 10, 'applies_to' => ['credit_package'],
            'per_user_limit' => 1, 'starts_at' => now()->subDay(), 'is_active' => true, 'created_by' => $user->id]);

        $payment = $this->checkoutWithPromo($user, 'TEN');
        $url = URL::temporarySignedRoute('payments.callback', now()->addMinutes(10), ['gateway' => 'fake', 'order_id' => $payment->order_id]);
        $this->actingAs($user)->get($url);
        $this->actingAs($user)->get($url);

        $this->assertSame(1, PromoRedemption::count());
        $this->assertSame(1, PromoCode::sole()->redemptions_count);
    }

    public function test_releasing_after_expiry_still_decrements_the_count(): void
    {
        $user = $this->verifiedUser();
        $promo = PromoCode::create(['code' => 'TEN', 'type' => 'percent', 'value' => 10, 'applies_to' => ['credit_package'],
            'per_user_limit' => 1, 'starts_at' => now()->subDay(), 'ends_at' => now()->addDay(), 'is_active' => true, 'created_by' => $user->id]);

        $payment = $this->checkoutWithPromo($user, 'TEN');

        $promo->update(['is_active' => false, 'ends_at' => now()->subMinute()]);
        PromoRedemption::release($payment);

        $this->assertSame('released', PromoRedemption::sole()->status);
        $this->assertSame(0, $promo->fresh()->redemptions_count);
    }

    public function test_reservation_beyond_max_redemptions_is_rejected(): void
    {
        $user = $this->verifiedUser();
        PromoCode::create(['code' => 'ONCE', 'type' => 'percent', 'value' => 10, 'applies_to' => ['credit_package'],
            'max_redemptions' => 1, 'redemptions_count' => 1, 'per_user_limit' => 1,
            'starts_at' => now()->subDay(), 'is_active' => true, 'created_by' => $user->id]);

        $package = CreditPackage::create(['name' => 'Standard', 'credits' => 150, 'price' => 129, 'is_active' => true]);
        $this->actingAs($user)->post(route('dashboard.credits.checkout', $package), [
            'gateway' => 'fake', 'promo_code' => 'ONCE',
        ])->assertSessionHasErrors('promo_code');

        $this->assertSame(0, PaymentTransaction::count());
    }

    public function test_per_user_limit_is_enforced(): void
    {
        $user = $this->verifiedUser();
        PromoCode::create(['code' => 'ONCE', 'type' => 'percent', 'value' => 10, 'applies_to' => ['credit_package'],
            'per_user_limit' => 1, 'starts_at' => now()->subDay(), 'is_active' => true, 'created_by' => $user->id]);

        $package = CreditPackage::create(['name' => 'Standard', 'credits' => 150, 'price' => 129, 'is_active' => true]);
        $this->actingAs($user)->post(route('dashboard.credits.checkout', $package), ['gateway' => 'fake', 'promo_code' => 'ONCE']);
        $this->actingAs($user)->post(route('dashboard.credits.checkout', $package), ['gateway' => 'fake', 'promo_code' => 'ONCE'])
            ->assertSessionHasErrors('promo_code');
    }
}
