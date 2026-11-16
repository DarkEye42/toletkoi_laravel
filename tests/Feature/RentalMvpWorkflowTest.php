<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\CreditWallet;
use App\Models\District;
use App\Models\Division;
use App\Models\Listing;
use App\Models\PropertySubtype;
use App\Models\PropertyType;
use App\Models\User;
use App\Services\CreditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Master_Prompt §36 gaps not covered by the lifecycle/admin suites:
 * - Search filters (price range, category, location) and pagination.
 * - Owner cannot edit or delete another user's listing (IDOR guard).
 * - Insufficient credits reject contact unlock without charging.
 */
class RentalMvpWorkflowTest extends TestCase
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

    protected function makeListing(User $owner, array $overrides = []): Listing
    {
        return Listing::create(array_merge([
            'user_id' => $owner->id,
            'property_type_id' => $this->propertyType->id,
            'property_subtype_id' => $this->subtype->id,
            'division_id' => $this->division->id,
            'district_id' => $this->district->id,
            'area_id' => $this->area->id,
            'title' => 'Workflow Test Listing',
            'slug' => 'workflow-test-'.uniqid(),
            'description' => 'A listing used by the workflow test suite.',
            'listing_type' => 'rent',
            'price' => 25000,
            'bedrooms' => 2,
            'bathrooms' => 1,
            'address' => '123 Test Road',
            'contact_name' => 'Owner Name',
            'contact_phone' => '01712345678',
            'status' => 'pending',
        ], $overrides));
    }

    protected function publishListing(User $owner, array $overrides = []): Listing
    {
        return $this->makeListing($owner, array_merge([
            'status' => 'active',
            'published_at' => now(),
            'expires_at' => now()->addDays(30),
        ], $overrides));
    }

    public function test_price_range_filter_returns_only_matching_listings(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $this->publishListing($owner, ['price' => 25000, 'slug' => 'cheap-'.uniqid()]);
        $this->publishListing($owner, ['price' => 50000, 'slug' => 'pricey-'.uniqid()]);

        $response = $this->get('/search?min_price=20000&max_price=30000');

        $response->assertOk();
        $response->assertSee('Workflow Test Listing', false);
        $html = $response->getContent();
        // The 50000 listing is outside the range: its card must not appear.
        $this->assertStringNotContainsString('pricey-', $html);
    }

    public function test_category_filter_returns_only_matching_listing_type(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $this->publishListing($owner, ['listing_type' => 'rent', 'slug' => 'rental-'.uniqid()]);
        $this->publishListing($owner, ['listing_type' => 'sale', 'slug' => 'sale-'.uniqid()]);

        $this->get('/search?listing_type=sale')
            ->assertOk()
            ->assertSee('sale-', false);

        $this->get('/search?listing_type=sale')
            ->assertOk()
            ->assertDontSee('rental-', false);
    }

    public function test_location_filter_scopes_results_to_the_area(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $this->publishListing($owner);

        $this->get('/search?area_id='.$this->area->id)
            ->assertOk()
            ->assertSee('Workflow Test Listing', false);

        $this->get('/search?area_id=999999')
            ->assertOk()
            ->assertDontSee('Workflow Test Listing', false);
    }

    public function test_search_results_are_paginated(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        for ($i = 0; $i < 15; $i++) {
            $this->publishListing($owner, ['slug' => 'paged-'.$i.'-'.uniqid()]);
        }

        $response = $this->get('/search');

        $response->assertOk();
        $this->assertSame(15, Listing::published()->count());
        // Default pagination is 12 per page — page 1 must not contain all 15.
        $html = $response->getContent();
        $this->assertLessThan(15, substr_count($html, 'paged-'));
        $this->get('/search?page=2')->assertOk();
    }

    public function test_owner_cannot_edit_another_users_listing(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $intruder = User::factory()->create(['email_verified_at' => now()]);
        $listing = $this->makeListing($owner);

        $this->actingAs($intruder)
            ->get('/dashboard/listings/'.$listing->id.'/edit')
            ->assertForbidden();

        $this->actingAs($intruder)
            ->put('/dashboard/listings/'.$listing->id, ['title' => 'Hijacked'])
            ->assertForbidden();

        $listing->refresh();
        $this->assertSame('Workflow Test Listing', $listing->title);
    }

    public function test_owner_cannot_delete_another_users_listing(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $intruder = User::factory()->create(['email_verified_at' => now()]);
        $listing = $this->makeListing($owner);

        $this->actingAs($intruder)
            ->delete('/dashboard/listings/'.$listing->id)
            ->assertForbidden();

        $this->assertNull($listing->fresh()->deleted_at);
    }

    public function test_insufficient_credits_reject_unlock_without_charging(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $tenant = User::factory()->create(['email_verified_at' => now()]);
        CreditWallet::create(['user_id' => $tenant->id, 'balance' => 2]);

        $listing = $this->publishListing($owner);

        $this->actingAs($tenant)
            ->postJson('/api/listings/'.$listing->id.'/unlock-contact')
            ->assertStatus(402)
            ->assertJsonPath('success', false)
            ->assertJsonPath('credits_needed', app(CreditService::class)->getUnlockCost())
            ->assertJsonPath('credits_available', 2);

        $this->assertEquals(2, CreditWallet::where('user_id', $tenant->id)->value('balance'));
        $this->assertDatabaseMissing('contact_unlocks', ['user_id' => $tenant->id, 'lead_id' => $listing->id]);
    }

    public function test_guest_cannot_access_owner_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/dashboard/listings/create')->assertRedirect('/login');
        $this->post('/api/listings/1/unlock-contact')->assertStatus(401);
    }
}
