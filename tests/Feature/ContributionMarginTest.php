<?php

namespace Tests\Feature;

use App\Models\CreditPackage;
use App\Models\PaymentTransaction;
use App\Models\PromoCode;
use App\Models\PromoRedemption;
use App\Models\Referral;
use App\Models\ReferralCode;
use App\Models\RevenueEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesDashboardFixtures;
use Tests\TestCase;

class ContributionMarginTest extends TestCase
{
    use CreatesDashboardFixtures, RefreshDatabase;

    public function test_contribution_margin_subtracts_referral_and_promo_costs_from_net(): void
    {
        $admin = $this->makeAdmin();

        $payment = PaymentTransaction::create([
            'order_id' => 'TEST-'.uniqid(),
            'user_id' => $admin->id,
            'type' => PaymentTransaction::TYPE_CREDIT,
            'gateway' => 'fake',
            'amount' => 1000,
            'currency' => 'BDT',
            'status' => PaymentTransaction::SUCCESS,
        ]);

        RevenueEntry::create(['payment_transaction_id' => $payment->id, 'user_id' => $admin->id, 'source' => 'credit', 'gross_amount' => 1000,
            'gateway_fee' => 30, 'refund_amount' => 0, 'net_amount' => 970, 'currency' => 'BDT',
            'recognized_at' => now()]);

        CreditPackage::create(['name' => 'Starter', 'credits' => 50, 'price' => 49, 'is_active' => true]);
        $referrer = $this->verifiedUser();
        $code = ReferralCode::forUser($referrer);
        Referral::create(['referrer_id' => $referrer->id, 'referred_id' => $this->verifiedUser()->id,
            'referral_code_id' => $code->id, 'status' => 'qualified', 'rewarded_at' => now()]);

        PromoRedemption::create(['promo_code_id' => PromoCode::create([
            'code' => 'X', 'type' => 'percent', 'value' => 10, 'applies_to' => ['credit_package'],
            'per_user_limit' => 1, 'starts_at' => now()->subDay(), 'is_active' => true, 'created_by' => $admin->id,
        ])->id, 'user_id' => $admin->id, 'payment_transaction_id' => null,
            'discount_amount' => 25, 'status' => 'applied']);

        $this->actingAs($admin)->get('/admin/finance')->assertOk()->assertSee('Contribution Margin');

        $data = $this->actingAs($admin)->get('/admin/finance')->viewData();

        $this->assertEqualsWithDelta(970 - 49.00 - 25, $data['contribution_margin'], 0.01);
    }

    public function test_released_redemptions_are_not_counted_as_cost(): void
    {
        $admin = $this->makeAdmin();
        PromoRedemption::create(['promo_code_id' => PromoCode::create([
            'code' => 'X', 'type' => 'percent', 'value' => 10, 'applies_to' => ['credit_package'],
            'per_user_limit' => 1, 'starts_at' => now()->subDay(), 'is_active' => true, 'created_by' => $admin->id,
        ])->id, 'user_id' => $admin->id, 'payment_transaction_id' => null,
            'discount_amount' => 25, 'status' => 'released']);

        $data = $this->actingAs($admin)->get('/admin/finance')->viewData();

        $this->assertSame(0.0, (float) $data['promo_cost']);
    }
}
