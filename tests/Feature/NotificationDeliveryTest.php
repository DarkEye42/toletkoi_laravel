<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\District;
use App\Models\Division;
use App\Models\Listing;
use App\Models\PropertySubtype;
use App\Models\PropertyType;
use App\Models\User;
use App\Models\Verification;
use App\Models\VerificationType;
use App\Notifications\VerificationReviewedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class NotificationDeliveryTest extends TestCase
{
    use RefreshDatabase;

    protected function makeListingOwner(): User
    {
        return User::factory()->create(['email_verified_at' => now()]);
    }

    protected function makeAdmin(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $role = Role::where('name', 'Admin')->first()
            ?? Role::create(['name' => 'Admin', 'slug' => 'admin', 'guard_name' => 'web']);
        $user->assignRole($role);

        return $user;
    }

    protected function makeListing(User $owner): Listing
    {
        $type = PropertyType::create(['name' => 'Apartment', 'name_bn' => 'অ্যাপার্টমেন্ট', 'slug' => 'apartment-'.uniqid(), 'icon' => 'apartment']);
        $subtype = PropertySubtype::create(['property_type_id' => $type->id, 'name' => 'Family flat', 'name_bn' => 'ফ্যামিলি ফ্ল্যাট', 'slug' => 'family-flat-'.uniqid()]);
        $division = Division::create(['name' => 'Dhaka', 'name_bn' => 'ঢাকা', 'slug' => 'dhaka-'.uniqid()]);
        $district = District::create(['name' => 'Gulshan', 'name_bn' => 'গুলশান', 'slug' => 'gulshan-'.uniqid(), 'division_id' => $division->id]);
        $area = Area::create(['name' => 'Gulshan 1', 'name_bn' => 'গুলশান ১', 'slug' => 'gulshan-1-'.uniqid(), 'district_id' => $district->id]);

        return Listing::create([
            'user_id' => $owner->id,
            'property_type_id' => $type->id,
            'property_subtype_id' => $subtype->id,
            'division_id' => $division->id,
            'district_id' => $district->id,
            'area_id' => $area->id,
            'title' => 'Notification Delivery Listing',
            'slug' => 'notification-delivery-'.uniqid(),
            'description' => 'Listing used to verify database notification delivery.',
            'listing_type' => 'rent',
            'price' => 25000,
            'bedrooms' => 2,
            'bathrooms' => 1,
            'address' => '123 Test Road',
            'contact_name' => 'Owner Name',
            'contact_phone' => '01712345678',
            'contact_email' => 'owner@example.com',
            'status' => 'pending',
        ]);
    }

    public function test_registration_creates_a_database_notification(): void
    {
        Role::create(['name' => 'tenant', 'slug' => 'tenant', 'guard_name' => 'web']);

        $this->post('/register', [
            'name' => 'Notify User',
            'email' => 'notify@example.com',
            'phone' => '01712345678',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'tenant',
        ])->assertRedirect('/email/verify');

        $user = User::where('email', 'notify@example.com')->firstOrFail();

        $this->assertSame(1, $user->notifications()->count());
        $this->assertStringContainsString('Welcome', $user->notifications()->first()->data['title']);
    }

    public function test_listing_approval_creates_a_database_notification_for_the_owner(): void
    {
        $admin = $this->makeAdmin();
        $owner = $this->makeListingOwner();
        $listing = $this->makeListing($owner);

        $this->actingAs($admin)
            ->post('/admin/listings/'.$listing->id.'/approve')
            ->assertRedirect();

        $this->assertSame(1, $owner->fresh()->notifications()->count());
        $this->assertSame('Listing approved', $owner->fresh()->notifications()->first()->data['title']);
    }

    public function test_verification_review_creates_a_database_notification(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $type = VerificationType::create([
            'name' => 'NID',
            'slug' => 'nid-'.uniqid(),
            'is_active' => true,
        ]);

        $verification = Verification::create([
            'user_id' => $user->id,
            'verification_type_id' => $type->id,
            'status' => 'approved',
        ]);

        $user->notify(new VerificationReviewedNotification($verification, true));

        $this->assertSame(1, $user->notifications()->count());
        $this->assertStringContainsString('verification approved', $user->notifications()->first()->data['title']);
    }
}
