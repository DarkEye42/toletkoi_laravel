<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\District;
use App\Models\Division;
use App\Models\Listing;
use App\Models\PropertyImage;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminMediaLibraryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    protected function makeAdmin(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $role = Role::where('name', 'Admin')->first()
            ?? Role::create(['name' => 'Admin', 'slug' => 'admin', 'guard_name' => 'web']);
        $user->assignRole($role);

        return $user;
    }

    protected function makeOwner(): User
    {
        return User::factory()->create(['email_verified_at' => now()]);
    }

    protected function makeListing(User $owner, array $overrides = []): Listing
    {
        $type = PropertyType::create(['name' => 'Apartment', 'name_bn' => 'অ্যাপার্টমেন্ট', 'slug' => 'apartment-'.uniqid(), 'icon' => 'apartment']);
        $division = Division::create(['name' => 'Dhaka', 'name_bn' => 'ঢাকা', 'slug' => 'dhaka-'.uniqid()]);
        $district = District::create(['name' => 'Gulshan', 'name_bn' => 'গুলশান', 'slug' => 'gulshan-'.uniqid(), 'division_id' => $division->id]);
        $area = Area::create(['name' => 'Gulshan 1', 'name_bn' => 'গুলশান ১', 'slug' => 'gulshan-1-'.uniqid(), 'district_id' => $district->id]);

        return Listing::create(array_merge([
            'user_id' => $owner->id,
            'property_type_id' => $type->id,
            'division_id' => $division->id,
            'district_id' => $district->id,
            'area_id' => $area->id,
            'title' => 'Media Library Listing',
            'slug' => 'media-library-'.uniqid(),
            'description' => 'A listing used by media library tests.',
            'listing_type' => 'rent',
            'price' => 25000,
            'bedrooms' => 2,
            'bathrooms' => 1,
            'address' => '123 Test Road',
            'status' => 'active',
        ], $overrides));
    }

    protected function makeImage(Listing $listing, string $originalName, array $overrides = []): PropertyImage
    {
        $path = 'listings/'.$listing->id.'/'.uniqid().'.webp';
        $thumbnailPath = 'listings/'.$listing->id.'/thumbs/'.uniqid().'.webp';

        Storage::disk('public')->put($path, str_repeat('a', 1024));
        Storage::disk('public')->put($thumbnailPath, str_repeat('b', 256));

        return PropertyImage::create(array_merge([
            'listing_id' => $listing->id,
            'path' => $path,
            'thumbnail_path' => $thumbnailPath,
            'original_name' => $originalName,
            'sort_order' => 0,
            'is_primary' => true,
            'width' => 1200,
            'height' => 800,
            'size' => 1024,
        ], $overrides));
    }

    public function test_guest_is_redirected_from_the_media_library(): void
    {
        $this->get('/admin/media')->assertRedirect('/login');
    }

    public function test_non_admin_cannot_access_the_media_library(): void
    {
        $user = $this->makeOwner();

        $this->actingAs($user)->get('/admin/media')->assertForbidden();
    }

    public function test_admin_can_view_the_media_library_with_stats(): void
    {
        $admin = $this->makeAdmin();
        $owner = $this->makeOwner();
        $listing = $this->makeListing($owner, ['title' => 'Gulshan Media Flat']);
        $this->makeImage($listing, 'living-room.jpg');
        $this->makeImage($listing, 'kitchen.jpg');

        $response = $this->actingAs($admin)->get('/admin/media');

        $response->assertOk()
            ->assertSee('Media Library')
            ->assertSee('living-room.jpg')
            ->assertSee('Gulshan Media Flat')
            ->assertViewHas('stats', fn (array $stats) => $stats['count'] === 2
                && $stats['bytes'] >= 2048
                && $stats['orphan_count'] === 0);
    }

    public function test_admin_can_search_media_by_filename_or_listing_title(): void
    {
        $admin = $this->makeAdmin();
        $owner = $this->makeOwner();
        $first = $this->makeListing($owner, ['title' => 'Sunset Villa']);
        $second = $this->makeListing($owner, ['title' => 'Kitchen Loft']);
        $this->makeImage($first, 'sunset.jpg');
        $this->makeImage($second, 'kitchen.jpg');

        $this->actingAs($admin)
            ->get('/admin/media?q=sunset')
            ->assertOk()
            ->assertSee('sunset.jpg')
            ->assertDontSee('kitchen.jpg');

        $this->actingAs($admin)
            ->get('/admin/media?q=Kitchen+Loft')
            ->assertOk()
            ->assertSee('kitchen.jpg')
            ->assertDontSee('sunset.jpg');
    }

    public function test_admin_can_filter_media_by_owner(): void
    {
        $admin = $this->makeAdmin();
        $firstOwner = $this->makeOwner();
        $secondOwner = $this->makeOwner();
        $this->makeImage($this->makeListing($firstOwner), 'first-owner.jpg');
        $this->makeImage($this->makeListing($secondOwner), 'second-owner.jpg');

        $this->actingAs($admin)
            ->get('/admin/media?owner_id='.$firstOwner->id)
            ->assertOk()
            ->assertSee('first-owner.jpg')
            ->assertDontSee('second-owner.jpg');
    }

    public function test_admin_can_delete_an_image_and_its_files(): void
    {
        $admin = $this->makeAdmin();
        $image = $this->makeImage($this->makeListing($this->makeOwner()), 'delete-me.jpg');

        $this->actingAs($admin)
            ->delete('/admin/media/'.$image->id)
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('property_images', ['id' => $image->id]);
        Storage::disk('public')->assertMissing($image->path);
        Storage::disk('public')->assertMissing($image->thumbnail_path);
    }

    public function test_media_library_reports_orphaned_files(): void
    {
        $admin = $this->makeAdmin();
        $image = $this->makeImage($this->makeListing($this->makeOwner()), 'tracked.jpg');
        Storage::disk('public')->put('listings/orphan.webp', str_repeat('x', 512));

        $this->actingAs($admin)
            ->get('/admin/media')
            ->assertOk()
            ->assertViewHas('stats', fn (array $stats) => $stats['orphan_count'] === 1
                && $stats['orphan_bytes'] === 512);

        Storage::disk('public')->assertExists($image->path);
    }

    public function test_admin_can_clean_orphaned_files_without_touching_tracked_media(): void
    {
        $admin = $this->makeAdmin();
        $image = $this->makeImage($this->makeListing($this->makeOwner()), 'tracked.jpg');
        Storage::disk('public')->put('listings/orphan.webp', 'orphan');

        $this->actingAs($admin)
            ->post('/admin/media/orphans/clean')
            ->assertRedirect()
            ->assertSessionHas('success');

        Storage::disk('public')->assertMissing('listings/orphan.webp');
        Storage::disk('public')->assertExists($image->path);
        Storage::disk('public')->assertExists($image->thumbnail_path);
        $this->assertDatabaseHas('property_images', ['id' => $image->id]);
    }
}
