<?php

namespace Tests\Feature;

use App\Services\ListingUrlGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesListingUrlFixtures;
use Tests\TestCase;

class ListingDuplicateSlugTest extends TestCase
{
    use CreatesListingUrlFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpListingUrlFixtures();
    }

    public function test_two_listings_with_the_same_title_and_slug_can_be_created(): void
    {
        $first = $this->makeUrlListing(['title' => '2 Bedroom Family Home in Badda']);
        $second = $this->makeUrlListing(['title' => '2 Bedroom Family Home in Badda']);

        $this->assertSame('2-bedroom-family-home-in-badda', $first->slug);
        $this->assertSame('2-bedroom-family-home-in-badda', $second->slug);
        $this->assertNotSame($first->id, $second->id);
        $this->assertDatabaseCount('listings', 2);
    }

    public function test_auto_generated_slug_is_not_suffixed_for_duplicates(): void
    {
        $first = $this->makeUrlListing(['title' => '2 Bedroom Family Home in Badda']);
        $second = $this->makeUrlListing(['title' => '2 Bedroom Family Home in Badda']);
        $third = $this->makeUrlListing(['title' => '2 Bedroom Family Home in Badda']);

        foreach ([$first, $second, $third] as $listing) {
            $this->assertSame('2-bedroom-family-home-in-badda', $listing->slug);
            $this->assertDoesNotMatchRegularExpression('/-\d+$/', $listing->slug);
        }
    }

    public function test_duplicate_slugs_with_same_district_resolve_to_their_own_records(): void
    {
        $first = $this->makeUrlListing(['title' => '2 Bedroom Family Home in Badda']);
        $second = $this->makeUrlListing(['title' => '2 Bedroom Family Home in Badda']);

        $firstUrl = $this->generator()->pathFor($first);
        $secondUrl = $this->generator()->pathFor($second);

        $this->assertStringEndsWith('/'.$first->id, $firstUrl);
        $this->assertStringEndsWith('/'.$second->id, $secondUrl);
        $this->assertNotSame($firstUrl, $secondUrl);

        $firstResponse = $this->get($firstUrl);
        $firstResponse->assertOk();
        $firstResponse->assertSee('data-listing-id="'.$first->id.'"', false);

        $secondResponse = $this->get($secondUrl);
        $secondResponse->assertOk();
        $secondResponse->assertSee('data-listing-id="'.$second->id.'"', false);
    }

    public function test_duplicate_slugs_in_different_districts_resolve_to_their_own_records(): void
    {
        $dhaka = $this->makeUrlListing(['title' => '2 Bedroom Family Home in Badda']);
        $chattogram = $this->makeUrlListing([
            'title' => '2 Bedroom Family Home in Badda',
            'district_id' => $this->urlChattogram->id,
            'division_id' => $this->urlChattogram->division_id,
            'area_id' => $this->urlAgrabad->id,
        ]);

        $this->assertSame('2-bedroom-family-home-in-badda', $dhaka->slug);
        $this->assertSame('2-bedroom-family-home-in-badda', $chattogram->slug);

        $this->get($this->generator()->pathFor($dhaka))->assertOk()->assertSee('data-listing-id="'.$dhaka->id.'"', false);
        $this->get($this->generator()->pathFor($chattogram))->assertOk()->assertSee('data-listing-id="'.$chattogram->id.'"', false);
    }

    public function test_duplicate_bengali_slugs_are_supported(): void
    {
        $title = 'বাড্ডায় ২ বেডরুমের ফ্যামিলি বাসা';
        $first = $this->makeUrlListing(['title' => $title]);
        $second = $this->makeUrlListing(['title' => $title]);

        $expected = 'বাড্ডায়-২-বেডরুমের-ফ্যামিলি-বাসা';
        $this->assertSame($expected, $first->slug);
        $this->assertSame($expected, $second->slug);

        $this->get($this->generator()->pathFor($first))->assertOk();
        $this->get($this->generator()->pathFor($second))->assertOk();
    }

    public function test_explicit_duplicate_slug_can_be_created_directly(): void
    {
        $first = $this->makeUrlListing(['slug' => 'shared-slug']);
        $second = $this->makeUrlListing(['slug' => 'shared-slug']);

        $this->assertSame($first->slug, $second->slug);
        $this->assertDatabaseCount('listings', 2);
    }

    public function test_updating_one_listing_with_a_shared_slug_does_not_modify_the_other(): void
    {
        $first = $this->makeUrlListing(['title' => 'Shared Family Home']);
        $second = $this->makeUrlListing(['title' => 'Shared Family Home']);

        $first->update(['title' => 'Renamed Family Home']);

        $second->refresh();
        $this->assertSame('Shared Family Home', $second->title);
        $this->assertSame('shared-family-home', $second->slug);
        $this->assertSame('renamed-family-home', $first->fresh()->slug);
    }

    protected function generator(): ListingUrlGenerator
    {
        return app(ListingUrlGenerator::class);
    }
}
