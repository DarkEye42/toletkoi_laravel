<?php

namespace Tests\Feature;

use App\Models\ListingUrlAlias;
use App\Services\ListingUrlGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesListingUrlFixtures;
use Tests\TestCase;

class ListingLegacyRedirectTest extends TestCase
{
    use CreatesListingUrlFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpListingUrlFixtures();
    }

    public function test_legacy_url_redirects_permanently_to_canonical_url(): void
    {
        $listing = $this->makeUrlListing(['slug' => 'demo-family-badda-2br']);

        $legacyPath = '/listing/dhaka-district/badda/family/2-bhk-apartment/demo-family-badda-2br';

        $response = $this->get($legacyPath);

        $response->assertStatus(301);
        $this->assertSame($this->generator()->for($listing), $response->headers->get('Location'));
    }

    public function test_backfilled_alias_redirects_permanently(): void
    {
        $listing = $this->makeUrlListing(['slug' => 'demo-family-badda-2br']);

        // Simulate the backfill command.
        $this->artisan('listings:backfill-url-aliases')->assertSuccessful();
        $this->assertDatabaseCount('listing_url_aliases', 1);

        $alias = ListingUrlAlias::first();
        $this->assertSame($listing->id, $alias->listing_id);

        $response = $this->get($alias->path);

        $response->assertStatus(301);
        $this->assertSame($this->generator()->for($listing), $response->headers->get('Location'));
    }

    public function test_backfill_is_idempotent(): void
    {
        $this->makeUrlListing(['slug' => 'demo-family-badda-2br']);

        $this->artisan('listings:backfill-url-aliases')->assertSuccessful();
        $this->artisan('listings:backfill-url-aliases')->assertSuccessful();

        $this->assertDatabaseCount('listing_url_aliases', 1);
    }

    public function test_bengali_legacy_url_with_percent_encoding_resolves(): void
    {
        $listing = $this->makeUrlListing([
            'slug' => 'বাড্ডায়-২-বেডরুম-বাসা',
        ]);

        $legacyPath = '/listing/dhaka-district/badda/family/2-bhk-apartment/বাড্ডায়-২-বেডরুম-বাসা';
        $encoded = implode('/', array_map('rawurlencode', explode('/', $legacyPath)));

        $response = $this->get($encoded);

        $response->assertStatus(301);
        $this->assertSame($this->generator()->for($listing), $response->headers->get('Location'));
    }

    public function test_bengali_legacy_alias_stored_with_encoded_path_still_matches(): void
    {
        $listing = $this->makeUrlListing(['slug' => 'বাড্ডায়-২-বেডরুম-বাসা']);

        $legacyPath = '/listing/dhaka-district/badda/family/2-bhk-apartment/বাড্ডায়-২-বেডরুম-বাসা';
        $encoded = implode('/', array_map('rawurlencode', explode('/', $legacyPath)));

        // Alias stored under the encoded variant.
        ListingUrlAlias::create(array_merge(
            ListingUrlAlias::makePayload($this->generator()->normalizePath($encoded)),
            ['listing_id' => $listing->id]
        ));

        $this->get($encoded)->assertStatus(301)->assertRedirect($this->generator()->for($listing));
        $this->get($legacyPath)->assertStatus(301)->assertRedirect($this->generator()->for($listing));
    }

    public function test_numeric_legacy_slug_is_not_mistaken_for_a_post_id(): void
    {
        // A listing whose old slug happens to be purely numeric, in a district/area
        // where no listing with that primary key exists.
        // Another listing first so the numeric-slug listing has a different ID.
        $this->makeUrlListing(['slug' => 'unrelated-first-listing']);

        $listing = $this->makeUrlListing([
            'slug' => '987654',
            'title' => 'Numeric legacy slug listing',
        ]);

        $this->assertNotSame(987654, $listing->id);

        // New-format interpretation: ID 987654 does not exist → 404.
        $this->get('/listing/dhaka-district/badda/family/some-slug/987654')->assertNotFound();

        // Legacy numeric slug: resolved through the legacy structure → 301.
        $legacyPath = '/listing/dhaka-district/badda/family/2-bhk-apartment/987654';
        $response = $this->get($legacyPath);

        $response->assertStatus(301);
        $this->assertSame($this->generator()->for($listing), $response->headers->get('Location'));
    }

    public function test_numeric_legacy_alias_takes_precedence_over_post_id_lookup(): void
    {
        $listing = $this->makeUrlListing(['slug' => 'demo-family-badda-2br']);

        // A historical URL whose final segment is numeric but whose alias maps
        // to a different listing than the ID that number would select.
        $other = $this->makeUrlListing(['slug' => 'other-listing']);
        $legacyNumericPath = '/listing/dhaka-district/badda/family/2-bhk-apartment/888888';

        ListingUrlAlias::create(array_merge(
            ListingUrlAlias::makePayload($legacyNumericPath),
            ['listing_id' => $other->id]
        ));

        $response = $this->get($legacyNumericPath);

        $response->assertStatus(301);
        $this->assertSame($this->generator()->for($other), $response->headers->get('Location'));
    }

    public function test_ambiguous_legacy_url_returns_404_and_is_not_stored(): void
    {
        $first = $this->makeUrlListing(['slug' => 'shared-old-slug']);
        $second = $this->makeUrlListing(['slug' => 'shared-old-slug']);

        // No alias, two listings match the legacy structure → refuse to guess.
        $this->get('/listing/dhaka-district/badda/family/2-bhk-apartment/shared-old-slug')->assertNotFound();

        $this->artisan('listings:backfill-url-aliases')->assertSuccessful();
        $this->assertDatabaseCount('listing_url_aliases', 0);

        // An exact stored alias resolves unambiguously.
        ListingUrlAlias::create(array_merge(
            ListingUrlAlias::makePayload('/listing/dhaka-district/badda/family/2-bhk-apartment/shared-old-slug'),
            ['listing_id' => $second->id]
        ));

        $this->get('/listing/dhaka-district/badda/family/2-bhk-apartment/shared-old-slug')
            ->assertStatus(301)
            ->assertRedirect($this->generator()->for($second));
    }

    public function test_legacy_url_for_unpublished_listing_returns_404(): void
    {
        $listing = $this->makeUrlListing([
            'slug' => 'pending-legacy',
            'status' => 'pending',
        ]);

        $legacyPath = '/listing/dhaka-district/badda/family/2-bhk-apartment/pending-legacy';

        ListingUrlAlias::create(array_merge(
            ListingUrlAlias::makePayload($legacyPath),
            ['listing_id' => $listing->id]
        ));

        $this->get($legacyPath)->assertNotFound();
    }

    public function test_alias_pointing_to_missing_listing_returns_404(): void
    {
        $listing = $this->makeUrlListing(['slug' => 'gone-listing']);
        $legacyPath = '/listing/dhaka-district/badda/family/2-bhk-apartment/gone-listing';

        ListingUrlAlias::create(array_merge(
            ListingUrlAlias::makePayload($legacyPath),
            ['listing_id' => $listing->id]
        ));

        $listing->forceDelete();

        $this->get($legacyPath)->assertNotFound();
    }

    public function test_unknown_legacy_url_returns_404(): void
    {
        $this->get('/listing/dhaka-district/badda/family/2-bhk-apartment/does-not-exist')->assertNotFound();
    }

    protected function generator(): ListingUrlGenerator
    {
        return app(ListingUrlGenerator::class);
    }
}
