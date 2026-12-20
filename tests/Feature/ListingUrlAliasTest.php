<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\ListingUrlAlias;
use App\Models\PropertyType;
use App\Services\ListingService;
use App\Services\ListingUrlGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesListingUrlFixtures;
use Tests\TestCase;

class ListingUrlAliasTest extends TestCase
{
    use CreatesListingUrlFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpListingUrlFixtures();
    }

    public function test_slug_is_generated_automatically_when_creating_a_listing(): void
    {
        $listing = $this->makeUrlListing(['title' => 'Quiet 2 Bedroom Family Home in Badda']);

        $this->assertSame('quiet-2-bedroom-family-home-in-badda', $listing->slug);
    }

    public function test_bengali_slug_is_generated_automatically(): void
    {
        $listing = $this->makeUrlListing(['title' => 'বাড্ডায় ২ বেডরুমের ফ্যামিলি বাসা']);

        $this->assertSame('বাড্ডায়-২-বেডরুমের-ফ্যামিলি-বাসা', $listing->slug);
    }

    public function test_empty_title_uses_id_based_fallback_slug(): void
    {
        $listing = $this->makeUrlListing(['title' => '!!! ???']);

        $this->assertSame('listing-'.$listing->id, $listing->slug);
    }

    public function test_unrelated_save_does_not_regenerate_slug_or_create_alias(): void
    {
        $listing = $this->makeUrlListing(['title' => 'Quiet Family Home']);

        // Title edited directly in DB so the auto slug no longer matches —
        // a manual customisation.
        $listing->updateQuietly(['slug' => 'my-custom-slug']);
        $listing->refresh();

        $listing->update(['price' => 30000]);

        $this->assertSame('my-custom-slug', $listing->fresh()->slug);
        $this->assertDatabaseCount('listing_url_aliases', 0);
    }

    public function test_title_change_regenerates_auto_slug_and_stores_previous_url_as_alias(): void
    {
        $listing = $this->makeUrlListing(['title' => 'Quiet 2 Bedroom Family Home in Badda']);
        $oldUrl = $this->generator()->for($listing);
        $oldPath = $this->generator()->pathFor($listing);

        $listing->update(['title' => 'Spacious 3 Bedroom Family Home in Badda']);

        $this->assertSame('spacious-3-bedroom-family-home-in-badda', $listing->fresh()->slug);

        $alias = ListingUrlAlias::first();
        $this->assertNotNull($alias);
        $this->assertSame($listing->id, $alias->listing_id);
        $this->assertSame($oldPath, $alias->path);

        // The old URL now redirects directly to the new canonical URL.
        $response = $this->get($oldPath);
        $response->assertStatus(301);
        $this->assertSame($this->generator()->for($listing), $response->headers->get('Location'));
        $this->assertNotSame($oldUrl, $this->generator()->for($listing));

        // The new canonical URL renders directly.
        $this->get($this->generator()->pathFor($listing))->assertOk();
    }

    public function test_manual_custom_slug_is_preserved_when_title_changes(): void
    {
        $listing = $this->makeUrlListing(['slug' => 'hand-picked-slug']);

        $listing->update(['title' => 'Completely New Title']);

        $this->assertSame('hand-picked-slug', $listing->fresh()->slug);
        $this->assertDatabaseCount('listing_url_aliases', 0);
    }

    public function test_explicit_slug_update_creates_alias_for_previous_path(): void
    {
        $listing = $this->makeUrlListing(['slug' => 'first-slug']);
        $oldPath = $this->generator()->pathFor($listing);

        $listing->update(['slug' => 'second-slug']);

        $this->assertSame('second-slug', $listing->fresh()->slug);
        $this->assertDatabaseHas('listing_url_aliases', [
            'listing_id' => $listing->id,
            'path' => $oldPath,
        ]);

        $this->get($oldPath)->assertStatus(301)->assertRedirect($this->generator()->for($listing));
    }

    public function test_location_change_stores_previous_url_as_alias(): void
    {
        $listing = $this->makeUrlListing(['slug' => 'quiet-family-home']);
        $oldPath = $this->generator()->pathFor($listing);

        $listing->update([
            'district_id' => $this->urlChattogram->id,
            'division_id' => $this->urlChattogram->division_id,
            'area_id' => $this->urlAgrabad->id,
        ]);

        $alias = ListingUrlAlias::first();
        $this->assertNotNull($alias);
        $this->assertSame($listing->id, $alias->listing_id);
        $this->assertStringContainsString('/chattogram-district/agrabad/', $this->generator()->pathFor($listing));

        $response = $this->get($oldPath);
        $response->assertStatus(301);
        $this->assertSame($this->generator()->for($listing), $response->headers->get('Location'));
    }

    public function test_category_change_stores_previous_url_as_alias(): void
    {
        $type = PropertyType::create([
            'name' => 'Apartment',
            'name_bn' => 'অ্যাপার্টমেন্ট',
            'slug' => 'apartment',
            'icon' => 'apartment',
        ]);

        $listing = $this->makeUrlListing(['slug' => 'quiet-family-home']);
        $oldPath = $this->generator()->pathFor($listing);

        $listing->update(['property_type_id' => $type->id]);

        $this->assertDatabaseHas('listing_url_aliases', [
            'listing_id' => $listing->id,
            'path' => $oldPath,
        ]);
        $this->assertStringContainsString('/apartment/quiet-family-home/', $this->generator()->pathFor($listing));
        $this->get($oldPath)->assertStatus(301)->assertRedirect($this->generator()->for($listing));
    }

    public function test_current_canonical_url_is_never_stored_as_an_alias(): void
    {
        $listing = $this->makeUrlListing(['slug' => 'quiet-family-home']);
        $current = $this->generator()->pathFor($listing);

        // No-op update that touches URL-affecting attributes to the same value.
        $listing->update([
            'title' => $listing->title,
            'slug' => $listing->slug,
        ]);

        $this->assertDatabaseCount('listing_url_aliases', 0);
        $this->assertDatabaseMissing('listing_url_aliases', ['path' => $current]);
    }

    public function test_alias_never_points_to_another_alias_and_redirects_directly(): void
    {
        $listing = $this->makeUrlListing(['title' => 'First Title Of Home']);
        $path1 = $this->generator()->pathFor($listing);

        $listing->update(['title' => 'Second Title Of Home']);
        $path2 = $this->generator()->pathFor($listing);

        $listing->update(['title' => 'Third Title Of Home']);
        $path3 = $this->generator()->pathFor($listing);

        $this->assertNotSame($path1, $path2);
        $this->assertNotSame($path2, $path3);

        // The first historical URL goes straight to the latest canonical URL.
        $this->get($path1)->assertStatus(301)->assertRedirect($this->generator()->for($listing));
        $this->get($path2)->assertStatus(301)->assertRedirect($this->generator()->for($listing));
        $this->get($path3)->assertOk();

        // No alias points to a historical path; all alias paths differ from the canonical.
        foreach (ListingUrlAlias::all() as $alias) {
            $this->assertNotSame($path3, $alias->path);
            $this->assertStringContainsString((string) $listing->id, $this->generator()->for($listing));
        }
    }

    public function test_a_path_is_never_reassigned_to_a_different_listing(): void
    {
        $listing = $this->makeUrlListing(['slug' => 'path-owner']);
        $path = $this->generator()->pathFor($listing);

        $listing->update(['slug' => 'path-owner-renamed']);
        $this->assertDatabaseHas('listing_url_aliases', ['path' => $path, 'listing_id' => $listing->id]);

        $other = $this->makeUrlListing(['slug' => 'other-listing']);

        // Try to claim the same historical path for another listing.
        $claimed = $this->generator()->rememberAlias($other, $path);

        $this->assertNull($claimed);
        $this->assertSame(1, ListingUrlAlias::where('path', $path)->count());
        $this->assertSame($listing->id, ListingUrlAlias::where('path', $path)->value('listing_id'));
    }

    public function test_alias_path_hash_is_sha256_of_normalized_path(): void
    {
        $listing = $this->makeUrlListing(['slug' => 'hash-check']);
        $oldPath = $this->generator()->pathFor($listing);
        $listing->update(['slug' => 'hash-check-2']);

        $alias = ListingUrlAlias::first();

        $this->assertSame(hash('sha256', $oldPath), $alias->path_hash);
        $this->assertSame(64, strlen($alias->path_hash));
    }

    public function test_title_change_on_unpublished_listing_still_updates_slug(): void
    {
        $listing = $this->makeUrlListing(['status' => 'pending', 'title' => 'Pending Family Home']);

        $listing->update(['title' => 'Pending Family Home Updated']);

        $this->assertSame('pending-family-home-updated', $listing->fresh()->slug);
    }

    public function test_listing_observer_backfill_handles_missing_relations_gracefully(): void
    {
        $listing = $this->makeUrlListing(['slug' => 'no-area-listing', 'area_id' => null]);
        $listing->refresh();

        $this->artisan('listings:backfill-url-aliases')->assertSuccessful();
        $this->assertDatabaseCount('listing_url_aliases', 0);
    }

    public function test_title_change_via_listing_service_uses_the_same_strategy(): void
    {
        $listing = $this->makeUrlListing(['title' => 'Service Updated Home']);
        $oldPath = $this->generator()->pathFor($listing);

        $service = app(ListingService::class);
        $service->updateListing($listing, [
            'property_type_id' => $this->urlFamilyType->id,
            'subtype_id' => $this->urlFamilySubtype->id,
            'division_id' => $this->urlDivision->id,
            'district_id' => $this->urlDhaka->id,
            'area_id' => $this->urlBadda->id,
            'title' => 'Service Renamed Home',
            'description' => 'Updated description.',
            'address' => 'Badda, Dhaka',
            'price' => 23000,
            'listing_type' => 'rent',
        ]);

        $listing->refresh();
        $this->assertSame('service-renamed-home', $listing->slug);
        $this->assertDatabaseHas('listing_url_aliases', ['listing_id' => $listing->id, 'path' => $oldPath]);
    }

    protected function generator(): ListingUrlGenerator
    {
        return app(ListingUrlGenerator::class);
    }
}
