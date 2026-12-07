<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\District;
use App\Models\Division;
use App\Models\Listing;
use App\Models\PropertySubtype;
use App\Models\PropertyType;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\ListingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListingApprovalSettingTest extends TestCase
{
    use RefreshDatabase;

    protected PropertyType $propertyType;

    protected PropertySubtype $subtype;

    protected Division $division;

    protected District $district;

    protected Area $area;

    protected function setUp(): void
    {
        parent::setUp();

        $this->propertyType = PropertyType::create([
            'name' => 'Apartment', 'name_bn' => 'অ্যাপার্টমেন্ট', 'slug' => 'apartment-'.uniqid(), 'icon' => 'apartment',
        ]);
        $this->subtype = PropertySubtype::create([
            'property_type_id' => $this->propertyType->id,
            'name' => 'Family flat', 'name_bn' => 'ফ্যামিলি ফ্ল্যাট', 'slug' => 'family-flat-'.uniqid(),
        ]);
        $this->division = Division::create(['name' => 'Dhaka', 'name_bn' => 'ঢাকা', 'slug' => 'dhaka-'.uniqid()]);
        $this->district = District::create([
            'name' => 'Gulshan', 'name_bn' => 'গুলশান', 'slug' => 'gulshan-'.uniqid(), 'division_id' => $this->division->id,
        ]);
        $this->area = Area::create([
            'name' => 'Gulshan 1', 'name_bn' => 'গুলশান ১', 'slug' => 'gulshan-1-'.uniqid(), 'district_id' => $this->district->id,
        ]);
    }

    protected function listingData(array $overrides = []): array
    {
        return array_merge([
            'property_type_id' => $this->propertyType->id,
            'subtype_id' => $this->subtype->id,
            'division_id' => $this->division->id,
            'district_id' => $this->district->id,
            'area_id' => $this->area->id,
            'title' => 'Approval Setting Flat',
            'description' => 'A listing used to verify the approval setting.',
            'listing_type' => 'rent',
            'price' => 20000,
            'address' => 'House 1, Road 2',
        ], $overrides);
    }

    public function test_listing_is_pending_when_approval_is_required(): void
    {
        SiteSetting::set('listing_approval_required', 'true', 'boolean');

        $owner = User::factory()->create(['email_verified_at' => now()]);

        $listing = app(ListingService::class)->createListing($owner, $this->listingData());

        $this->assertSame('pending', $listing->status);
        $this->assertNull($listing->published_at);
        $this->assertNull($listing->expires_at);
        $this->assertDatabaseHas('listing_lifecycle_events', [
            'listing_id' => $listing->id,
            'event' => 'review_requested',
        ]);
    }

    public function test_listing_is_published_immediately_when_approval_is_disabled(): void
    {
        SiteSetting::set('listing_approval_required', 'false', 'boolean');

        $owner = User::factory()->create(['email_verified_at' => now()]);

        $listing = app(ListingService::class)->createListing($owner, $this->listingData());

        $this->assertSame('active', $listing->status);
        $this->assertNotNull($listing->published_at);
        $this->assertNotNull($listing->expires_at);
        $this->assertTrue(Listing::published()->whereKey($listing->id)->exists());
        $this->assertDatabaseHas('listing_lifecycle_events', [
            'listing_id' => $listing->id,
            'event' => 'approved',
        ]);
    }

    public function test_owner_edit_keeps_listing_active_when_approval_is_disabled(): void
    {
        SiteSetting::set('listing_approval_required', 'false', 'boolean');

        $owner = User::factory()->create(['email_verified_at' => now()]);

        $listing = Listing::create(array_merge($this->listingData(), [
            'user_id' => $owner->id,
            'slug' => 'active-flat-'.uniqid(),
            'status' => 'active',
            'published_at' => now(),
            'expires_at' => now()->addDays(30),
            'contact_name' => $owner->name,
        ]));

        $this->actingAs($owner)
            ->put('/dashboard/listings/'.$listing->id, $this->listingData(['title' => 'Updated Flat']))
            ->assertRedirect();

        $this->assertSame('active', $listing->fresh()->status);
        $this->assertSame('Updated Flat', $listing->fresh()->title);
    }
}
