<?php

namespace Tests\Feature;

use App\Models\KoifindApplication;
use App\Models\KoifindCandidate;
use App\Models\KoifindRequest;
use App\Models\KoifindShortlist;
use App\Models\PropertyType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesDashboardFixtures;
use Tests\TestCase;

class KoiFindTest extends TestCase
{
    use CreatesDashboardFixtures, RefreshDatabase;

    private function makePropertyType(): PropertyType
    {
        return PropertyType::create([
            'name' => 'Apartment',
            'name_bn' => 'Apartment',
            'slug' => 'apartment-'.uniqid(),
            'icon' => 'apartment',
        ]);
    }

    private function makeRequest(int $userId, array $overrides = []): KoifindRequest
    {
        return KoifindRequest::create(array_merge([
            'user_id' => $userId,
            'status' => KoifindRequest::STATUS_PENDING,
            'criteria' => [
                'title' => '2BR in Dhanmondi',
                'listing_type' => 'rent',
                'bedrooms' => 2,
            ],
            'budget_min' => 10000,
            'budget_max' => 20000,
            'preferred_area' => 'Dhanmondi',
        ], $overrides));
    }

    private function makeApplication(KoifindRequest $request, int $userId, array $overrides = []): KoifindApplication
    {
        return KoifindApplication::create(array_merge([
            'koifind_request_id' => $request->id,
            'user_id' => $userId,
            'message' => 'I can find this property quickly.',
            'completion_date' => now()->addDays(7)->toDateString(),
            'status' => KoifindApplication::STATUS_PENDING,
        ], $overrides));
    }

    public function test_guest_is_redirected_from_koifind_pages(): void
    {
        $this->get(route('dashboard.koifind.index'))->assertRedirect(route('login'));
    }

    public function test_user_can_create_a_koifind_request(): void
    {
        $user = $this->verifiedUser();
        $type = $this->makePropertyType();

        $response = $this->actingAs($user)->post(route('dashboard.koifind.store'), [
            'title' => '2BR apartment in Dhanmondi under 20k',
            'property_type_id' => $type->id,
            'listing_type' => 'rent',
            'budget_min' => 10000,
            'budget_max' => 20000,
            'bedrooms' => 2,
            'preferred_area' => 'Dhanmondi',
            'preferred_date' => now()->addDays(14)->toDateString(),
            'description' => 'Need gas line and parking.',
            'bounty_negotiable' => '0',
            'bounty' => 1500,
        ]);

        $request = KoifindRequest::firstOrFail();

        $response->assertRedirect(route('dashboard.koifind.show', $request));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('koifind_requests', [
            'id' => $request->id,
            'user_id' => $user->id,
            'status' => KoifindRequest::STATUS_PENDING,
            'budget_min' => 10000,
            'budget_max' => 20000,
            'preferred_area' => 'Dhanmondi',
            'notes' => 'Need gas line and parking.',
            'bounty' => 1500,
            'bounty_negotiable' => 0,
        ]);

        $this->assertSame('2BR apartment in Dhanmondi under 20k', $request->title);
        $this->assertSame('rent', $request->listing_type);
        $this->assertSame(2, $request->bedrooms);
        $this->assertSame($type->id, $request->criteria['property_type_id']);
        $this->assertNotNull($request->preferred_date);
    }

