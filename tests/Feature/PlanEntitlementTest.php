<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\District;
use App\Models\Division;
use App\Models\Listing;
use App\Models\PropertyType;
use App\Models\SiteSetting;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\CreditService;
use App\Services\ListingService;
use App\Services\PlanEntitlementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PlanEntitlementTest extends TestCase
{
    use RefreshDatabase;

    protected PropertyType $propertyType;

    protected Division $division;

    protected District $district;

    protected Area $area;

    protected function setUp(): void
    {
        parent::setUp();

        $this->propertyType = PropertyType::create(['name' => 'Apartment', 'name_bn' => 'Apartment', 'slug' => 'apartment-'.uniqid(), 'icon' => 'apartment']);
        $this->division = Division::create(['name' => 'Dhaka', 'name_bn' => 'Dhaka', 'slug' => 'dhaka-'.uniqid()]);
        $this->district = District::create(['name' => 'Gulshan', 'name_bn' => 'Gulshan', 'slug' => 'gulshan-'.uniqid(), 'division_id' => $this->division->id]);
        $this->area = Area::create(['name' => 'Gulshan 1', 'name_bn' => 'Gulshan 1', 'slug' => 'gulshan-1-'.uniqid(), 'district_id' => $this->district->id]);
    }

    protected function makeUser(): User
    {
        return User::factory()->create(['email_verified_at' => now()]);
    }

    protected function activatePlan(User $user, array $overrides = []): SubscriptionPlan
    {
        $plan = SubscriptionPlan::create(array_merge([
            'name' => 'Entitlement Plan '.uniqid(),
            'slug' => 'entitlement-plan-'.uniqid(),
            'audience' => 'owner',
            'price_monthly' => 299,
            'price_yearly' => 2999,
            'max_listings' => 2,
            'max_images_per_listing' => 3,
            'contact_unlocks_per_month' => 20,
        ], $overrides));

        Subscription::create([
            'user_id' => $user->id,
            'subscription_plan_id' => $plan->id,
            'status' => 'active',
            'billing_cycle' => 'monthly',
            'amount' => $plan->price_monthly,
            'starts_at' => now(),
            'ends_at' => now()->addMonth(),
        ]);

        return $plan;
    }

    protected function listingData(array $overrides = []): array
    {
        return array_merge([
            'property_type_id' => $this->propertyType->id,
            'division_id' => $this->division->id,
            'district_id' => $this->district->id,
            'area_id' => $this->area->id,
            'title' => 'Entitlement Flat '.uniqid(),
            'description' => 'A listing used to verify plan limits.',
            'listing_type' => 'rent',
            'price' => 20000,
            'address' => 'House 1, Road 2',
        ], $overrides);
    }

    protected function makeListing(User $user): Listing
    {
        return Listing::create(array_merge($this->listingData(), [
            'user_id' => $user->id,
            'slug' => 'entitlement-'.uniqid(),
            'status' => 'active',
            'contact_name' => $user->name,
        ]));
    }

    public function test_free_owner_plan_limits_listing_creation(): void
    {
        $user = $this->makeUser();
        $this->activatePlan($user, ['max_listings' => 2]);
        $this->makeListing($user);
        $this->makeListing($user);

        $this->expectException(ValidationException::class);

        app(ListingService::class)->createListing($user, $this->listingData());
    }

    public function test_plan_unlimited_listings_allows_more_than_two(): void
    {
        $user = $this->makeUser();
        $this->activatePlan($user, ['max_listings' => -1]);

        $service = app(ListingService::class);
        $service->createListing($user, $this->listingData());
        $service->createListing($user, $this->listingData());
        $service->createListing($user, $this->listingData());

        $this->assertSame(3, Listing::where('user_id', $user->id)->count());
    }

    public function test_image_limit_uses_active_plan_not_global_setting(): void
    {
        $user = $this->makeUser();
        $this->activatePlan($user, ['max_images_per_listing' => 3]);
        SiteSetting::set('max_images_per_listing', '10', 'integer');

        $this->assertSame(3, app(PlanEntitlementService::class)->maxImagesFor($user));
    }

    public function test_contact_unlock_allowance_uses_plan_column(): void
    {
        $user = $this->makeUser();
        $this->activatePlan($user, ['contact_unlocks_per_month' => 20, 'features' => null]);

        $entitlements = app(PlanEntitlementService::class);

        $this->assertSame(20, $entitlements->monthlyContactUnlocks($user));
        $this->assertTrue(app(CreditService::class)->hasSubscriptionAllowance($user));

        $user->activeSubscription->plan->update(['contact_unlocks_per_month' => 0]);
        $user->unsetRelation('activeSubscription');

        $this->assertFalse(app(CreditService::class)->hasSubscriptionAllowance($user->fresh()));
    }
}
