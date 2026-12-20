<?php

namespace Tests\Concerns;

use App\Models\Area;
use App\Models\District;
use App\Models\Division;
use App\Models\Listing;
use App\Models\PropertySubtype;
use App\Models\PropertyType;
use App\Models\User;
use App\Services\ListingUrlGenerator;

/**
 * Deterministic geography/category fixtures for listing URL tests.
 *
 * Slugs are fixed (dhaka-district / badda / family-type slug "family") so the
 * expected URLs match the URL architecture examples verbatim.
 */
trait CreatesListingUrlFixtures
{
    protected User $urlOwner;

    protected Division $urlDivision;

    protected District $urlDhaka;

    protected District $urlChattogram;

    protected Area $urlBadda;

    protected Area $urlAgrabad;

    protected PropertyType $urlFamilyType;

    protected PropertySubtype $urlFamilySubtype;

    protected function setUpListingUrlFixtures(): void
    {
        $this->urlOwner = User::factory()->create();

        $this->urlDivision = Division::create([
            'name' => 'Dhaka',
            'name_bn' => 'ঢাকা',
            'slug' => 'dhaka-division',
        ]);

        $chattogramDivision = Division::create([
            'name' => 'Chattogram',
            'name_bn' => 'চট্টগ্রাম',
            'slug' => 'chattogram-division',
        ]);

        $this->urlDhaka = District::create([
            'name' => 'Dhaka District',
            'name_bn' => 'ঢাকা জেলা',
            'slug' => 'dhaka-district',
            'division_id' => $this->urlDivision->id,
        ]);

        $this->urlChattogram = District::create([
            'name' => 'Chattogram District',
            'name_bn' => 'চট্টগ্রাম জেলা',
            'slug' => 'chattogram-district',
            'division_id' => $chattogramDivision->id,
        ]);

        $this->urlBadda = Area::create([
            'name' => 'Badda',
            'name_bn' => 'বাড্ডা',
            'slug' => 'badda',
            'district_id' => $this->urlDhaka->id,
        ]);

        $this->urlAgrabad = Area::create([
            'name' => 'Agrabad',
            'name_bn' => 'আগ্রাবাদ',
            'slug' => 'agrabad',
            'district_id' => $this->urlChattogram->id,
        ]);

        $this->urlFamilyType = PropertyType::create([
            'name' => 'Family',
            'name_bn' => 'ফ্যামিলি',
            'slug' => 'family',
            'icon' => 'family',
        ]);

        $this->urlFamilySubtype = PropertySubtype::create([
            'property_type_id' => $this->urlFamilyType->id,
            'name' => '2 BHK Apartment',
            'name_bn' => '২ বিহেকে অ্যাপার্টমেন্ট',
            'slug' => '2-bhk-apartment',
        ]);
    }

    /**
     * Create a listing in the Dhaka/Badda/family fixture.
     *
     * Pass `slug` => null to let the observer auto-generate the slug from the
     * title (the normal path). Omit `slug` entirely to get an auto slug too.
     */
    protected function makeUrlListing(array $overrides = []): Listing
    {
        $attributes = array_merge([
            'user_id' => $this->urlOwner->id,
            'property_type_id' => $this->urlFamilyType->id,
            'property_subtype_id' => $this->urlFamilySubtype->id,
            'division_id' => $this->urlDivision->id,
            'district_id' => $this->urlDhaka->id,
            'area_id' => $this->urlBadda->id,
            'title' => 'Quiet 2 Bedroom Family Home in Badda',
            'description' => 'A quiet family home in Badda.',
            'listing_type' => 'rent',
            'price' => 22000,
            'price_type' => 'monthly',
            'bedrooms' => 2,
            'bathrooms' => 2,
            'address' => 'Badda, Dhaka',
            'status' => 'active',
            'published_at' => now(),
            'expires_at' => now()->addDays(30),
        ], $overrides);

        if (array_key_exists('slug', $attributes) && $attributes['slug'] === null) {
            unset($attributes['slug']);
        }

        return Listing::create($attributes);
    }

    /**
     * Canonical path expected for a listing built from the fixtures.
     */
    protected function canonicalPath(Listing $listing): string
    {
        return app(ListingUrlGenerator::class)->pathFor($listing);
    }
}
