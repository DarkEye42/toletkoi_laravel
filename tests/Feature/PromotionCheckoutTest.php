<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\District;
use App\Models\Division;
use App\Models\Listing;
use App\Models\ListingPromotion;
use App\Models\PaymentTransaction;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PromotionCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function makeUser(): User
    {
        return User::factory()->create(['email_verified_at' => now()]);
    }

    protected function makeListing(User $owner, array $overrides = []): Listing
    {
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
            'title' => 'Promotion Test Listing',
            'slug' => 'promotion-test-'.uniqid(),
            'description' => 'A listing used by promotion tests.',
            'listing_type' => 'rent',
            'price' => 25000,
            'bedrooms' => 2,
            'bathrooms' => 1,
            'address' => '123 Test Road',
            'status' => 'active',
        ], $overrides));
    }

    protected function fakeCallbackUrl(PaymentTransaction $payment): string
    {
        return URL::temporarySignedRoute('payments.callback', now()->addMinutes(10), [
            'gateway' => 'fake',
            'order_id' => $payment->order_id,
        ]);
    }

    protected function checkoutAndPay(User $user, Listing $listing, string $type = 'featured', int $days = 14): PaymentTransaction
    {
        $this->actingAs($user)->post(route('dashboard.listings.promote.checkout', $listing), [
            'type' => $type,
            'days' => $days,
            'gateway' => 'fake',
        ])->assertRedirect();

        $payment = PaymentTransaction::latest('id')->firstOrFail();
        $this->actingAs($user)->get($this->fakeCallbackUrl($payment))->assertRedirect();

        return $payment->fresh();
    }

    public function test_owner_can_view_promotion_page_for_own_listing_only(): void
    {
        $owner = $this->makeUser();
        $listing = $this->makeListing($owner);
        $other = $this->makeUser();

        $this->actingAs($owner)->get(route('dashboard.listings.promote', $listing))
            ->assertOk()
            ->assertSee('Boost');

        $this->actingAs($other)->get(route('dashboard.listings.promote', $listing))
            ->assertForbidden();
    }

    public function test_promotion_checkout_uses_config_price_and_creates_pending_payment(): void
    {
        $owner = $this->makeUser();
        $listing = $this->makeListing($owner);

        $this->actingAs($owner)->post(route('dashboard.listings.promote.checkout', $listing), [
            'type' => 'featured',
            'days' => 14,
            'gateway' => 'manual',
            'price' => 1,
        ])->assertRedirect();

        $payment = PaymentTransaction::sole();
        $this->assertSame('249.00', $payment->amount);
        $this->assertSame(PaymentTransaction::PENDING, $payment->status);
        $this->assertSame(PaymentTransaction::TYPE_PROMOTION, $payment->type);
        $this->assertSame($listing->id, $payment->payable_id);
        $this->assertSame(14, $payment->metadata['days']);
    }

    public function test_successful_promotion_payment_sets_listing_flags_and_blocks_repurchase(): void
    {
        $owner = $this->makeUser();
        $listing = $this->makeListing($owner);

        $payment = $this->checkoutAndPay($owner, $listing, 'featured', 14);

        $listing->refresh();
        $this->assertTrue($listing->is_featured);
        $this->assertFalse($listing->is_promoted);
        $this->assertNotNull($listing->featured_until);
        $this->assertTrue($listing->featured_until->isFuture());
        $this->assertSame(PaymentTransaction::SUCCESS, $payment->status);
        $this->assertDatabaseHas('listing_promotions', [
            'listing_id' => $listing->id,
            'type' => 'featured',
            'status' => ListingPromotion::STATUS_ACTIVE,
        ]);

        $this->actingAs($owner)->post(route('dashboard.listings.promote.checkout', $listing), [
            'type' => 'boost',
            'days' => 7,
            'gateway' => 'manual',
        ])->assertSessionHasErrors('promotion');

        $this->assertSame(1, PaymentTransaction::count());
    }

    public function test_premium_promotion_sets_both_flags(): void
    {
        $owner = $this->makeUser();
        $listing = $this->makeListing($owner);

        $this->checkoutAndPay($owner, $listing, 'premium', 14);

        $listing->refresh();
        $this->assertTrue($listing->is_featured);
        $this->assertTrue($listing->is_promoted);
        $this->assertTrue($listing->featured_until->isFuture());
        $this->assertTrue($listing->promoted_until->isFuture());
    }

    public function test_boost_promotion_sets_only_promoted(): void
    {
        $owner = $this->makeUser();
        $listing = $this->makeListing($owner);

        $this->checkoutAndPay($owner, $listing, 'boost', 7);

        $listing->refresh();
        $this->assertTrue($listing->is_promoted);
        $this->assertFalse($listing->is_featured);
        $this->assertNotNull($listing->promoted_until);
        $this->assertNull($listing->featured_until);
    }

    public function test_invalid_type_or_duration_is_rejected(): void
    {
        $owner = $this->makeUser();
        $listing = $this->makeListing($owner);

        $this->actingAs($owner)->post(route('dashboard.listings.promote.checkout', $listing), [
            'type' => 'nope',
            'days' => 1,
            'gateway' => 'manual',
        ])->assertSessionHasErrors('type');

        $this->actingAs($owner)->post(route('dashboard.listings.promote.checkout', $listing), [
            'type' => 'featured',
            'days' => 1,
            'gateway' => 'manual',
        ])->assertSessionHasErrors('days');

        $this->assertSame(0, PaymentTransaction::count());
    }

    public function test_expire_command_clears_expired_promotion_flags_and_keeps_active_ones(): void
    {
        $owner = $this->makeUser();

        $activeListing = $this->makeListing($owner, [
            'is_featured' => true,
            'featured_until' => now()->addDays(3),
        ]);
        $expiredListing = $this->makeListing($owner, [
            'is_promoted' => true,
            'promoted_until' => now()->subDay(),
        ]);

        ListingPromotion::create([
            'listing_id' => $activeListing->id,
            'user_id' => $owner->id,
            'type' => 'featured',
            'price' => 249,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(3),
            'status' => ListingPromotion::STATUS_ACTIVE,
        ]);

        $expiredPromotion = ListingPromotion::create([
            'listing_id' => $expiredListing->id,
            'user_id' => $owner->id,
            'type' => 'boost',
            'price' => 99,
            'starts_at' => now()->subDays(8),
            'ends_at' => now()->subDay(),
            'status' => ListingPromotion::STATUS_ACTIVE,
        ]);

        $this->artisan('promotions:expire')->assertSuccessful();

        $this->assertSame(ListingPromotion::STATUS_EXPIRED, $expiredPromotion->fresh()->status);
        $this->assertTrue($activeListing->fresh()->is_featured);
        $this->assertFalse($expiredListing->fresh()->is_promoted);
        $this->assertNull($expiredListing->fresh()->promoted_until);
        $this->assertSame(ListingPromotion::STATUS_ACTIVE, ListingPromotion::where('listing_id', $activeListing->id)->first()->status);
    }
}
