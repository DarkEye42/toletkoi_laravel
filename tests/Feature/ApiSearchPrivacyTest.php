<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\District;
use App\Models\Division;
use App\Models\Listing;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiSearchPrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_search_api_does_not_expose_contact_details(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);

        $type = PropertyType::create(['name' => 'Apartment', 'name_bn' => 'অ্যাপার্টমেন্ট', 'slug' => 'apartment', 'icon' => 'apartment']);
        $division = Division::create(['name' => 'Dhaka', 'name_bn' => 'ঢাকা', 'slug' => 'dhaka']);
        $district = District::create(['name' => 'Gulshan', 'name_bn' => 'গুলশান', 'slug' => 'gulshan', 'division_id' => $division->id]);
        $area = Area::create(['name' => 'Gulshan 1', 'name_bn' => 'গুলশান ১', 'slug' => 'gulshan-1', 'district_id' => $district->id]);

        Listing::create([
            'user_id' => $owner->id,
            'property_type_id' => $type->id,
            'division_id' => $division->id,
            'district_id' => $district->id,
            'area_id' => $area->id,
            'title' => 'Privacy Check Listing',
            'slug' => 'privacy-check-listing',
            'description' => 'Listing used to verify the public search API payload.',
            'listing_type' => 'rent',
            'price' => 20000,
            'address' => 'House 1, Road 2',
            'contact_name' => 'Secret Owner',
            'contact_phone' => '01711111111',
            'contact_email' => 'secret-owner@example.test',
            'status' => 'active',
            'expires_at' => null,
        ]);

        $response = $this->getJson('/api/search');

        $response->assertOk();
        $data = $response->json('data');
        $this->assertNotEmpty($data);

        $item = $data[0];
        $this->assertArrayNotHasKey('contact_name', $item);
        $this->assertArrayNotHasKey('contact_phone', $item);
        $this->assertArrayNotHasKey('contact_email', $item);

        $response->assertDontSee('01711111111');
        $response->assertDontSee('secret-owner@example.test');
        $response->assertDontSee('Secret Owner');

        $this->assertArrayHasKey('id', $item);
        $this->assertArrayHasKey('title', $item);
        $this->assertArrayHasKey('url', $item);
    }
}
