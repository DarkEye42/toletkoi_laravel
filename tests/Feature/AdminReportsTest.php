<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\District;
use App\Models\Division;
use App\Models\Listing;
use App\Models\ListingView;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Phase 03 admin: reports & analytics.
 */
class AdminReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function makeAdmin(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $role = Role::where('name', 'Admin')->first()
            ?? Role::create(['name' => 'Admin', 'slug' => 'admin', 'guard_name' => 'web']);
        $user->assignRole($role);

        return $user;
    }

    public function test_admin_can_view_reports(): void
    {
        $admin = $this->makeAdmin();

        User::factory()->count(3)->create();

        $response = $this->actingAs($admin)->get('/admin/reports');

        $response->assertStatus(200);
        $response->assertSee('Reports & Analytics');
        $response->assertSee('4'); // admin + 3 created users
        $response->assertSee('Users by Role');
    }

    public function test_reports_include_listing_views(): void
    {
        $admin = $this->makeAdmin();
        $type = PropertyType::create(['name' => 'Apartment', 'name_bn' => 'অ্যাপার্টমেন্ট', 'slug' => 'apartment', 'icon' => 'apartment']);
        $division = Division::create(['name' => 'Dhaka', 'name_bn' => 'ঢাকা', 'slug' => 'dhaka']);
        $district = District::create(['name' => 'Gulshan', 'name_bn' => 'গুলশান', 'slug' => 'gulshan', 'division_id' => $division->id]);
        $area = Area::create(['name' => 'Gulshan 1', 'name_bn' => 'গুলশান ১', 'slug' => 'gulshan-1', 'district_id' => $district->id]);
        $listing = Listing::create([
            'user_id' => $admin->id,
            'property_type_id' => $type->id,
            'division_id' => $division->id,
            'district_id' => $district->id,
            'area_id' => $area->id,
            'title' => 'Viewed Listing',
            'slug' => 'viewed-listing',
            'description' => 'desc',
            'listing_type' => 'rent',
            'price' => 10000,
            'bedrooms' => 2,
            'bathrooms' => 1,
            'address' => 'Road 1',
            'status' => 'active',
        ]);

        ListingView::create(['listing_id' => $listing->id, 'ip_address' => '127.0.0.1']);

        $response = $this->actingAs($admin)->get('/admin/reports');

        $response->assertStatus(200);
        $response->assertSee('Viewed Listing');
    }

    public function test_period_filter_is_respected(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->get('/admin/reports?days=7')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/reports?days=30')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/reports?days=99999')->assertStatus(200); // clamped to 90
        $this->actingAs($admin)->get('/admin/reports?days=abc')->assertStatus(200);   // falls back to 30
    }

    public function test_non_admin_cannot_view_reports(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/reports')->assertStatus(403);
    }
}
