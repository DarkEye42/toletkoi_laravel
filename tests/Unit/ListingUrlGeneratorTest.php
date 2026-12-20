<?php

namespace Tests\Unit;

use App\Services\ListingUrlGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesListingUrlFixtures;
use Tests\TestCase;

class ListingUrlGeneratorTest extends TestCase
{
    use CreatesListingUrlFixtures, RefreshDatabase;

    protected ListingUrlGenerator $generator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpListingUrlFixtures();
        $this->generator = app(ListingUrlGenerator::class);
    }

    public function test_canonical_path_follows_the_new_structure(): void
    {
        $listing = $this->makeUrlListing(['slug' => 'quiet-2-bedroom-family-home-in-badda']);

        $this->assertSame(
            "/listing/dhaka-district/badda/family/quiet-2-bedroom-family-home-in-badda/{$listing->id}",
            $this->generator->pathFor($listing)
        );
    }

    public function test_canonical_url_is_absolute(): void
    {
        $listing = $this->makeUrlListing(['slug' => 'quiet-2-bedroom-family-home-in-badda']);

        $url = $this->generator->for($listing);

        $this->assertStringStartsWith('http', $url);
        $this->assertSame($this->generator->pathFor($listing), parse_url($url, PHP_URL_PATH));
        $this->assertSame(route('listing.resolve', $this->generator->paramsFor($listing)), $url);
    }

    public function test_get_url_delegates_to_the_central_generator(): void
    {
        $listing = $this->makeUrlListing(['slug' => 'quiet-2-bedroom-family-home-in-badda']);

        $this->assertSame($this->generator->for($listing), $listing->getUrl());
        $this->assertSame($this->generator->paramsFor($listing), $listing->getUrlParams());
    }

    public function test_params_use_primary_key_as_post_id(): void
    {
        $listing = $this->makeUrlListing(['slug' => 'some-slug']);

        $params = $this->generator->paramsFor($listing);

        $this->assertSame('dhaka-district', $params['district']);
        $this->assertSame('badda', $params['area']);
        $this->assertSame('family', $params['category']);
        $this->assertSame('some-slug', $params['slug']);
        $this->assertSame($listing->id, $params['post_id']);
    }

    public function test_is_canonical_accepts_encoded_and_unencoded_bengali_paths(): void
    {
        $listing = $this->makeUrlListing([
            'title' => 'বাড্ডায় ২ বেডরুমের ফ্যামিলি বাসা',
        ]);

        $path = $this->generator->pathFor($listing);
        $encoded = implode('/', array_map('rawurlencode', explode('/', $path)));

        $this->assertTrue($this->generator->isCanonical($listing, $path));
        $this->assertTrue($this->generator->isCanonical($listing, $encoded));
        $this->assertTrue($this->generator->isCanonical($listing, $path.'/'));
        $this->assertTrue($this->generator->isCanonical($listing, $path.'?utm_source=x'));
        $this->assertFalse($this->generator->isCanonical($listing, '/listing/dhaka-district/badda/family/wrong/'.$listing->id));
    }

    public function test_slug_for_falls_back_to_listing_id_when_slug_is_missing(): void
    {
        $listing = $this->makeUrlListing(['slug' => 'temporary']);
        $listing->slug = '';
        $listing->title = '';

        $this->assertSame('listing-'.$listing->id, $this->generator->slugFor($listing));
    }

    public function test_missing_relationship_does_not_throw_and_falls_back_to_id_path(): void
    {
        $listing = $this->makeUrlListing(['slug' => 'orphan-listing', 'area_id' => null]);
        $listing->refresh();

        $this->assertNull($this->generator->paramsFor($listing));
        $this->assertSame('/listing/'.$listing->id, $this->generator->pathFor($listing));
        $this->assertStringEndsWith('/listing/'.$listing->id, $this->generator->for($listing));
    }

    public function test_normalize_path_handles_full_urls_queries_and_slashes(): void
    {
        $this->assertSame('/listing/a/b/c', $this->generator->normalizePath('https://toletkoi.com/listing/a/b/c?x=1#top'));
        $this->assertSame('/listing/a/b/c', $this->generator->normalizePath('//listing//a/b/c/'));
        $this->assertSame('/listing/বাড্ডা', $this->generator->normalizePath('/listing/%E0%A6%AC%E0%A6%BE%E0%A6%A1%E0%A7%8D%E0%A6%A1%E0%A6%BE'));
        $this->assertSame('/', $this->generator->normalizePath(''));
    }

    public function test_extract_post_id_only_returns_positive_numeric_last_segment(): void
    {
        $this->assertSame(20, $this->generator->extractPostId('/listing/a/b/c/slug/20'));
        $this->assertSame(35, $this->generator->extractPostId('/listing/a/b/c/slug/35/'));
        $this->assertNull($this->generator->extractPostId('/listing/a/b/c/slug/demo-slug'));
        $this->assertNull($this->generator->extractPostId('/listing/a/b/c/123/demo-slug'));
        $this->assertNull($this->generator->extractPostId('/listing/a/b/c/slug/0'));
    }

    public function test_segments_are_decoded(): void
    {
        $this->assertSame(
            ['listing', 'dhaka-district', 'badda', 'family', 'বাসা', '20'],
            $this->generator->segments('/listing/dhaka-district/badda/family/%E0%A6%AC%E0%A6%BE%E0%A6%B8%E0%A6%BE/20')
        );
    }
}