    public function test_budget_max_rule_only_applies_when_budget_min_is_provided(): void
    {
        $user = $this->verifiedUser();

        $response = $this->actingAs($user)->post(route('dashboard.koifind.store'), [
            'title' => 'Any rent in Mirpur',
            'listing_type' => 'rent',
            'budget_max' => 15000,
            'bounty_negotiable' => '0',
            'bounty' => 600,
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseCount('koifind_requests', 1);
        $this->assertSame('15000.00', KoifindRequest::firstOrFail()->budget_max);
    }

    public function test_store_validates_required_fields_and_budget_range(): void
    {
        $user = $this->verifiedUser();

        $this->actingAs($user)
            ->post(route('dashboard.koifind.store'), [])
            ->assertSessionHasErrors(['title', 'listing_type']);

        $this->actingAs($user)
            ->post(route('dashboard.koifind.store'), [
                'title' => 'Bad budget range',
                'listing_type' => 'rent',
                'budget_min' => 20000,
                'budget_max' => 10000,
            ])
            ->assertSessionHasErrors(['budget_max']);

        $this->actingAs($user)
            ->post(route('dashboard.koifind.store'), [
                'title' => 'Past date',
                'listing_type' => 'rent',
                'preferred_date' => now()->subDay()->toDateString(),
            ])
            ->assertSessionHasErrors(['preferred_date']);

        $this->assertDatabaseCount('koifind_requests', 0);
    }

    public function test_index_redirects_to_posts_and_only_lists_the_authenticated_users_requests(): void
    {
        $user = $this->verifiedUser();
        $other = $this->verifiedUser();

        $own = $this->makeRequest($user->id, [
            'criteria' => ['title' => 'My Own Search', 'listing_type' => 'rent'],
            'bounty' => 1500,
        ]);
        $this->makeRequest($other->id, [
            'criteria' => ['title' => 'Someone Elses Search', 'listing_type' => 'sale'],
            'bounty' => 1500,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard.koifind.index'))
            ->assertRedirect(route('dashboard.koifind.posts'));

        $response = $this->actingAs($user)->get(route('dashboard.koifind.posts'));

        $response->assertOk();
        $response->assertSee('My Own Search');
        $response->assertDontSee('Someone Elses Search');
        $response->assertSee(route('dashboard.koifind.show', $own), false);
    }

    public function test_user_can_create_a_negotiable_bounty_request(): void
    {
        $user = $this->verifiedUser();

        $response = $this->actingAs($user)->post(route('dashboard.koifind.store'), [
            'title' => 'Negotiable job in Uttara',
            'listing_type' => 'rent',
            'bounty_negotiable' => '1',
            'bounty' => 500,
        ]);

        $request = KoifindRequest::firstOrFail();

        $response->assertRedirect(route('dashboard.koifind.show', $request));
        $response->assertSessionHasNoErrors();
        $this->assertTrue($request->bounty_negotiable);
        $this->assertNull($request->bounty);
    }

    public function test_store_validates_bounty_rules(): void
    {
        $user = $this->verifiedUser();

        $this->actingAs($user)
            ->post(route('dashboard.koifind.store'), [
                'title' => 'Missing bounty',
                'listing_type' => 'rent',
                'bounty_negotiable' => '0',
            ])
            ->assertSessionHasErrors(['bounty']);

        $this->actingAs($user)
            ->post(route('dashboard.koifind.store'), [
                'title' => 'Too low bounty',
                'listing_type' => 'rent',
                'bounty_negotiable' => '0',
                'bounty' => 599,
            ])
            ->assertSessionHasErrors(['bounty']);

        $this->actingAs($user)
            ->post(route('dashboard.koifind.store'), [
                'title' => 'Too high bounty',
                'listing_type' => 'rent',
                'bounty_negotiable' => '0',
                'bounty' => 1000001,
            ])
            ->assertSessionHasErrors(['bounty']);

        $this->actingAs($user)
            ->post(route('dashboard.koifind.store'), [
                'title' => 'Invalid negotiable flag',
                'listing_type' => 'rent',
                'bounty_negotiable' => 'maybe',
                'bounty' => 1000,
            ])
            ->assertSessionHasErrors(['bounty_negotiable']);

        $this->assertDatabaseCount('koifind_requests', 0);
    }

    public function test_create_page_shows_post_request_form(): void
    {
        $user = $this->verifiedUser();

        $this->actingAs($user)
            ->get(route('dashboard.koifind.create'))
            ->assertOk()
            ->assertSee('Post Request')
            ->assertSee('name="bounty_negotiable"', false)
            ->assertSee('name="bounty"', false)
            ->assertSee('Post a New Request');
    }

    public function test_posts_page_lists_own_requests_with_counts_and_status_filter(): void
    {
        $user = $this->verifiedUser();
        $hunter = $this->verifiedUser();

        $pending = $this->makeRequest($user->id, [
            'criteria' => ['title' => 'Pending Flat Search', 'listing_type' => 'rent'],
            'bounty' => 1500,
        ]);
        $this->makeApplication($pending, $hunter->id);
        KoifindCandidate::create([
            'koifind_request_id' => $pending->id,
            'description' => 'Candidate flat',
        ]);
        $this->makeRequest($user->id, [
            'criteria' => ['title' => 'Completed Flat Search', 'listing_type' => 'rent'],
            'status' => KoifindRequest::STATUS_COMPLETED,
            'bounty' => null,
            'bounty_negotiable' => true,
        ]);

        $response = $this->actingAs($user)->get(route('dashboard.koifind.posts'));
        $response->assertOk();
        $response->assertSee('Pending Flat Search');
        $response->assertSee('Completed Flat Search');
        $response->assertSee('৳1,500');
        $response->assertSee('Negotiable');

        $this->actingAs($user)
            ->get(route('dashboard.koifind.posts', ['status' => 'completed']))
            ->assertOk()
            ->assertSee('Completed Flat Search')
            ->assertDontSee('Pending Flat Search');
    }

    public function test_offers_page_lists_applications_on_own_requests(): void
    {
        $owner = $this->verifiedUser();
        $other = $this->verifiedUser();
        $hunter = $this->verifiedUser(['name' => 'Offer Hunter']);
        $otherHunter = $this->verifiedUser(['name' => 'Other Hunter']);

        $own = $this->makeRequest($owner->id, [
            'criteria' => ['title' => 'Owner Job', 'listing_type' => 'rent'],
            'bounty' => null,
            'bounty_negotiable' => true,
        ]);
        $this->makeApplication($own, $hunter->id, [
            'offered_bounty' => 2500,
            'completion_date' => '2026-12-30',
        ]);

        $otherRequest = $this->makeRequest($other->id, [
            'criteria' => ['title' => 'Other Job', 'listing_type' => 'rent'],
            'bounty' => 1500,
        ]);
        $this->makeApplication($otherRequest, $otherHunter->id, [
            'offered_bounty' => 900,
        ]);

        $this->actingAs($owner)
            ->get(route('dashboard.koifind.offers'))
            ->assertOk()
            ->assertSee('Owner Job')
            ->assertSee('Offer Hunter')
            ->assertSee('2,500')
            ->assertSee('2026-12-30')
            ->assertDontSee('Other Hunter');
    }

    public function test_user_dashboard_sidebar_lists_three_koifind_pages(): void
    {
        $user = $this->verifiedUser();

        $this->actingAs($user)
            ->get(route('dashboard.profile.edit'))
            ->assertOk()
            ->assertSee('KoiFind')
            ->assertSee('Post Request')
            ->assertSee('My Posts')
            ->assertSee('Manage Offers')
            ->assertSee(route('dashboard.koifind.create'), false)
            ->assertSee(route('dashboard.koifind.posts'), false)
            ->assertSee(route('dashboard.koifind.offers'), false);

        $this->actingAs($user)
            ->get(route('dashboard.index'))
            ->assertOk()
            ->assertSee(route('dashboard.koifind.create'), false);
    }

    public function test_user_can_view_own_request_with_candidates(): void
    {
        $user = $this->verifiedUser();
        $owner = $this->verifiedUser();
        $listing = $this->publishedListing($owner);

        $koifind = $this->makeRequest($user->id);

        KoifindCandidate::create([
            'koifind_request_id' => $koifind->id,
            'listing_id' => $listing->id,
            'description' => 'Spacious 2BR near lake',
            'price' => 18000,
            'address' => 'House 12, Road 5',
            'lat' => 23.74610000,
            'lng' => 90.37600000,
            'images' => ['candidates/one.jpg'],
            'status' => KoifindCandidate::STATUS_SHORTLISTED,
        ]);

        $response = $this->actingAs($user)->get(route('dashboard.koifind.show', $koifind));

        $response->assertOk();
        $response->assertSee('2BR in Dhanmondi');
        $response->assertSee('Spacious 2BR near lake');
        $response->assertSee('House 12, Road 5');
        $response->assertSee('18,000');
        $response->assertSee('Shortlisted');
        $response->assertSee('View listing');
    }

    public function test_user_cannot_view_another_users_request(): void
    {
        $user = $this->verifiedUser();
        $other = $this->verifiedUser();
        $koifind = $this->makeRequest($other->id);

        $this->actingAs($user)
            ->get(route('dashboard.koifind.show', $koifind))
            ->assertForbidden();
    }

    public function test_request_scopes_filter_by_status(): void
    {
        $user = $this->verifiedUser();

        $pending = $this->makeRequest($user->id);
        $completed = $this->makeRequest($user->id, ['status' => KoifindRequest::STATUS_COMPLETED]);
        $cancelled = $this->makeRequest($user->id, ['status' => KoifindRequest::STATUS_CANCELLED]);

        $this->assertSame([$pending->id], KoifindRequest::pending()->pluck('id')->all());
        $this->assertSame([$pending->id], KoifindRequest::active()->pluck('id')->all());
        $this->assertSame([$completed->id], KoifindRequest::completed()->pluck('id')->all());
        $this->assertSame([$cancelled->id], KoifindRequest::cancelled()->pluck('id')->all());
    }

    public function test_shortlist_can_be_created_for_a_request(): void
    {
        $user = $this->verifiedUser();
        $koifind = $this->makeRequest($user->id);

        $shortlist = KoifindShortlist::create([
            'koifind_request_id' => $koifind->id,
            'user_id' => $user->id,
            'name' => 'Family shortlist',
            'notes' => 'Near school and hospital',
        ]);

        $this->assertDatabaseHas('koifind_shortlists', [
            'id' => $shortlist->id,
            'koifind_request_id' => $koifind->id,
            'user_id' => $user->id,
            'name' => 'Family shortlist',
        ]);
        $this->assertSame('Family shortlist', $koifind->fresh()->shortlists->first()->name);
    }

    public function test_admin_dashboard_shows_koifind_requests(): void
    {
        $admin = $this->makeAdmin();
        $user = $this->verifiedUser();

        $this->makeRequest($user->id, [
            'criteria' => ['title' => 'Admin Visible KoiFind', 'listing_type' => 'rent'],
            'status' => KoifindRequest::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('KoiFind Requests')
            ->assertSee('Admin Visible KoiFind')
            ->assertSee(route('admin.koifind.index'), false);
    }

    public function test_admin_can_browse_and_filter_koifind_requests(): void
    {
        $admin = $this->makeAdmin();
        $alice = $this->verifiedUser(['name' => 'Alice Seeker']);
        $bob = $this->verifiedUser(['name' => 'Bob Seeker']);

        $this->makeRequest($alice->id, [
            'criteria' => ['title' => 'Dhanmondi Family Flat', 'listing_type' => 'rent'],
            'status' => KoifindRequest::STATUS_PENDING,
            'preferred_area' => 'Dhanmondi',
        ]);
        $this->makeRequest($bob->id, [
            'criteria' => ['title' => 'Uttara Office Space', 'listing_type' => 'rent'],
            'status' => KoifindRequest::STATUS_COMPLETED,
            'preferred_area' => 'Uttara',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.koifind.index'))
            ->assertOk()
            ->assertSee('Dhanmondi Family Flat')
            ->assertSee('Uttara Office Space')
            ->assertSee('Alice Seeker')
            ->assertSee('Bob Seeker');

        $this->actingAs($admin)
            ->get(route('admin.koifind.index', ['status' => 'completed']))
            ->assertOk()
            ->assertSee('Uttara Office Space')
            ->assertDontSee('Dhanmondi Family Flat');

        $this->actingAs($admin)
            ->get(route('admin.koifind.index', ['q' => 'Uttara']))
            ->assertOk()
            ->assertSee('Uttara Office Space')
            ->assertDontSee('Dhanmondi Family Flat');
    }

    public function test_admin_can_view_koifind_request_detail(): void
    {
        $admin = $this->makeAdmin();
        $user = $this->verifiedUser(['name' => 'Detail Seeker']);
        $owner = $this->verifiedUser();
        $listing = $this->publishedListing($owner);

        $koifind = $this->makeRequest($user->id, [
            'criteria' => ['title' => 'Detail KoiFind', 'listing_type' => 'rent', 'bedrooms' => 3],
            'notes' => 'Need parking',
        ]);

        KoifindCandidate::create([
            'koifind_request_id' => $koifind->id,
            'listing_id' => $listing->id,
            'description' => 'Lake view flat',
            'price' => 21000,
            'address' => 'Road 7',
            'status' => KoifindCandidate::STATUS_SHORTLISTED,
        ]);

        KoifindShortlist::create([
            'koifind_request_id' => $koifind->id,
            'user_id' => $user->id,
            'name' => 'Top picks',
            'notes' => 'Close to office',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.koifind.show', $koifind))
            ->assertOk()
            ->assertSee('Detail KoiFind')
            ->assertSee('Detail Seeker')
            ->assertSee('Need parking')
            ->assertSee('Lake view flat')
            ->assertSee('Road 7')
            ->assertSee('Top picks')
            ->assertSee('21,000');
    }

    public function test_non_admin_cannot_access_koifind_management(): void
    {
        $user = $this->verifiedUser();
        $koifind = $this->makeRequest($user->id);

        $this->actingAs($user)->get(route('admin.koifind.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.koifind.show', $koifind))->assertForbidden();
    }

    public function test_guest_is_redirected_from_admin_koifind(): void
    {
        $this->get(route('admin.koifind.index'))->assertRedirect(route('login'));
    }
}
