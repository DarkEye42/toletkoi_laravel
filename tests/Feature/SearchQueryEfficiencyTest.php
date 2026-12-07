<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\District;
use App\Models\Division;
use App\Models\Listing;
use App\Models\PropertyImage;
use App\Models\PropertyType;
use App\Models\User;
use App\Services\SearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SearchQueryEfficiencyTest extends TestCase
{
    use RefreshDatabase;

    protected PropertyType $propertyType;

    protected Division $division;

    protected District $district;

    protected Area $area;

    protected function setUp(): void
    {
        parent::setUp();

        $this->propertyType = PropertyType::create([
            'name' => 'Apartment', 'name_bn' => 'অ্যাপার্টমেন্ট', 'slug' => 'apartment-'.uniqid(), 'icon' => 'apartment',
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
            'division_id' => $this->division->id,
            'district_id' => $this->district->id,
            'area_id' => $this->area->id,
            'title' => 'Efficiency Test Listing',
            'slug' => 'efficiency-'.uniqid(),
            'description' => 'A listing used by the query efficiency suite.',
            'listing_type' => 'rent',
            'price' => 15000,
            'address' => 'House 9, Road 10',
            'status' => 'active',
            'published_at' => now(),
            'expires_at' => now()->addDays(30),
        ], $overrides));
    }

    public function test_search_results_eager_load_primary_images(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);

        foreach (range(1, 3) as $i) {
            $listing = $this->makeListing($owner, ['slug' => 'eager-'.$i.'-'.uniqid()]);
            PropertyImage::create([
                'listing_id' => $listing->id,
                'path' => 'listings/'.$listing->id.'/photo.webp',
                'sort_order' => 0,
                'is_primary' => true,
            ]);
        }

        $results = app(SearchService::class)
            ->search(Request::create('/search', 'GET'))
            ->limit(10)
            ->get();

        $this->assertCount(3, $results);
        $this->assertTrue($results->every(fn (Listing $listing) => $listing->relationLoaded('primaryImage')));
    }

    public function test_api_search_does_not_lazy_load_images_per_listing(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);

        foreach (range(1, 3) as $i) {
            $listing = $this->makeListing($owner, ['slug' => 'api-'.$i.'-'.uniqid()]);
            PropertyImage::create([
                'listing_id' => $listing->id,
                'path' => 'listings/'.$listing->id.'/photo.webp',
                'sort_order' => 0,
                'is_primary' => true,
            ]);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->getJson('/api/search')->assertOk()->assertJsonCount(3, 'data');

        $imageQueries = collect(DB::getQueryLog())
            ->filter(fn (array $query) => str_contains($query['query'], 'property_images'))
            ->count();

        DB::disableQueryLog();

        // One query for the images relation, one for the primaryImage relation.
        $this->assertLessThanOrEqual(2, $imageQueries);
    }

    public function test_map_page_caps_the_number_of_listings(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $now = now();

        $rows = [];
        for ($i = 0; $i < 505; $i++) {
            $rows[] = [
                'user_id' => $owner->id,
                'title' => 'Map listing '.$i,
                'slug' => 'map-listing-'.$i,
                'description' => 'Map listing description',
                'listing_type' => 'rent',
                'price' => 10000,
                'address' => 'Map address '.$i,
                'status' => 'active',
                'lat' => 23.8103,
                'lng' => 90.4125,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('listings')->insert($rows);

        $response = $this->get('/search/map');

        $response->assertOk();
        $this->assertLessThanOrEqual(500, $response->viewData('listings')->count());
    }
}
