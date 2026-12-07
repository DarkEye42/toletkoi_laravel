<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\District;
use App\Models\Division;
use App\Models\Listing;
use App\Models\PropertySubtype;
use App\Models\PropertyType;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\ImageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageLimitsTest extends TestCase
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

    protected function listingPayload(int $imageCount): array
    {
        return [
            'title' => 'Image Limit Flat',
            'property_type_id' => $this->propertyType->id,
            'subtype_id' => $this->subtype->id,
            'listing_type' => 'rent',
            'price' => 18000,
            'description' => 'A listing used to verify image upload limits.',
            'address' => 'House 5, Road 6',
            'division_id' => $this->division->id,
            'district_id' => $this->district->id,
            'area_id' => $this->area->id,
            'images' => collect(range(1, $imageCount))
                ->map(fn (int $i) => UploadedFile::fake()->image("photo{$i}.jpg", 300, 300))
                ->all(),
        ];
    }

    public function test_upload_validation_allows_more_images_when_setting_is_increased(): void
    {
        Storage::fake('public');
        SiteSetting::set('max_images_per_listing', '9', 'number');
        SiteSetting::set('listing_approval_required', 'true', 'boolean');

        $owner = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($owner)
            ->post('/dashboard/listings', $this->listingPayload(8))
            ->assertSessionHasNoErrors();

        $listing = Listing::where('user_id', $owner->id)->firstOrFail();
        $this->assertSame(8, $listing->images()->count());
    }

    public function test_upload_validation_rejects_more_images_than_setting(): void
    {
        Storage::fake('public');
        SiteSetting::set('max_images_per_listing', '6', 'number');

        $owner = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($owner)
            ->post('/dashboard/listings', $this->listingPayload(7))
            ->assertSessionHasErrors('images');

        $this->assertSame(0, Listing::where('user_id', $owner->id)->count());
    }

    public function test_image_service_rejects_files_over_the_configured_size(): void
    {
        Storage::fake('public');
        SiteSetting::set('max_image_size_kb', '256', 'number');

        $file = UploadedFile::fake()->image('photo.jpg', 300, 300)->size(300);

        $this->expectException(\RuntimeException::class);

        app(ImageService::class)->processListingImage($file, 'listings/1');
    }

    public function test_image_service_accepts_files_within_the_configured_size(): void
    {
        Storage::fake('public');
        SiteSetting::set('max_image_size_kb', '5120', 'number');

        $file = UploadedFile::fake()->image('photo.jpg', 300, 300)->size(300);

        $processed = app(ImageService::class)->processListingImage($file, 'listings/1');

        Storage::disk('public')->assertExists($processed['path']);
        Storage::disk('public')->assertExists($processed['thumbnail_path']);
    }
}
