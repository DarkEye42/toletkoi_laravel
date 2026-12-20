<?php

namespace Tests\Feature;

use App\Models\ListingUrlAlias;
use App\Services\ListingUrlGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesListingUrlFixtures;
use Tests\TestCase;

class ListingCanonicalUrlTest extends TestCase
{
    use CreatesListingUrlFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpListingUrlFixtures();
    }

    public function test_canonical_url_renders_the_listing(): void
    {
        $listing = $this->makeUrlListing(['slug' => 'quiet-2-bedroom-family-home-in-badda']);

        $response = $this->get($this->canonicalPath($listing));

        $response->assertOk();
        $response->assertSee($listing->title);
    }

    public function test_canonical_url_lookup_uses_primary_key_not_slug(): void
    {
        $listing = $this->makeUrlListing(['slug' => 'quiet-2-bedroom-family-home-in-badda']);

        // Correct ID with an unrelated slug still resolves the record (301 to canonical).
        $response = $this->get('/listing/dhaka-district/badda/family/wrong-title/'.$listing->id);

        $response->assertStatus(301);
        $response->assertRedirect($this->generator()->for($listing));
    }

    public function test_incorrect_slug_returns_permanent_redirect_to_canonical(): void
    {
        $listing = $this->makeUrlListing(['slug' => 'quiet-2-bedroom-family-home-in-badda']);

        $response = $this->get('/listing/dhaka-district/badda/family/wrong-title/'.$listing->id);

        $response->assertStatus(301);
        $this->assertSame($this->generator()->for($listing), $response->headers->get('Location'));
    }

    public function test_incorrect_location_redirects_directly_to_canonical(): void
    {
        $listing = $this->makeUrlListing(['slug' => 'quiet-2-bedroom-family-home-in-badda']);

        $response = $this->get('/listing/chattogram-district/agrabad/family/wrong-title/'.$listing->id);

        $response->assertStatus(301);
        $this->assertSame($this->generator()->for($listing), $response->headers->get('Location'));
        // Redirect goes directly to the listing's real canonical URL, never to another historical path.
        $this->assertSame(1, substr_count($response->headers->get('Location'), '/listing/'));
    }

    public function test_incorrect_category_redirects_to_canonical(): void
    {
        $listing = $this->makeUrlListing(['slug' => 'quiet-2-bedroom-family-home-in-badda']);

        $response = $this->get('/listing/dhaka-district/badda/apartment/quiet-2-bedroom-family-home-in-badda/'.$listing->id);

        $response->assertStatus(301);
        $this->assertSame($this->generator()->for($listing), $response->headers->get('Location'));
    }

    public function test_canonical_url_never_redirects_to_itself(): void
    {
        $listing = $this->makeUrlListing(['slug' => 'quiet-2-bedroom-family-home-in-badda']);

        $response = $this->get($this->generator()->pathFor($listing));

        $response->assertOk();
        $this->assertNull($response->headers->get('Location'));
    }

    public function test_bengali_canonical_url_renders(): void
    {
        $listing = $this->makeUrlListing([
            'slug' => 'বাড্ডায়-২-বেডরুমের-ফ্যামিলি-বাসা',
        ]);

        $path = $this->generator()->pathFor($listing);
        $encoded = implode('/', array_map('rawurlencode', explode('/', $path)));

        $this->get($encoded)->assertOk();
        $this->get($path)->assertOk();
    }

    public function test_canonical_tag_and_og_url_are_rendered_once(): void
    {
        $listing = $this->makeUrlListing(['slug' => 'quiet-2-bedroom-family-home-in-badda']);

        $response = $this->get($this->canonicalPath($listing));
        $html = $response->getContent();

        $this->assertSame(1, substr_count($html, 'rel="canonical"'));
        $this->assertStringContainsString(
            '<link rel="canonical" href="'.$this->generator()->for($listing).'">',
            $html
        );
        $this->assertStringContainsString(
            '<meta property="og:url" content="'.$this->generator()->for($listing).'">',
            $html
        );
    }

    public function test_canonical_is_unaffected_by_query_parameters(): void
    {
        $listing = $this->makeUrlListing(['slug' => 'quiet-2-bedroom-family-home-in-badda']);

        $response = $this->get($this->canonicalPath($listing).'?utm_source=facebook&ref=abc');

        $response->assertOk();
        $response->assertSee('<link rel="canonical" href="'.$this->generator()->for($listing).'">', false);
    }

    public function test_breadcrumb_uses_district_area_category_links(): void
    {
        $listing = $this->makeUrlListing(['slug' => 'quiet-2-bedroom-family-home-in-badda']);

        $response = $this->get($this->canonicalPath($listing));

        $response->assertSee('BreadcrumbList', false);
        $response->assertSee(route('district.show', [$this->urlDivision->slug, $this->urlDhaka->slug]), false);
        $response->assertSee(route('area.show', [$this->urlDivision->slug, $this->urlDhaka->slug, $this->urlBadda->slug]), false);
        $response->assertSee(route('property-type.show', $this->urlFamilyType->slug), false);
    }

    public function test_invalid_listing_id_returns_404(): void
    {
        $response = $this->get('/listing/dhaka-district/badda/family/quiet-2-bedroom-family-home-in-badda/999999');

        $response->assertNotFound();
    }

    public function test_unpublished_listing_returns_404(): void
    {
        $listing = $this->makeUrlListing(['status' => 'pending', 'slug' => 'pending-listing']);

        $this->get('/listing/dhaka-district/badda/family/pending-listing/'.$listing->id)->assertNotFound();
        $this->get('/listing/dhaka-district/badda/family/anything/'.$listing->id)->assertNotFound();
    }

    public function test_expired_listing_returns_404(): void
    {
        $listing = $this->makeUrlListing([
            'slug' => 'expired-listing',
            'expires_at' => now()->subDay(),
        ]);

        $this->get($this->generator()->pathFor($listing))->assertNotFound();
    }

    public function test_deleted_listing_returns_404(): void
    {
        $listing = $this->makeUrlListing(['slug' => 'deleted-listing']);
        $path = $this->generator()->pathFor($listing);
        $listing->delete();

        $this->get($path)->assertNotFound();
    }

    public function test_sitemap_lists_canonical_urls_and_not_aliases(): void
    {
        $listing = $this->makeUrlListing(['slug' => 'quiet-2-bedroom-family-home-in-badda']);

        // Create an alias through a title change.
        $listing->update(['title' => 'Renamed Family Home in Badda']);
        $this->assertDatabaseCount('listing_url_aliases', 1);
        $oldPath = ListingUrlAlias::first()->path;

        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $body = $response->getContent();
        $this->assertStringContainsString(e($this->generator()->for($listing)), $body);
        $this->assertStringNotContainsString($oldPath, $body);
    }

    public function test_sitemap_excludes_unpublished_listings(): void
    {
        $published = $this->makeUrlListing(['slug' => 'published-listing']);
        $pending = $this->makeUrlListing(['slug' => 'pending-listing', 'status' => 'pending']);

        $response = $this->get('/sitemap.xml');
        $body = $response->getContent();

        $this->assertStringContainsString(e($this->generator()->for($published)), $body);
        $this->assertStringNotContainsString($this->generator()->pathFor($pending), $body);
    }

    public function test_listing_cards_link_to_canonical_urls(): void
    {
        $listing = $this->makeUrlListing(['slug' => 'quiet-2-bedroom-family-home-in-badda']);

        $response = $this->get('/listings');

        $response->assertOk();
        $response->assertSee(e($this->generator()->for($listing)), false);
    }

    protected function generator(): ListingUrlGenerator
    {
        return app(ListingUrlGenerator::class);
    }
}
