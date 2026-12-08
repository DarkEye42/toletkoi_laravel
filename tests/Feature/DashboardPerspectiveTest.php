<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\CreditWallet;
use App\Models\District;
use App\Models\Division;
use App\Models\Favorite;
use App\Models\Listing;
use App\Models\PropertyType;
use App\Models\SavedSearch;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardPerspectiveTest extends TestCase
{
    use RefreshDatabase;

    protected function makeUserWithRole(?string $slug = null): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        if ($slug !== null) {
            $role = Role::where('slug', $slug)->first()
                ?? Role::create(['name' => ucfirst($slug), 'slug' => $slug, 'guard_name' => 'web']);
            $user->assignRole($role);

            UserRole::create([
                'user_id' => $user->id,
                'role_id' => $role->id,
                'is_primary' => true,
                'is_active' => true,
            ]);
        }

        return $user;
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
            'title' => 'Perspective Listing',
            'slug' => 'perspective-'.uniqid(),
            'description' => 'A listing used by dashboard perspective tests.',
            'listing_type' => 'rent',
            'price' => 25000,
            'bedrooms' => 2,
            'bathrooms' => 1,
            'address' => '123 Test Road',
            'status' => 'active',
        ], $overrides));
    }

    public function test_landlord_dashboard_uses_host_perspective(): void
    {
        $landlord = $this->makeUserWithRole('landlord');
        $this->makeListing($landlord);

        $this->actingAs($landlord)
            ->get('/dashboard')
            ->assertOk()
            ->assertViewHas('perspective', 'host')
            ->assertSee('Active Listings')
            ->assertSee('Total Views')
            ->assertSee('Enquiries Received')
            ->assertSee('New Listing')
            ->assertSee('Recent Listings')
            ->assertDontSee('Favorite Homes')
            ->assertDontSee('Browse Listings');
    }

    public function test_agent_dashboard_uses_host_perspective(): void
    {
        $agent = $this->makeUserWithRole('agent');

        $this->actingAs($agent)
            ->get('/dashboard')
            ->assertOk()
            ->assertViewHas('perspective', 'host')
            ->assertSee('New Listing')
            ->assertDontSee('Favorite Homes');
    }

    public function test_tenant_dashboard_uses_seeker_perspective(): void
    {
        $tenant = $this->makeUserWithRole('tenant');
        $listing = $this->makeListing($this->makeUserWithRole('landlord'));
        Favorite::create(['user_id' => $tenant->id, 'listing_id' => $listing->id]);
        SavedSearch::create([
            'user_id' => $tenant->id,
            'name' => 'Gulshan flats',
            'criteria' => ['q' => 'Gulshan'],
        ]);
        CreditWallet::create(['user_id' => $tenant->id, 'balance' => 150]);

        $this->actingAs($tenant)
            ->get('/dashboard')
            ->assertOk()
            ->assertViewHas('perspective', 'seeker')
            ->assertViewHas('stats', fn (array $stats) => $stats['favorites_count'] === 1
                && $stats['saved_searches_count'] === 1
                && (float) $stats['credits_balance'] === 150.0)
            ->assertSee('Favorite Homes')
            ->assertSee('Saved Searches')
            ->assertSee('Credit Balance')
            ->assertSee('Browse Listings')
            ->assertSee('Recently Saved')
            ->assertSee('Perspective Listing')
            ->assertDontSee('Active Listings')
            ->assertDontSee('Enquiries Received')
            ->assertDontSee('New Listing');
    }

    public function test_user_without_a_role_gets_seeker_perspective(): void
    {
        $user = $this->makeUserWithRole();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertViewHas('perspective', 'seeker')
            ->assertSee('Favorite Homes')
            ->assertDontSee('New Listing');
    }

    public function test_premium_landlord_dashboard_uses_host_perspective(): void
    {
        $premium = $this->makeUserWithRole('premium_landlord');

        $this->actingAs($premium)
            ->get('/dashboard')
            ->assertOk()
            ->assertViewHas('perspective', 'host')
            ->assertSee('New Listing')
            ->assertDontSee('Favorite Homes');
    }

    public function test_seeker_favorites_only_count_published_listings(): void
    {
        $tenant = $this->makeUserWithRole('tenant');
        $owner = $this->makeUserWithRole('landlord');
        $active = $this->makeListing($owner);
        $pending = $this->makeListing($owner, ['status' => 'pending']);
        $deleted = $this->makeListing($owner);

        Favorite::create(['user_id' => $tenant->id, 'listing_id' => $active->id]);
        Favorite::create(['user_id' => $tenant->id, 'listing_id' => $pending->id]);
        Favorite::create(['user_id' => $tenant->id, 'listing_id' => $deleted->id]);
        $deleted->delete();

        $this->actingAs($tenant)
            ->get('/dashboard')
            ->assertOk()
            ->assertViewHas('stats', fn (array $stats) => $stats['favorites_count'] === 1)
            ->assertSee('Perspective Listing');
    }

    public function test_seeker_with_owned_listings_gets_a_my_listings_shortcut(): void
    {
        $tenant = $this->makeUserWithRole('tenant');
        $this->makeListing($tenant);

        $this->actingAs($tenant)
            ->get('/dashboard')
            ->assertOk()
            ->assertViewHas('perspective', 'seeker')
            ->assertSee('My Listings')
            ->assertDontSee('Active Listings');
    }
}
