<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\District;
use App\Models\Division;
use App\Models\Favorite;
use App\Models\Listing;
use App\Models\PropertySubtype;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoriteTest extends TestCase
{
    use RefreshDatabase;

    protected function makeListing(User $owner, array $overrides = []): Listing
    {
        $type = PropertyType::create(['name' => 'Apartment', 'name_bn' => 'অ্যাপার্টমেন্ট', 'slug' => 'apartment-' . uniqid(), 'icon' => 'apartment']);
        $subtype = PropertySubtype::create(['property_type_id' => $type->id, 'name' => 'Family flat', 'name_bn' => 'ফ্যামিলি ফ্ল্যাট', 'slug' => 'family-flat-' . uniqid()]);
        $division = Division::create(['name' => 'Dhaka', 'name_bn' => 'ঢাকা', 'slug' => 'dhaka-' . uniqid()]);
        $district = District::create(['name' => 'Gulshan', 'name_bn' => 'গুলশান', 'slug' => 'gulshan-' . uniqid(), 'division_id' => $division->id]);
        $area = Area::create(['name' => 'Gulshan 1', 'name_bn' => 'গুলশান ১', 'slug' => 'gulshan-1-' . uniqid(), 'district_id' => $district->id]);

        return Listing::create(array_merge([
            'user_id' => $owner->id,
            'property_type_id' => $type->id,
            'property_subtype_id' => $subtype->id,
            'division_id' => $division->id,
            'district_id' => $district->id,
            'area_id' => $area->id,
            'title' => 'Favorite Test Listing',
            'slug' => 'favorite-test-' . uniqid(),
            'description' => 'Listing used by the favorite test suite.',
            'listing_type' => 'rent',
            'price' => 25000,
            'bedrooms' => 2,
            'bathrooms' => 1,
            'address' => '123 Test Road',
            'contact_name' => 'Owner Name',
            'contact_phone' => '01712345678',
            'contact_email' => 'owner@example.com',
            'status' => 'active',
        ], $overrides));
    }

    protected function makeUser(): User
    {
        return User::factory()->create(['email_verified_at' => now()]);
    }

    public function test_user_can_view_the_favorites_page(): void
    {
        $this->actingAs($this->makeUser())
            ->get('/dashboard/favorites')
            ->assertOk();
    }

    public function test_toggle_adds_a_favorite(): void
    {
        $user = $this->makeUser();
        $listing = $this->makeListing($this->makeUser());

        $this->actingAs($user)
            ->postJson('/api/favorites/' . $listing->id)
            ->assertOk()
            ->assertJson(['favorited' => true]);

        $this->assertDatabaseHas('favorites', [
            'user_id' => $user->id,
            'listing_id' => $listing->id,
        ]);
    }

    public function test_toggle_removes_an_existing_favorite(): void
    {
        $user = $this->makeUser();
        $listing = $this->makeListing($this->makeUser());
        Favorite::create(['user_id' => $user->id, 'listing_id' => $listing->id]);

        $this->actingAs($user)
            ->postJson('/api/favorites/' . $listing->id)
            ->assertOk()
            ->assertJson(['favorited' => false]);

        $this->assertDatabaseMissing('favorites', [
            'user_id' => $user->id,
            'listing_id' => $listing->id,
        ]);
    }

    public function test_toggle_rejects_an_unpublished_listing(): void
    {
        $user = $this->makeUser();
        $listing = $this->makeListing($this->makeUser(), ['status' => 'pending']);

        $this->actingAs($user)
            ->postJson('/api/favorites/' . $listing->id)
            ->assertNotFound();

        $this->assertSame(0, Favorite::count());
    }

    public function test_favorites_page_hides_unpublished_listings(): void
    {
        $user = $this->makeUser();
        $active = $this->makeListing($this->makeUser(), ['title' => 'Visible Favorite']);
        $pending = $this->makeListing($this->makeUser(), ['title' => 'Hidden Favorite', 'status' => 'pending']);
        Favorite::create(['user_id' => $user->id, 'listing_id' => $active->id]);
        Favorite::create(['user_id' => $user->id, 'listing_id' => $pending->id]);

        $this->actingAs($user)
            ->get('/dashboard/favorites')
            ->assertOk()
            ->assertSee('Visible Favorite')
            ->assertDontSee('Hidden Favorite');
    }

    public function test_user_can_remove_a_favorite_via_destroy(): void
    {
        $user = $this->makeUser();
        $listing = $this->makeListing($this->makeUser());
        Favorite::create(['user_id' => $user->id, 'listing_id' => $listing->id]);

        $this->actingAs($user)
            ->delete('/dashboard/favorites/' . $listing->id)
            ->assertRedirect();

        $this->assertDatabaseMissing('favorites', [
            'user_id' => $user->id,
            'listing_id' => $listing->id,
        ]);
    }

    public function test_guest_gets_unauthorized_when_toggling_a_favorite(): void
    {
        $listing = $this->makeListing($this->makeUser());

        $this->post('/api/favorites/' . $listing->id)
            ->assertUnauthorized();
    }
}
