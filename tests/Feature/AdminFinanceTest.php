<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\CreditPackage;
use App\Models\District;
use App\Models\Division;
use App\Models\Listing;
use App\Models\ListingPromotion;
use App\Models\PaymentTransaction;
use App\Models\PropertyType;
use App\Models\RevenueEntry;
use App\Models\User;
use App\Services\CreditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminFinanceTest extends TestCase
{
    use RefreshDatabase;

    protected function makeUser(): User
    {
        return User::factory()->create(['email_verified_at' => now()]);
    }

    protected function makeAdmin(): User
    {
        $user = $this->makeUser();
        $role = Role::where('name', 'Admin')->first()
            ?? Role::create(['name' => 'Admin', 'slug' => 'admin', 'guard_name' => 'web']);
        $user->assignRole($role);

        return $user;
    }

    protected function makePackage(array $overrides = []): CreditPackage
    {
        return CreditPackage::create(array_merge([
            'name' => 'Finance Package '.uniqid(),
            'credits' => 50,
            'price' => 49,
            'bonus_credits' => 0,
            'description' => 'Test credit package',
            'is_active' => true,
            'sort_order' => 1,
        ], $overrides));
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
            'title' => 'Finance Test Listing',
            'slug' => 'finance-test-'.uniqid(),
            'description' => 'A listing used by finance tests.',
            'listing_type' => 'rent',
            'price' => 25000,
            'address' => '123 Test Road',
            'status' => 'active',
        ]);
    }

    protected function pendingCreditPayment(User $user, string $gateway = 'manual'): PaymentTransaction
    {
        $package = $this->makePackage();

        return PaymentTransaction::create([
            'order_id' => 'TLK-'.strtoupper(uniqid()),
            'user_id' => $user->id,
            'type' => PaymentTransaction::TYPE_CREDIT,
            'gateway' => $gateway,
            'amount' => $package->price,
            'currency' => 'BDT',
            'status' => PaymentTransaction::PENDING,
            'description' => $package->name.' credit package',
            'payable_type' => CreditPackage::class,
            'payable_id' => $package->id,
            'payment_method' => $gateway,
            'metadata' => ['credits' => $package->getTotalCredits()],
        ]);
    }

    protected function pendingPromotionPayment(User $owner, Listing $listing, string $type = 'featured', int $days = 14): PaymentTransaction
    {
        $price = config("promotions.types.{$type}.durations.{$days}");

        return PaymentTransaction::create([
            'order_id' => 'TLK-'.strtoupper(uniqid()),
            'user_id' => $owner->id,
            'type' => PaymentTransaction::TYPE_PROMOTION,
            'gateway' => 'manual',
            'amount' => $price,
            'currency' => 'BDT',
            'status' => PaymentTransaction::PENDING,
            'description' => $listing->title.' promotion',
            'payable_type' => Listing::class,
            'payable_id' => $listing->id,
            'payment_method' => 'manual',
            'metadata' => ['promotion_type' => $type, 'days' => $days],
        ]);
    }

    protected function makeRevenueEntry(User $user, string $source, float $gross, float $fee, ?\DateTimeInterface $recognizedAt = null): RevenueEntry
    {
        $type = match ($source) {
            RevenueEntry::CREDIT => PaymentTransaction::TYPE_CREDIT,
            RevenueEntry::SUBSCRIPTION => PaymentTransaction::TYPE_SUBSCRIPTION,
            default => PaymentTransaction::TYPE_PROMOTION,
        };

        $payment = PaymentTransaction::create([
            'order_id' => 'TLK-'.strtoupper(uniqid()),
            'user_id' => $user->id,
            'type' => $type,
            'gateway' => 'manual',
            'amount' => 1,
            'currency' => 'BDT',
            'status' => PaymentTransaction::SUCCESS,
            'paid_at' => $recognizedAt ?? now(),
        ]);

        return RevenueEntry::create([
            'payment_transaction_id' => $payment->id,
            'user_id' => $user->id,
            'source' => $source,
            'gross_amount' => $gross,
            'gateway_fee' => $fee,
            'refund_amount' => 0,
            'net_amount' => $gross - $fee,
            'currency' => 'BDT',
            'recognized_at' => $recognizedAt ?? now(),
        ]);
    }

    public function test_admin_can_view_finance_dashboard_with_revenue_totals(): void
    {
        $admin = $this->makeAdmin();
        $this->makeRevenueEntry($admin, RevenueEntry::CREDIT, 1000, 25);
        $this->makeRevenueEntry($admin, RevenueEntry::PROMOTION, 249, 0);

        $this->actingAs($admin)->get(route('admin.finance.index'))
            ->assertOk()
            ->assertSee('Gross Volume')
            ->assertSee('1,249.00')
            ->assertSee('Net Revenue');
    }

    public function test_range_filter_limits_revenue_entries(): void
    {
        $admin = $this->makeAdmin();
        $this->makeRevenueEntry($admin, RevenueEntry::CREDIT, 1234.56, 0, now()->subDays(40));
        $this->makeRevenueEntry($admin, RevenueEntry::CREDIT, 500, 0, now());

        $this->actingAs($admin)->get(route('admin.finance.index', ['range' => 7]))
            ->assertOk()
            ->assertSee('500.00')
            ->assertDontSee('1,234.56');
    }

    public function test_admin_can_mark_a_pending_manual_payment_paid_and_fulfilment_runs_once(): void
    {
        $admin = $this->makeAdmin();
        $user = $this->makeUser();
        $payment = $this->pendingCreditPayment($user);

        $this->actingAs($admin)->post(route('admin.finance.mark-paid', $payment))
            ->assertRedirect();

        $this->assertSame(PaymentTransaction::SUCCESS, $payment->fresh()->status);
        $this->assertSame(50, app(CreditService::class)->getBalance($user));

        $this->actingAs($admin)->post(route('admin.finance.mark-paid', $payment))
            ->assertRedirect();

        $this->assertSame(50, app(CreditService::class)->getBalance($user));
        $this->assertSame(1, RevenueEntry::where('payment_transaction_id', $payment->id)->count());
    }

    public function test_admin_cannot_mark_non_manual_payment_paid_manually(): void
    {
        $admin = $this->makeAdmin();
        $payment = $this->pendingCreditPayment($this->makeUser(), 'fake');

        $this->actingAs($admin)->post(route('admin.finance.mark-paid', $payment))
            ->assertSessionHas('error');

        $this->assertSame(PaymentTransaction::PENDING, $payment->fresh()->status);
    }

    public function test_full_refund_marks_payment_refunded_and_adjusts_revenue(): void
    {
        $admin = $this->makeAdmin();
        $owner = $this->makeUser();
        $listing = $this->makeListing($owner);
        $payment = $this->pendingPromotionPayment($owner, $listing);

        $this->actingAs($admin)->post(route('admin.finance.mark-paid', $payment))->assertRedirect();

        $this->assertTrue($listing->fresh()->is_featured);

        $this->actingAs($admin)->post(route('admin.finance.refund', $payment), [
            'amount' => 249,
            'reason' => 'Promotion cancelled by support',
        ])->assertRedirect();

        $payment->refresh();
        $listing->refresh();

        $this->assertSame(PaymentTransaction::REFUNDED, $payment->status);
        $this->assertSame('249.00', $payment->refunded_amount);
        $this->assertSame('249.00', $payment->revenueEntry->refund_amount);
        $this->assertSame('0.00', $payment->revenueEntry->net_amount);
        $this->assertFalse($listing->is_featured);
        $this->assertNull($listing->featured_until);
        $this->assertDatabaseHas('listing_promotions', [
            'payment_transaction_id' => $payment->id,
            'status' => ListingPromotion::STATUS_CANCELLED,
        ]);
    }

    public function test_partial_refund_sets_partially_refunded_and_partial_revenue_adjustment(): void
    {
        $admin = $this->makeAdmin();
        $owner = $this->makeUser();
        $listing = $this->makeListing($owner);
        $payment = $this->pendingPromotionPayment($owner, $listing);

        $this->actingAs($admin)->post(route('admin.finance.mark-paid', $payment))->assertRedirect();

        $this->actingAs($admin)->post(route('admin.finance.refund', $payment), [
            'amount' => 100,
        ])->assertRedirect();

        $payment->refresh();

        $this->assertSame(PaymentTransaction::PARTIALLY_REFUNDED, $payment->status);
        $this->assertSame('100.00', $payment->refunded_amount);
        $this->assertSame('100.00', $payment->revenueEntry->refund_amount);
        $this->assertSame('149.00', $payment->revenueEntry->net_amount);
        $this->assertFalse($listing->fresh()->is_featured);
        $this->assertSame(ListingPromotion::STATUS_CANCELLED, ListingPromotion::where('payment_transaction_id', $payment->id)->first()->status);
    }

    public function test_refund_cannot_exceed_remaining_amount_or_zero(): void
    {
        $admin = $this->makeAdmin();
        $owner = $this->makeUser();
        $listing = $this->makeListing($owner);
        $payment = $this->pendingPromotionPayment($owner, $listing);

        $this->actingAs($admin)->post(route('admin.finance.mark-paid', $payment))->assertRedirect();

        $this->actingAs($admin)->post(route('admin.finance.refund', $payment), [
            'amount' => 0,
        ])->assertSessionHasErrors('amount');

        $this->actingAs($admin)->post(route('admin.finance.refund', $payment), [
            'amount' => 300,
        ])->assertSessionHasErrors('amount');

        $this->assertSame(PaymentTransaction::SUCCESS, $payment->fresh()->status);
        $this->assertSame('0.00', $payment->fresh()->refunded_amount);
    }

    public function test_non_admin_cannot_access_finance_routes(): void
    {
        $this->actingAs($this->makeUser())
            ->get(route('admin.finance.index'))
            ->assertForbidden();
    }
}
