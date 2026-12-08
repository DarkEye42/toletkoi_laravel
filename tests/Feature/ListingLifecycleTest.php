<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\ContactMessage;
use App\Models\ContactUnlock;
use App\Models\CreditWallet;
use App\Models\District;
use App\Models\Division;
use App\Models\Listing;
use App\Models\ListingLifecycleEvent;
use App\Models\PropertySubtype;
use App\Models\PropertyType;
use App\Models\User;
use App\Notifications\ContactMessageReceivedNotification;
use App\Notifications\ListingExpiredNotification;
use App\Notifications\ListingExpiryReminderNotification;
use App\Services\ListingLifecycleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ListingLifecycleTest extends TestCase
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

    protected function makeOwner(): User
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

    protected function makeListing(User $owner, array $overrides = []): Listing
    {
        return Listing::create(array_merge([
            'user_id' => $owner->id,
            'property_type_id' => $this->propertyType->id,
            'property_subtype_id' => $this->subtype->id,
            'division_id' => $this->division->id,
            'district_id' => $this->district->id,
            'area_id' => $this->area->id,
            'title' => 'Lifecycle Test Listing',
            'slug' => 'lifecycle-test-'.uniqid(),
            'description' => 'A listing used by the lifecycle test suite.',
            'listing_type' => 'rent',
            'price' => 25000,
            'bedrooms' => 2,
            'bathrooms' => 1,
            'address' => '123 Test Road',
            'contact_name' => 'Owner Name',
            'contact_phone' => '01712345678',
            'contact_email' => 'owner@example.com',
            'status' => 'pending',
        ], $overrides));
    }

    protected function updatePayload(Listing $listing): array
    {
        return [
            'title' => $listing->title.' Updated',
            'property_type_id' => $this->propertyType->id,
            'subtype_id' => $this->subtype->id,
            'listing_type' => 'rent',
            'price' => 26000,
            'price_type' => 'monthly',
            'bedrooms' => 2,
            'bathrooms' => 1,
            'description' => 'Updated description for the lifecycle listing.',
            'address' => $listing->address,
            'division_id' => $this->division->id,
            'district_id' => $this->district->id,
            'area_id' => $this->area->id,
            'lat' => '23.810300',
            'lng' => '90.412500',
            'contact_name' => $listing->contact_name,
            'contact_phone' => $listing->contact_phone,
            'contact_email' => $listing->contact_email,
        ];
    }

    public function test_approval_starts_a_30_day_publication_cycle(): void
    {
        $admin = $this->makeAdmin();
        $listing = $this->makeListing($this->makeOwner());

        $this->actingAs($admin)
            ->post('/admin/listings/'.$listing->id.'/approve')
            ->assertRedirect();

        $listing->refresh();

        $this->assertSame('active', $listing->status);
        $this->assertSame(1, $listing->publication_cycle);
        $this->assertNotNull($listing->published_at);
        $this->assertTrue($listing->expires_at->between(now()->addDays(29), now()->addDays(31)));
        $this->assertDatabaseHas('listing_lifecycle_events', [
            'listing_id' => $listing->id,
            'event' => ListingLifecycleService::EVENT_APPROVED,
        ]);
    }

    public function test_reapproval_after_expiry_increments_publication_cycle(): void
    {
        $admin = $this->makeAdmin();
        $owner = $this->makeOwner();
        $listing = $this->makeListing($owner, [
            'status' => 'active',
            'published_at' => now()->subDays(31),
            'expires_at' => now()->subDay(),
            'publication_cycle' => 1,
        ]);

        $this->artisan('listings:expire')->assertExitCode(0);
        $this->assertSame('expired', $listing->fresh()->status);

        $this->actingAs($admin)
            ->post('/admin/listings/'.$listing->id.'/approve')
            ->assertRedirect();

        $this->assertSame(2, $listing->fresh()->publication_cycle);
    }

    public function test_expire_command_expires_due_listings_and_notifies_the_owner(): void
    {
        Notification::fake();

        $owner = $this->makeOwner();
        $listing = $this->makeListing($owner, [
            'status' => 'active',
            'published_at' => now()->subDays(31),
            'expires_at' => now()->subMinute(),
            'publication_cycle' => 1,
        ]);

        $this->artisan('listings:expire')->assertExitCode(0);

        $this->assertSame('expired', $listing->fresh()->status);
        Notification::assertSentTo($owner, ListingExpiredNotification::class);
        $this->assertDatabaseHas('listing_lifecycle_events', [
            'listing_id' => $listing->id,
            'event' => ListingLifecycleService::EVENT_EXPIRED,
        ]);
    }

    public function test_expiry_reminder_is_sent_only_once(): void
    {
        Notification::fake();

        $owner = $this->makeOwner();
        $listing = $this->makeListing($owner, [
            'status' => 'active',
            'published_at' => now()->subDays(26),
            'expires_at' => now()->addDays(4),
            'publication_cycle' => 1,
        ]);

        $this->artisan('listings:send-expiry-reminders')->assertExitCode(0);
        $this->artisan('listings:send-expiry-reminders')->assertExitCode(0);

        $this->assertNotNull($listing->fresh()->reminder_25_sent_at);
        $this->assertSame(1, ListingLifecycleEvent::where('listing_id', $listing->id)
            ->where('event', ListingLifecycleService::EVENT_REMINDER_25)
            ->count());
        Notification::assertSentToTimes($owner, ListingExpiryReminderNotification::class, 1);
    }

    public function test_archived_listing_redacts_contact_details_after_retention(): void
    {
        $owner = $this->makeOwner();
        $listing = $this->makeListing($owner, [
            'status' => 'expired',
            'published_at' => now()->subDays(100),
            'expires_at' => now()->subDays(65),
            'publication_cycle' => 1,
        ]);

        $this->artisan('listings:archive-expired')->assertExitCode(0);

        $listing->refresh();

        $this->assertSame('archived', $listing->status);
        $this->assertNull($listing->contact_phone);
        $this->assertNull($listing->contact_email);
        $this->assertDatabaseHas('listing_lifecycle_events', [
            'listing_id' => $listing->id,
            'event' => ListingLifecycleService::EVENT_ARCHIVED,
        ]);
    }

    public function test_owner_can_request_reactivation_of_a_rejected_listing(): void
    {
        $owner = $this->makeOwner();
        $listing = $this->makeListing($owner, [
            'status' => 'rejected',
            'rejection_reason' => 'Photos did not match.',
        ]);

        $this->actingAs($owner)
            ->post('/dashboard/listings/'.$listing->id.'/reactivate')
            ->assertRedirect();

        $listing->refresh();

        $this->assertSame('pending', $listing->status);
        $this->assertNull($listing->rejection_reason);
        $this->assertDatabaseHas('listing_lifecycle_events', [
            'listing_id' => $listing->id,
            'event' => ListingLifecycleService::EVENT_REACTIVATED,
        ]);
    }

    public function test_editing_a_published_listing_sends_it_back_to_moderation(): void
    {
        $owner = $this->makeOwner();
        $listing = $this->makeListing($owner, [
            'status' => 'active',
            'published_at' => now()->subDays(2),
            'expires_at' => now()->addDays(28),
            'publication_cycle' => 1,
        ]);

        $this->actingAs($owner)
            ->put('/dashboard/listings/'.$listing->id, $this->updatePayload($listing))
            ->assertRedirect();

        $listing->refresh();

        $this->assertSame('pending', $listing->status);
        $this->assertEqualsWithDelta(23.8103, (float) $listing->lat, 0.000001);
        $this->assertDatabaseHas('listing_lifecycle_events', [
            'listing_id' => $listing->id,
            'event' => ListingLifecycleService::EVENT_RESUBMITTED,
        ]);
    }

    public function test_archived_listing_cannot_be_edited_by_its_owner(): void
    {
        $owner = $this->makeOwner();
        $listing = $this->makeListing($owner, ['status' => 'archived']);

        $this->actingAs($owner)
            ->put('/dashboard/listings/'.$listing->id, $this->updatePayload($listing))
            ->assertForbidden();
    }

    public function test_contact_unlock_charges_once_and_is_idempotent(): void
    {
        Notification::fake();

        $owner = $this->makeOwner();
        $tenant = $this->makeOwner();
        CreditWallet::create(['user_id' => $tenant->id, 'balance' => 100]);

        $listing = $this->makeListing($owner, [
            'status' => 'active',
            'published_at' => now(),
            'expires_at' => now()->addDays(30),
        ]);

        $first = $this->actingAs($tenant)
            ->postJson('/api/listings/'.$listing->id.'/unlock-contact');

        $first->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('credits_charged', 5)
            ->assertJsonPath('contact.phone', '01712345678');

        $second = $this->actingAs($tenant)
            ->postJson('/api/listings/'.$listing->id.'/unlock-contact');

        $second->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('credits_charged', 0);

        $this->assertEquals(95, CreditWallet::where('user_id', $tenant->id)->value('balance'));
        $this->assertSame(1, ContactUnlock::where('user_id', $tenant->id)
            ->where('lead_id', $listing->id)
            ->count());
    }

    public function test_contact_unlock_rejects_unpublished_listing(): void
    {
        $owner = $this->makeOwner();
        $tenant = $this->makeOwner();
        CreditWallet::create(['user_id' => $tenant->id, 'balance' => 100]);

        $listing = $this->makeListing($owner, ['status' => 'expired']);

        $this->actingAs($tenant)
            ->postJson('/api/listings/'.$listing->id.'/unlock-contact')
            ->assertStatus(404)
            ->assertJsonPath('success', false);

        $this->assertEquals(100, CreditWallet::where('user_id', $tenant->id)->value('balance'));
    }

    public function test_contact_form_persists_message_and_notifies_admin(): void
    {
        Notification::fake();

        $this->post('/contact', [
            'name' => 'Visitor',
            'email' => 'visitor@example.com',
            'phone' => '01799999999',
            'subject' => 'Question about a listing',
            'message' => 'Is the Gulshan flat still available?',
        ])->assertRedirect();

        $this->assertDatabaseHas('contact_messages', [
            'email' => 'visitor@example.com',
            'status' => 'new',
        ]);

        $message = ContactMessage::where('email', 'visitor@example.com')->firstOrFail();
        Notification::assertSentOnDemand(ContactMessageReceivedNotification::class);
        $this->assertNotNull($message->ip_address);
    }

    public function test_owner_listing_index_shows_expiry_countdown_and_reactivate(): void
    {
        $this->travelTo(now()->startOfMinute());

        $owner = $this->makeOwner();
        $this->makeListing($owner, [
            'status' => 'active',
            'expires_at' => now()->addDays(5),
        ]);
        $this->makeListing($owner, [
            'status' => 'expired',
            'expires_at' => now()->subDays(2),
        ]);

        $this->actingAs($owner)
            ->get('/dashboard/listings')
            ->assertOk()
            ->assertSee('Expires in 5 days')
            ->assertSee('Reactivate');
    }

    public function test_owner_listing_detail_shows_expiry_countdown(): void
    {
        $this->travelTo(now()->startOfMinute());

        $owner = $this->makeOwner();
        $listing = $this->makeListing($owner, [
            'status' => 'active',
            'expires_at' => now()->addDay(),
        ]);

        $this->actingAs($owner)
            ->get('/dashboard/listings/'.$listing->id)
            ->assertOk()
            ->assertSee('Expires tomorrow');
    }
}
