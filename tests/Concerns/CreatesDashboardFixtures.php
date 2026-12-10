<?php

namespace Tests\Concerns;

use App\Models\Area;
use App\Models\District;
use App\Models\Division;
use App\Models\Listing;
use App\Models\PropertySubtype;
use App\Models\PropertyType;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

trait CreatesDashboardFixtures
{
    protected function verifiedUser(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'email_verified_at' => now(),
        ], $overrides));
    }

    protected function makeAdmin(?string $permission = null): User
    {
        $admin = $this->verifiedUser();
        $role = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web'], ['slug' => 'admin']);

        if ($permission !== null) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
            $role->syncPermissions([$permission]);
        }

        $admin->assignRole($role);

        return $admin;
    }

    protected function makeAdminWithPermission(string $permission): User
    {
        return $this->makeAdmin($permission);
    }

    protected function publishedListing(User $owner, array $overrides = []): Listing
    {
        $type = PropertyType::create([
            'name' => 'Apartment',
            'name_bn' => 'Apartment',
            'slug' => 'apartment-'.uniqid(),
            'icon' => 'apartment',
        ]);

        $subtype = PropertySubtype::create([
            'property_type_id' => $type->id,
            'name' => 'Family flat',
            'name_bn' => 'Family flat',
            'slug' => 'family-flat-'.uniqid(),
        ]);

        $division = Division::create([
            'name' => 'Dhaka',
            'name_bn' => 'Dhaka',
            'slug' => 'dhaka-'.uniqid(),
        ]);

        $district = District::create([
            'name' => 'Gulshan',
            'name_bn' => 'Gulshan',
            'slug' => 'gulshan-'.uniqid(),
            'division_id' => $division->id,
        ]);

        $area = Area::create([
            'name' => 'Gulshan 1',
            'name_bn' => 'Gulshan 1',
            'slug' => 'gulshan-1-'.uniqid(),
            'district_id' => $district->id,
        ]);

        return Listing::create(array_merge([
            'user_id' => $owner->id,
            'property_type_id' => $type->id,
            'property_subtype_id' => $subtype->id,
            'division_id' => $division->id,
            'district_id' => $district->id,
            'area_id' => $area->id,
            'title' => 'Dashboard Fixture Listing',
            'slug' => 'dashboard-fixture-'.uniqid(),
            'description' => 'A listing used by Phase 04 dashboard tests.',
            'listing_type' => 'rent',
            'price' => 25000,
            'bedrooms' => 2,
            'bathrooms' => 1,
            'address' => '123 Test Road',
            'status' => 'active',
            'published_at' => now(),
            'expires_at' => now()->addDays(30),
        ], $overrides));
    }
}
