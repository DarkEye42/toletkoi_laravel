<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\ContactUnlock;
use App\Models\District;
use App\Models\Division;
use App\Models\Listing;
use App\Models\ListingView;
use App\Models\PaymentTransaction;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function makeUser(): User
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
            'title' => 'Dashboard Page Listing',
            'slug' => 'dashboard-page-'.uniqid(),
            'description' => 'A listing used by dashboard page tests.',
            'listing_type' => 'rent',
            'price' => 25000,
            'bedrooms' => 2,
            'bathrooms' => 1,
            'address' => '123 Test Road',
            'status' => 'active',
        ], $overrides));
    }

    protected function makeTransaction(User $user, string $orderId): PaymentTransaction
    {
        return PaymentTransaction::create([
            'order_id' => $orderId,
            'user_id' => $user->id,
            'type' => 'credit_purchase',
            'gateway' => 'bkash',
            'amount' => 500,
            'currency' => 'BDT',
            'status' => PaymentTransaction::SUCCESS,
            'description' => 'Credit purchase',
        ]);
    }

    public function test_payment_history_only_shows_the_users_transactions(): void
    {
        $user = $this->makeUser();
        $other = $this->makeUser();

        $this->makeTransaction($user, 'TLK-OWN-'.uniqid());
        $this->makeTransaction($other, 'TLK-OTHER-'.uniqid());

        $own = PaymentTransaction::where('user_id', $user->id)->firstOrFail();
        $foreign = PaymentTransaction::where('user_id', $other->id)->firstOrFail();

        $this->actingAs($user)
            ->get('/dashboard/payments')
            ->assertOk()
            ->assertSee('Payment History')
            ->assertSee($own->order_id)
            ->assertDontSee($foreign->order_id);
    }

    public function test_inquiries_page_shows_received_contact_unlocks_for_hosts(): void
    {
        $landlord = $this->makeUser();
        $tenant = $this->makeUser();
        $listing = $this->makeListing($landlord);

        ContactUnlock::create([
            'lead_id' => $listing->id,
            'user_id' => $tenant->id,
            'credits_used' => 5,
            'contact_type' => 'phone',
        ]);

        $this->actingAs($landlord)
            ->get('/dashboard/inquiries')
            ->assertOk()
            ->assertSee('Inquiries Received')
            ->assertSee($tenant->name)
            ->assertSee($listing->title);
    }

    public function test_inquiries_page_shows_unlocked_contacts_for_seekers(): void
    {
        $landlord = $this->makeUser();
        $tenant = $this->makeUser();
        $listing = $this->makeListing($landlord);

        ContactUnlock::create([
            'lead_id' => $listing->id,
            'user_id' => $tenant->id,
            'credits_used' => 5,
            'contact_type' => 'phone',
        ]);

        $this->actingAs($tenant)
            ->get('/dashboard/inquiries')
            ->assertOk()
            ->assertSee('Unlocked Contacts')
            ->assertSee($listing->title)
            ->assertDontSee('Inquiries Received');
    }

    public function test_search_history_only_shows_the_users_views(): void
    {
        $user = $this->makeUser();
        $other = $this->makeUser();
        $owner = $this->makeUser();

        $ownListing = $this->makeListing($owner, ['title' => 'Own Viewed Property']);
        $otherListing = $this->makeListing($owner, ['title' => 'Other Viewed Property']);

        ListingView::create(['listing_id' => $ownListing->id, 'user_id' => $user->id]);
        ListingView::create(['listing_id' => $otherListing->id, 'user_id' => $other->id]);

        $this->actingAs($user)
            ->get('/dashboard/search-history')
            ->assertOk()
            ->assertSee('Search History')
            ->assertSee('Own Viewed Property')
            ->assertDontSee('Other Viewed Property');
    }

    public function test_support_page_loads(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)
            ->get('/dashboard/support')
            ->assertOk()
            ->assertSee('Support')
            ->assertSee('Frequently Asked Questions');
    }

    public function test_profile_page_shows_and_updates_preferences(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)
            ->get('/dashboard/profile')
            ->assertOk()
            ->assertSee('Preferences');

        $this->actingAs($user)
            ->put('/dashboard/profile/preferences', [
                'language' => 'en',
                'currency' => 'USD',
                'theme' => 'dark',
                'email_notifications' => 1,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('user_preferences', [
            'user_id' => $user->id,
            'language' => 'en',
            'currency' => 'USD',
            'theme' => 'dark',
            'email_notifications' => true,
        ]);
    }

    public function test_dashboard_navigation_links_to_new_pages(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('My Inquiries')
            ->assertSee('Messages')
            ->assertSee('Compare Properties')
            ->assertSee('Activity History')
            ->assertSee('My Rental')
            ->assertSee('Payment History')
            ->assertSee('Search History')
            ->assertSee('Help');
    }
}
