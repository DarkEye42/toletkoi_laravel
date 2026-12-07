<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\District;
use App\Models\Division;
use App\Models\Listing;
use App\Models\PropertySubtype;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListingAddressTest extends TestCase
{
    use RefreshDatabase;

    public function test_edit_form_shows_the_stored_address_without_location_suffixes(): void
    {
        $propertyType = PropertyType::create([
            'name' => 'Apartment', 'name_bn' => 'অ্যাপার্টমেন্ট', 'slug' => 'apartment-'.uniqid(), 'icon' => 'apartment',
        ]);
        $subtype = PropertySubtype::create([
            'property_type_id' => $propertyType->id,
            'name' => 'Family flat', 'name_bn' => 'ফ্যামিলি ফ্ল্যাট', 'slug' => 'family-flat-'.uniqid(),
        ]);
        $division = Division::create(['name' => 'Dhaka', 'name_bn' => 'ঢাকা', 'slug' => 'dhaka-'.uniqid()]);
        $district = District::create([
            'name' => 'Gulshan', 'name_bn' => 'গুলশান', 'slug' => 'gulshan-'.uniqid(), 'division_id' => $division->id,
        ]);
        $area = Area::create([
            'name' => 'Gulshan 1', 'name_bn' => 'গুলশান ১', 'slug' => 'gulshan-1-'.uniqid(), 'district_id' => $district->id,
        ]);

        $owner = User::factory()->create(['email_verified_at' => now()]);

        $listing = Listing::create([
            'user_id' => $owner->id,
            'property_type_id' => $propertyType->id,
            'property_subtype_id' => $subtype->id,
            'division_id' => $division->id,
            'district_id' => $district->id,
            'area_id' => $area->id,
            'title' => 'Address Form Flat',
            'slug' => 'address-form-'.uniqid(),
            'description' => 'A listing used to verify the address form binding.',
            'listing_type' => 'rent',
            'price' => 20000,
            'address' => 'House 1, Road 2',
            'status' => 'active',
            'published_at' => now(),
            'expires_at' => now()->addDays(30),
        ]);

        $response = $this->actingAs($owner)->get('/dashboard/listings/'.$listing->id.'/edit');

        $response->assertOk();
        $response->assertSee('value="House 1, Road 2"', false);
        $response->assertDontSee('House 1, Road 2, Gulshan 1, Gulshan, Dhaka', false);
    }
}
