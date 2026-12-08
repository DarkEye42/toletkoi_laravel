<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\District;
use App\Models\Division;
use App\Models\Listing;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminBulkModerationTest extends TestCase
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

    protected function makeLandlord(): User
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
            'title' => 'Bulk Moderation Listing',
            'slug' => 'bulk-moderation-'.uniqid(),
            'description' => 'A listing used by bulk moderation tests.',
            'listing_type' => 'rent',
            'price' => 25000,
            'bedrooms' => 2,
            'bathrooms' => 1,
            'address' => '123 Test Road',
            'status' => 'pending',
        ], $overrides));
    }

    public function test_admin_can_bulk_approve_pending_listings(): void
    {
        $admin = $this->makeAdmin();
        $owner = $this->makeLandlord();
        $first = $this->makeListing($owner);
        $second = $this->makeListing($owner);
        $alreadyActive = $this->makeListing($owner, ['status' => 'active', 'publication_cycle' => 1]);

        $this->actingAs($admin)
            ->post('/admin/listings/bulk', [
                'ids' => [$first->id, $second->id, $alreadyActive->id],
                'action' => 'approve',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('active', $first->fresh()->status);
        $this->assertNotNull($first->fresh()->published_at);
        $this->assertSame('active', $second->fresh()->status);

        $this->assertSame(1, $alreadyActive->fresh()->publication_cycle);
    }

    public function test_bulk_reject_requires_a_reason(): void
    {
        $admin = $this->makeAdmin();
        $owner = $this->makeLandlord();
        $first = $this->makeListing($owner);
        $second = $this->makeListing($owner);

        $this->actingAs($admin)
            ->post('/admin/listings/bulk', [
                'ids' => [$first->id, $second->id],
                'action' => 'reject',
            ])
            ->assertSessionHasErrors('rejection_reason');

        $this->assertSame('pending', $first->fresh()->status);
        $this->assertSame('pending', $second->fresh()->status);
    }

    public function test_admin_can_bulk_reject_pending_listings(): void
    {
        $admin = $this->makeAdmin();
        $owner = $this->makeLandlord();
        $first = $this->makeListing($owner);
        $second = $this->makeListing($owner);

        $this->actingAs($admin)
            ->post('/admin/listings/bulk', [
                'ids' => [$first->id, $second->id],
                'action' => 'reject',
                'rejection_reason' => 'Photos do not match the property.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('rejected', $first->fresh()->status);
        $this->assertSame('Photos do not match the property.', $first->fresh()->rejection_reason);
        $this->assertSame('rejected', $second->fresh()->status);

        $this->assertDatabaseHas('listing_lifecycle_events', [
            'listing_id' => $first->id,
            'event' => 'rejected',
        ]);
    }

    public function test_admin_can_bulk_feature_and_unfeature_listings(): void
    {
        $admin = $this->makeAdmin();
        $owner = $this->makeLandlord();
        $first = $this->makeListing($owner, ['status' => 'active']);
        $second = $this->makeListing($owner, ['status' => 'active']);

        $this->actingAs($admin)
            ->post('/admin/listings/bulk', [
                'ids' => [$first->id, $second->id],
                'action' => 'feature',
            ])
            ->assertRedirect();

        $this->assertTrue($first->fresh()->is_featured);
        $this->assertNotNull($first->fresh()->featured_until);
        $this->assertTrue($second->fresh()->is_featured);

        $this->actingAs($admin)
            ->post('/admin/listings/bulk', [
                'ids' => [$first->id, $second->id],
                'action' => 'unfeature',
            ])
            ->assertRedirect();

        $this->assertFalse($first->fresh()->is_featured);
        $this->assertNull($first->fresh()->featured_until);
        $this->assertFalse($second->fresh()->is_featured);
    }

    public function test_admin_can_bulk_delete_listings(): void
    {
        $admin = $this->makeAdmin();
        $owner = $this->makeLandlord();
        $first = $this->makeListing($owner);
        $second = $this->makeListing($owner);

        $this->actingAs($admin)
            ->post('/admin/listings/bulk', [
                'ids' => [$first->id, $second->id],
                'action' => 'delete',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSoftDeleted('listings', ['id' => $first->id]);
        $this->assertSoftDeleted('listings', ['id' => $second->id]);
    }

    public function test_bulk_actions_require_a_selection(): void
    {
        $this->actingAs($this->makeAdmin())
            ->post('/admin/listings/bulk', ['ids' => [], 'action' => 'approve'])
            ->assertSessionHasErrors('ids');
    }

    public function test_bulk_actions_reject_an_unknown_action(): void
    {
        $admin = $this->makeAdmin();
        $listing = $this->makeListing($this->makeLandlord());

        $this->actingAs($admin)
            ->post('/admin/listings/bulk', [
                'ids' => [$listing->id],
                'action' => 'explode',
            ])
            ->assertSessionHasErrors('action');
    }

    public function test_non_admin_cannot_bulk_moderate(): void
    {
        $listing = $this->makeListing($this->makeLandlord());

        $this->actingAs($this->makeLandlord())
            ->post('/admin/listings/bulk', [
                'ids' => [$listing->id],
                'action' => 'approve',
            ])
            ->assertForbidden();
    }
}
