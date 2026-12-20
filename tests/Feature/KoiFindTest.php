<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\KoifindApplication;
use App\Models\KoifindCandidate;
use App\Models\KoifindRequest;
use App\Models\KoifindShortlist;
use App\Models\PropertyType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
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
            ->assertSee('aria-controls="koifind-submenu"', false)
            ->assertSee('koifindOpen', false)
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

    public function test_owner_detail_shows_applications_candidates_and_actions(): void
    {
        $owner = $this->verifiedUser();
        $hunter = $this->verifiedUser(['name' => 'Application Hunter']);
        $listingOwner = $this->verifiedUser();
        $listing = $this->publishedListing($listingOwner);

        $koifind = $this->makeRequest($owner->id, [
            'criteria' => ['title' => 'Owner Detail Job', 'listing_type' => 'rent'],
            'bounty' => null,
            'bounty_negotiable' => true,
        ]);
        $this->makeApplication($koifind, $hunter->id, [
            'offered_bounty' => 2500,
            'completion_date' => '2026-12-30',
            'message' => 'I have a matching flat ready.',
        ]);
        KoifindCandidate::create([
            'koifind_request_id' => $koifind->id,
            'listing_id' => $listing->id,
            'description' => 'Candidate near lake',
            'price' => 18000,
            'address' => 'House 12, Road 5',
        ]);

        $this->actingAs($owner)
            ->get(route('dashboard.koifind.show', $koifind))
            ->assertOk()
            ->assertSee('Owner Detail Job')
            ->assertSee('Application Hunter')
            ->assertSee('I have a matching flat ready.')
            ->assertSee('2,500')
            ->assertSee('2026-12-30')
            ->assertSee('Accept')
            ->assertSee('Reject')
            ->assertSee('Candidate near lake');
    }

    public function test_assigned_owner_detail_shows_bounty_payment_and_message_hunter(): void
    {
        $owner = $this->verifiedUser();
        $agent = $this->verifiedUser(['name' => 'Assigned Hunter']);

        $koifind = $this->makeRequest($owner->id, [
            'bounty' => 2500,
            'status' => KoifindRequest::STATUS_ASSIGNED,
            'agent_id' => $agent->id,
            'assigned_at' => now(),
        ]);

        $this->actingAs($owner)
            ->get(route('dashboard.koifind.show', $koifind))
            ->assertOk()
            ->assertSee('Pay Bounty')
            ->assertSee('Message Hunter')
            ->assertSee('Assigned Hunter')
            ->assertSee('2,500');
    }

    public function test_owner_can_accept_and_reject_applications(): void
    {
        $owner = $this->verifiedUser();
        $hunterA = $this->verifiedUser();
        $hunterB = $this->verifiedUser();
        $other = $this->verifiedUser();

        $koifind = $this->makeRequest($owner->id, [
            'bounty' => null,
            'bounty_negotiable' => true,
        ]);
        $appA = $this->makeApplication($koifind, $hunterA->id, ['offered_bounty' => 2500]);
        $appB = $this->makeApplication($koifind, $hunterB->id, ['offered_bounty' => 3000]);

        $this->actingAs($other)
            ->post(route('dashboard.koifind.applications.accept', [$koifind, $appA]))
            ->assertForbidden();

        $this->actingAs($owner)
            ->post(route('dashboard.koifind.applications.accept', [$koifind, $appA]))
            ->assertRedirect(route('dashboard.koifind.show', $koifind));

        $koifind->refresh();
        $this->assertSame(KoifindRequest::STATUS_ASSIGNED, $koifind->status);
        $this->assertSame($hunterA->id, $koifind->agent_id);
        $this->assertSame('2500.00', $koifind->bounty);
        $this->assertSame(KoifindApplication::STATUS_ACCEPTED, $appA->fresh()->status);
        $this->assertSame(KoifindApplication::STATUS_REJECTED, $appB->fresh()->status);

        $this->actingAs($owner)
            ->from(route('dashboard.koifind.show', $koifind))
            ->post(route('dashboard.koifind.applications.accept', [$koifind, $appB]))
            ->assertRedirect(route('dashboard.koifind.show', $koifind))
            ->assertSessionHasErrors('application');
        $this->assertSame(1, KoifindApplication::accepted()->count());

        $otherJob = $this->makeRequest($owner->id);
        $otherApp = $this->makeApplication($otherJob, $hunterA->id);

        $this->actingAs($other)
            ->post(route('dashboard.koifind.applications.reject', [$otherJob, $otherApp]))
            ->assertForbidden();

        $this->actingAs($owner)
            ->post(route('dashboard.koifind.applications.reject', [$otherJob, $otherApp]))
            ->assertRedirect(route('dashboard.koifind.show', $otherJob));
        $this->assertSame(KoifindApplication::STATUS_REJECTED, $otherApp->fresh()->status);

        $this->actingAs($owner)
            ->from(route('dashboard.koifind.show', $koifind))
            ->post(route('dashboard.koifind.applications.reject', [$koifind, $appA]))
            ->assertSessionHasErrors('application');
        $this->assertSame(KoifindApplication::STATUS_ACCEPTED, $appA->fresh()->status);
    }

    public function test_owner_can_cancel_and_complete_requests(): void
    {
        $owner = $this->verifiedUser();
        $agent = $this->verifiedUser();
        $other = $this->verifiedUser();

        $assigned = $this->makeRequest($owner->id, [
            'status' => KoifindRequest::STATUS_ASSIGNED,
            'agent_id' => $agent->id,
            'assigned_at' => now(),
        ]);

        $this->actingAs($other)
            ->post(route('dashboard.koifind.cancel', $assigned))
            ->assertForbidden();

        $this->actingAs($owner)
            ->post(route('dashboard.koifind.cancel', $assigned))
            ->assertRedirect(route('dashboard.koifind.show', $assigned));
        $this->assertSame(KoifindRequest::STATUS_CANCELLED, $assigned->fresh()->status);
        $this->assertNotNull($assigned->fresh()->cancelled_at);

        $inProgress = $this->makeRequest($owner->id, [
            'status' => KoifindRequest::STATUS_IN_PROGRESS,
            'agent_id' => $agent->id,
            'assigned_at' => now(),
        ]);

        $this->actingAs($other)
            ->post(route('dashboard.koifind.complete', $inProgress))
            ->assertForbidden();

        $this->actingAs($owner)
            ->post(route('dashboard.koifind.complete', $inProgress))
            ->assertRedirect(route('dashboard.koifind.show', $inProgress));
        $this->assertSame(KoifindRequest::STATUS_COMPLETED, $inProgress->fresh()->status);
        $this->assertNotNull($inProgress->fresh()->completed_at);

        $completed = $this->makeRequest($owner->id, [
            'status' => KoifindRequest::STATUS_COMPLETED,
            'completed_at' => now(),
        ]);
        $this->actingAs($owner)
            ->from(route('dashboard.koifind.show', $completed))
            ->post(route('dashboard.koifind.cancel', $completed))
            ->assertSessionHasErrors('status');
        $this->assertSame(KoifindRequest::STATUS_COMPLETED, $completed->fresh()->status);
    }

    public function test_owner_can_message_assigned_hunter_without_listing(): void
    {
        $owner = $this->verifiedUser();
        $agent = $this->verifiedUser(['name' => 'Assigned Hunter']);
        $other = $this->verifiedUser();

        $koifind = $this->makeRequest($owner->id, [
            'status' => KoifindRequest::STATUS_ASSIGNED,
            'agent_id' => $agent->id,
            'assigned_at' => now(),
        ]);

        $this->actingAs($other)
            ->post(route('dashboard.koifind.contact-hunter', $koifind), ['body' => 'Hi'])
            ->assertForbidden();

        $this->actingAs($owner)
            ->from(route('dashboard.koifind.show', $koifind))
            ->post(route('dashboard.koifind.contact-hunter', $koifind), ['body' => ''])
            ->assertSessionHasErrors('body');

        $response = $this->actingAs($owner)
            ->post(route('dashboard.koifind.contact-hunter', $koifind), [
                'body' => 'Can you share more details about this flat?',
            ]);

        $conversation = Conversation::firstOrFail();
        $response->assertRedirect(route('dashboard.messages.show', $conversation));

        $this->assertNull($conversation->listing_id);
        $this->assertContains($owner->id, [$conversation->participant_one_id, $conversation->participant_two_id]);
        $this->assertContains($agent->id, [$conversation->participant_one_id, $conversation->participant_two_id]);
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $owner->id,
            'body' => 'Can you share more details about this flat?',
        ]);

        $this->actingAs($owner)->get(route('dashboard.messages.show', $conversation))->assertOk();
        $this->actingAs($owner)
            ->post(route('dashboard.messages.store', $conversation), ['body' => 'Following up.'])
            ->assertRedirect(route('dashboard.messages.show', $conversation));
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $owner->id,
            'body' => 'Following up.',
        ]);
    }

    public function test_contact_hunter_uses_candidate_listing_and_requires_agent(): void
    {
        $owner = $this->verifiedUser();
        $agent = $this->verifiedUser();
        $listingOwner = $this->verifiedUser();
        $listing = $this->publishedListing($listingOwner);

        $pending = $this->makeRequest($owner->id);
        $this->actingAs($owner)
            ->from(route('dashboard.koifind.show', $pending))
            ->post(route('dashboard.koifind.contact-hunter', $pending), ['body' => 'Hello'])
            ->assertSessionHasErrors('agent');

        $assigned = $this->makeRequest($owner->id, [
            'status' => KoifindRequest::STATUS_ASSIGNED,
            'agent_id' => $agent->id,
            'assigned_at' => now(),
        ]);
        $candidate = KoifindCandidate::create([
            'koifind_request_id' => $assigned->id,
            'listing_id' => $listing->id,
            'description' => 'Candidate listing',
        ]);

        $this->actingAs($owner)
            ->post(route('dashboard.koifind.contact-hunter', $assigned), [
                'body' => 'Is this listing still available?',
                'candidate_id' => $candidate->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('conversations', [
            'listing_id' => $listing->id,
            'last_message_at' => now()->toDateTimeString(),
        ]);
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

    public function test_admin_index_shows_bounty_and_applications_count_and_show_displays_workflow_data(): void
    {
        $admin = $this->makeAdminWithPermission('manage koifind requests');
        $seeker = $this->verifiedUser(['name' => 'Workflow Seeker']);
        $hunterOne = $this->verifiedUser(['name' => 'Hunter One']);
        $hunterTwo = $this->verifiedUser(['name' => 'Hunter Two']);
        $listingOwner = $this->verifiedUser();
        $listing = $this->publishedListing($listingOwner);

        $koifind = $this->makeRequest($seeker->id, [
            'status' => KoifindRequest::STATUS_PENDING,
            'bounty' => 1500,
            'bounty_negotiable' => false,
            'criteria' => ['title' => 'Admin Workflow Job', 'listing_type' => 'rent'],
        ]);

        KoifindApplication::create([
            'koifind_request_id' => $koifind->id,
            'user_id' => $hunterOne->id,
            'message' => 'I can find a great flat.',
            'offered_bounty' => 2000,
            'completion_date' => '2026-12-25',
            'status' => KoifindApplication::STATUS_PENDING,
        ]);
        KoifindApplication::create([
            'koifind_request_id' => $koifind->id,
            'user_id' => $hunterTwo->id,
            'message' => 'Another pitch.',
            'offered_bounty' => null,
            'completion_date' => '2026-12-28',
            'status' => KoifindApplication::STATUS_PENDING,
        ]);
        KoifindCandidate::create([
            'koifind_request_id' => $koifind->id,
            'listing_id' => $listing->id,
            'description' => 'Admin candidate listing',
        ]);
        KoifindShortlist::create([
            'koifind_request_id' => $koifind->id,
            'user_id' => $seeker->id,
            'name' => 'Admin shortlist',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.koifind.index'))
            ->assertOk()
            ->assertSee('Admin Workflow Job')
            ->assertSee('Bounty')
            ->assertSee('1,500')
            ->assertSee('Applications')
            ->assertSee('2');

        $this->actingAs($admin)
            ->get(route('admin.koifind.show', $koifind))
            ->assertOk()
            ->assertSee('Applications / Offers')
            ->assertSee('Hunter One')
            ->assertSee('I can find a great flat.')
            ->assertSee('2,000')
            ->assertSee('25 Dec 2026')
            ->assertSee('Admin candidate listing')
            ->assertSee('Unpaid')
            ->assertSee('Assign Hunter')
            ->assertSee('Update Status')
            ->assertSee('Update Bounty')
            ->assertSee('Delete Request');
    }

    public function test_admin_can_accept_and_reject_pending_applications(): void
    {
        $admin = $this->makeAdminWithPermission('manage koifind requests');
        $seeker = $this->verifiedUser();
        $hunterOne = $this->verifiedUser(['name' => 'Accept Hunter']);
        $hunterTwo = $this->verifiedUser(['name' => 'Reject Hunter']);

        $negotiableJob = $this->makeRequest($seeker->id, [
            'status' => KoifindRequest::STATUS_PENDING,
            'bounty' => null,
            'bounty_negotiable' => true,
        ]);

        $acceptedApplication = KoifindApplication::create([
            'koifind_request_id' => $negotiableJob->id,
            'user_id' => $hunterOne->id,
            'message' => 'Accept me',
            'offered_bounty' => 2000,
            'completion_date' => '2026-12-25',
            'status' => KoifindApplication::STATUS_PENDING,
        ]);
        $otherApplication = KoifindApplication::create([
            'koifind_request_id' => $negotiableJob->id,
            'user_id' => $hunterTwo->id,
            'message' => 'Not me',
            'offered_bounty' => 1800,
            'completion_date' => '2026-12-26',
            'status' => KoifindApplication::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.koifind.applications.accept', [$negotiableJob, $acceptedApplication]))
            ->assertRedirect(route('admin.koifind.show', $negotiableJob))
            ->assertSessionHas('success');

        $negotiableJob->refresh();
        $this->assertSame(KoifindRequest::STATUS_ASSIGNED, $negotiableJob->status);
        $this->assertSame($hunterOne->id, $negotiableJob->agent_id);
        $this->assertSame(2000.0, (float) $negotiableJob->bounty);
        $this->assertSame(KoifindApplication::STATUS_ACCEPTED, $acceptedApplication->fresh()->status);
        $this->assertSame(KoifindApplication::STATUS_REJECTED, $otherApplication->fresh()->status);

        $rejectJob = $this->makeRequest($seeker->id, [
            'status' => KoifindRequest::STATUS_PENDING,
            'bounty' => 1500,
        ]);
        $pendingApplication = KoifindApplication::create([
            'koifind_request_id' => $rejectJob->id,
            'user_id' => $hunterTwo->id,
            'message' => 'Reject me',
            'completion_date' => '2026-12-25',
            'status' => KoifindApplication::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.koifind.applications.reject', [$rejectJob, $pendingApplication]))
            ->assertRedirect(route('admin.koifind.show', $rejectJob))
            ->assertSessionHas('success');

        $this->assertSame(KoifindApplication::STATUS_REJECTED, $pendingApplication->fresh()->status);
        $this->assertSame(KoifindRequest::STATUS_PENDING, $rejectJob->fresh()->status);
    }

    public function test_admin_application_actions_enforce_permissions_ownership_and_state(): void
    {
        $adminWithoutPermission = $this->makeAdmin();
        $admin = $this->makeAdmin();
        $admin->givePermissionTo(Permission::firstOrCreate(['name' => 'manage koifind requests', 'guard_name' => 'web']));
        $nonAdmin = $this->verifiedUser();
        $seeker = $this->verifiedUser();
        $hunter = $this->verifiedUser();
        $otherSeeker = $this->verifiedUser();

        $job = $this->makeRequest($seeker->id, ['status' => KoifindRequest::STATUS_PENDING, 'bounty' => 1500]);
        $otherJob = $this->makeRequest($otherSeeker->id, ['status' => KoifindRequest::STATUS_PENDING, 'bounty' => 1500]);

        $application = KoifindApplication::create([
            'koifind_request_id' => $job->id,
            'user_id' => $hunter->id,
            'completion_date' => '2026-12-25',
            'status' => KoifindApplication::STATUS_PENDING,
        ]);
        $foreignApplication = KoifindApplication::create([
            'koifind_request_id' => $otherJob->id,
            'user_id' => $hunter->id,
            'completion_date' => '2026-12-25',
            'status' => KoifindApplication::STATUS_PENDING,
        ]);

        $this->actingAs($adminWithoutPermission)
            ->post(route('admin.koifind.applications.accept', [$job, $application]))
            ->assertForbidden();
        $this->actingAs($adminWithoutPermission)
            ->post(route('admin.koifind.applications.reject', [$job, $application]))
            ->assertForbidden();
        $this->actingAs($nonAdmin)
            ->post(route('admin.koifind.applications.accept', [$job, $application]))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('admin.koifind.applications.accept', [$job, $foreignApplication]))
            ->assertNotFound();

        $acceptedApplication = KoifindApplication::create([
            'koifind_request_id' => $job->id,
            'user_id' => $this->verifiedUser()->id,
            'completion_date' => '2026-12-25',
            'status' => KoifindApplication::STATUS_ACCEPTED,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.koifind.show', $job))
            ->post(route('admin.koifind.applications.accept', [$job, $acceptedApplication]))
            ->assertSessionHasErrors('application');

        $this->actingAs($admin)
            ->from(route('admin.koifind.show', $job))
            ->post(route('admin.koifind.applications.reject', [$job, $acceptedApplication]))
            ->assertSessionHasErrors('application');

        $this->assertSame(KoifindApplication::STATUS_PENDING, $application->fresh()->status);
    }

    public function test_admin_can_assign_applicant_or_agent_role_user(): void
    {
        $admin = $this->makeAdminWithPermission('assign agents');
        $seeker = $this->verifiedUser();
        $hunterOne = $this->verifiedUser(['name' => 'Applicant Hunter']);
        $hunterTwo = $this->verifiedUser(['name' => 'Other Hunter']);

        $applicantJob = $this->makeRequest($seeker->id, [
            'status' => KoifindRequest::STATUS_PENDING,
            'bounty' => null,
            'bounty_negotiable' => true,
        ]);

        $application = KoifindApplication::create([
            'koifind_request_id' => $applicantJob->id,
            'user_id' => $hunterOne->id,
            'offered_bounty' => 2500,
            'completion_date' => '2026-12-25',
            'status' => KoifindApplication::STATUS_PENDING,
        ]);
        $otherApplication = KoifindApplication::create([
            'koifind_request_id' => $applicantJob->id,
            'user_id' => $hunterTwo->id,
            'offered_bounty' => 2200,
            'completion_date' => '2026-12-26',
            'status' => KoifindApplication::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.koifind.assign', $applicantJob), [
                'agent_id' => $hunterOne->id,
                'application_id' => $application->id,
            ])
            ->assertRedirect(route('admin.koifind.show', $applicantJob))
            ->assertSessionHas('success');

        $applicantJob->refresh();
        $this->assertSame(KoifindRequest::STATUS_ASSIGNED, $applicantJob->status);
        $this->assertSame($hunterOne->id, $applicantJob->agent_id);
        $this->assertSame(2500.0, (float) $applicantJob->bounty);
        $this->assertSame(KoifindApplication::STATUS_ACCEPTED, $application->fresh()->status);
        $this->assertSame(KoifindApplication::STATUS_REJECTED, $otherApplication->fresh()->status);

        $role = Role::firstOrCreate(['name' => 'Agent', 'guard_name' => 'web'], ['slug' => 'agent']);
        $agentUser = $this->verifiedUser(['name' => 'Agent Role User']);
        $agentUser->assignRole($role);

        $agentJob = $this->makeRequest($seeker->id, [
            'status' => KoifindRequest::STATUS_PENDING,
            'bounty' => 1500,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.koifind.assign', $agentJob), ['agent_id' => $agentUser->id])
            ->assertRedirect(route('admin.koifind.show', $agentJob))
            ->assertSessionHas('success');

        $agentJob->refresh();
        $this->assertSame(KoifindRequest::STATUS_ASSIGNED, $agentJob->status);
        $this->assertSame($agentUser->id, $agentJob->agent_id);
        $this->assertSame(0, $agentJob->applications()->where('status', KoifindApplication::STATUS_ACCEPTED)->count());
    }

    public function test_admin_assign_validates_mismatch_owner_status_and_permission(): void
    {
        $adminWithManageOnly = $this->makeAdmin();
        $adminWithManageOnly->givePermissionTo(Permission::firstOrCreate(['name' => 'manage koifind requests', 'guard_name' => 'web']));
        $admin = $this->makeAdmin();
        $admin->givePermissionTo(Permission::firstOrCreate(['name' => 'assign agents', 'guard_name' => 'web']));
        $nonAdmin = $this->verifiedUser();
        $seeker = $this->verifiedUser();
        $hunter = $this->verifiedUser();
        $otherHunter = $this->verifiedUser();

        $job = $this->makeRequest($seeker->id, ['status' => KoifindRequest::STATUS_PENDING, 'bounty' => 1500]);
        $otherJob = $this->makeRequest($seeker->id, ['status' => KoifindRequest::STATUS_PENDING, 'bounty' => 1500]);

        $application = KoifindApplication::create([
            'koifind_request_id' => $job->id,
            'user_id' => $hunter->id,
            'completion_date' => '2026-12-25',
            'status' => KoifindApplication::STATUS_PENDING,
        ]);
        $foreignApplication = KoifindApplication::create([
            'koifind_request_id' => $otherJob->id,
            'user_id' => $hunter->id,
            'completion_date' => '2026-12-25',
            'status' => KoifindApplication::STATUS_PENDING,
        ]);

        $this->actingAs($adminWithManageOnly)
            ->post(route('admin.koifind.assign', $job), ['agent_id' => $hunter->id])
            ->assertForbidden();
        $this->actingAs($nonAdmin)
            ->post(route('admin.koifind.assign', $job), ['agent_id' => $hunter->id])
            ->assertForbidden();

        $this->actingAs($admin)
            ->from(route('admin.koifind.show', $job))
            ->post(route('admin.koifind.assign', $job), [
                'agent_id' => $otherHunter->id,
                'application_id' => $application->id,
            ])
            ->assertSessionHasErrors('application_id');

        $this->actingAs($admin)
            ->from(route('admin.koifind.show', $job))
            ->post(route('admin.koifind.assign', $job), [
                'agent_id' => $hunter->id,
                'application_id' => $foreignApplication->id,
            ])
            ->assertSessionHasErrors('application_id');

        $this->actingAs($admin)
            ->from(route('admin.koifind.show', $job))
            ->post(route('admin.koifind.assign', $job), ['agent_id' => $seeker->id])
            ->assertSessionHasErrors('agent_id');

        $this->actingAs($admin)
            ->from(route('admin.koifind.show', $job))
            ->post(route('admin.koifind.assign', $job), ['agent_id' => 999999])
            ->assertSessionHasErrors('agent_id');

        $completedJob = $this->makeRequest($seeker->id, [
            'status' => KoifindRequest::STATUS_COMPLETED,
            'completed_at' => now(),
            'bounty' => 1500,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.koifind.show', $completedJob))
            ->post(route('admin.koifind.assign', $completedJob), ['agent_id' => $hunter->id])
            ->assertSessionHasErrors('agent_id');

        $cancelledJob = $this->makeRequest($seeker->id, [
            'status' => KoifindRequest::STATUS_CANCELLED,
            'cancelled_at' => now(),
            'bounty' => 1500,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.koifind.show', $cancelledJob))
            ->post(route('admin.koifind.assign', $cancelledJob), ['agent_id' => $hunter->id])
            ->assertSessionHasErrors('agent_id');

        $this->assertSame(KoifindRequest::STATUS_PENDING, $job->fresh()->status);
        $this->assertNull($job->fresh()->agent_id);
    }

    public function test_admin_can_update_request_status_with_workflow_side_effects(): void
    {
        $admin = $this->makeAdminWithPermission('manage koifind requests');
        $seeker = $this->verifiedUser();
        $agent = $this->verifiedUser();
        $otherHunter = $this->verifiedUser();

        $job = $this->makeRequest($seeker->id, [
            'status' => KoifindRequest::STATUS_ASSIGNED,
            'agent_id' => $agent->id,
            'assigned_at' => now()->subDay(),
            'bounty' => 1500,
        ]);
        $accepted = KoifindApplication::create([
            'koifind_request_id' => $job->id,
            'user_id' => $agent->id,
            'completion_date' => '2026-12-25',
            'status' => KoifindApplication::STATUS_ACCEPTED,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.koifind.status', $job), ['status' => KoifindRequest::STATUS_PENDING])
            ->assertRedirect(route('admin.koifind.show', $job))
            ->assertSessionHas('success');

        $job->refresh();
        $this->assertSame(KoifindRequest::STATUS_PENDING, $job->status);
        $this->assertNull($job->agent_id);
        $this->assertNull($job->assigned_at);
        $this->assertNull($job->completed_at);
        $this->assertNull($job->cancelled_at);
        $this->assertSame(KoifindApplication::STATUS_PENDING, $accepted->fresh()->status);

        $completeJob = $this->makeRequest($seeker->id, [
            'status' => KoifindRequest::STATUS_IN_PROGRESS,
            'agent_id' => $agent->id,
            'assigned_at' => now()->subDay(),
            'bounty' => 1500,
        ]);
        $acceptedApp = KoifindApplication::create([
            'koifind_request_id' => $completeJob->id,
            'user_id' => $agent->id,
            'completion_date' => '2026-12-25',
            'status' => KoifindApplication::STATUS_ACCEPTED,
        ]);
        $pendingApp = KoifindApplication::create([
            'koifind_request_id' => $completeJob->id,
            'user_id' => $otherHunter->id,
            'completion_date' => '2026-12-25',
            'status' => KoifindApplication::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.koifind.status', $completeJob), ['status' => KoifindRequest::STATUS_COMPLETED])
            ->assertRedirect(route('admin.koifind.show', $completeJob))
            ->assertSessionHas('success');

        $completeJob->refresh();
        $this->assertSame(KoifindRequest::STATUS_COMPLETED, $completeJob->status);
        $this->assertNotNull($completeJob->completed_at);
        $this->assertSame(KoifindApplication::STATUS_ACCEPTED, $acceptedApp->fresh()->status);
        $this->assertSame(KoifindApplication::STATUS_REJECTED, $pendingApp->fresh()->status);

        $inProgressJob = $this->makeRequest($seeker->id, [
            'status' => KoifindRequest::STATUS_ASSIGNED,
            'agent_id' => $agent->id,
            'assigned_at' => now()->subDay(),
            'bounty' => 1500,
        ]);
        $agentPending = KoifindApplication::create([
            'koifind_request_id' => $inProgressJob->id,
            'user_id' => $agent->id,
            'completion_date' => '2026-12-25',
            'status' => KoifindApplication::STATUS_PENDING,
        ]);
        $otherPending = KoifindApplication::create([
            'koifind_request_id' => $inProgressJob->id,
            'user_id' => $otherHunter->id,
            'completion_date' => '2026-12-25',
            'status' => KoifindApplication::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.koifind.status', $inProgressJob), ['status' => KoifindRequest::STATUS_IN_PROGRESS])
            ->assertRedirect(route('admin.koifind.show', $inProgressJob))
            ->assertSessionHas('success');

        $this->assertSame(KoifindRequest::STATUS_IN_PROGRESS, $inProgressJob->fresh()->status);
        $this->assertSame(KoifindApplication::STATUS_ACCEPTED, $agentPending->fresh()->status);
        $this->assertSame(KoifindApplication::STATUS_REJECTED, $otherPending->fresh()->status);
    }

    public function test_admin_status_update_validates_agent_invalid_status_and_permission(): void
    {
        $adminWithoutPermission = $this->makeAdmin();
        $admin = $this->makeAdmin();
        $admin->givePermissionTo(Permission::firstOrCreate(['name' => 'manage koifind requests', 'guard_name' => 'web']));
        $nonAdmin = $this->verifiedUser();
        $seeker = $this->verifiedUser();

        $job = $this->makeRequest($seeker->id, ['status' => KoifindRequest::STATUS_PENDING, 'bounty' => 1500]);

        $this->actingAs($adminWithoutPermission)
            ->patch(route('admin.koifind.status', $job), ['status' => KoifindRequest::STATUS_COMPLETED])
            ->assertForbidden();
        $this->actingAs($nonAdmin)
            ->patch(route('admin.koifind.status', $job), ['status' => KoifindRequest::STATUS_COMPLETED])
            ->assertForbidden();

        $this->actingAs($admin)
            ->from(route('admin.koifind.show', $job))
            ->patch(route('admin.koifind.status', $job), ['status' => KoifindRequest::STATUS_ASSIGNED])
            ->assertSessionHasErrors('status');

        $this->actingAs($admin)
            ->from(route('admin.koifind.show', $job))
            ->patch(route('admin.koifind.status', $job), ['status' => 'bogus'])
            ->assertSessionHasErrors('status');

        $this->assertSame(KoifindRequest::STATUS_PENDING, $job->fresh()->status);
    }

    public function test_admin_can_update_bounty_with_negotiable_and_fixed_bounds(): void
    {
        $admin = $this->makeAdmin();
        $admin->givePermissionTo(Permission::firstOrCreate(['name' => 'manage koifind requests', 'guard_name' => 'web']));
        $seeker = $this->verifiedUser();

        $fixedJob = $this->makeRequest($seeker->id, [
            'status' => KoifindRequest::STATUS_PENDING,
            'bounty' => 1500,
            'bounty_negotiable' => false,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.koifind.bounty', $fixedJob), ['bounty' => 1500])
            ->assertRedirect(route('admin.koifind.show', $fixedJob))
            ->assertSessionHas('success');
        $this->assertSame(1500.0, (float) $fixedJob->fresh()->bounty);

        $this->actingAs($admin)
            ->from(route('admin.koifind.show', $fixedJob))
            ->patch(route('admin.koifind.bounty', $fixedJob), ['bounty' => 500])
            ->assertSessionHasErrors('bounty');
        $this->actingAs($admin)
            ->from(route('admin.koifind.show', $fixedJob))
            ->patch(route('admin.koifind.bounty', $fixedJob), ['bounty' => 1000001])
            ->assertSessionHasErrors('bounty');
        $this->actingAs($admin)
            ->from(route('admin.koifind.show', $fixedJob))
            ->patch(route('admin.koifind.bounty', $fixedJob), [])
            ->assertSessionHasErrors('bounty');

        $negotiableJob = $this->makeRequest($seeker->id, [
            'status' => KoifindRequest::STATUS_PENDING,
            'bounty' => null,
            'bounty_negotiable' => true,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.koifind.bounty', $negotiableJob), ['bounty' => 10000])
            ->assertRedirect(route('admin.koifind.show', $negotiableJob))
            ->assertSessionHas('success');
        $this->assertSame(10000.0, (float) $negotiableJob->fresh()->bounty);

        $this->actingAs($admin)
            ->from(route('admin.koifind.show', $negotiableJob))
            ->patch(route('admin.koifind.bounty', $negotiableJob), ['bounty' => 10001])
            ->assertSessionHasErrors('bounty');
        $this->actingAs($admin)
            ->from(route('admin.koifind.show', $negotiableJob))
            ->patch(route('admin.koifind.bounty', $negotiableJob), ['bounty' => 599])
            ->assertSessionHasErrors('bounty');

        $adminWithoutPermission = $this->makeAdmin();
        $nonAdmin = $this->verifiedUser();

        $this->actingAs($adminWithoutPermission)
            ->patch(route('admin.koifind.bounty', $fixedJob), ['bounty' => 2000])
            ->assertForbidden();
        $this->actingAs($nonAdmin)
            ->patch(route('admin.koifind.bounty', $fixedJob), ['bounty' => 2000])
            ->assertForbidden();
        $this->assertSame(1500.0, (float) $fixedJob->fresh()->bounty);
    }

    public function test_admin_can_delete_request_with_related_records(): void
    {
        $admin = $this->makeAdmin();
        $admin->givePermissionTo(Permission::firstOrCreate(['name' => 'manage koifind requests', 'guard_name' => 'web']));
        $seeker = $this->verifiedUser();
        $hunter = $this->verifiedUser();
        $listingOwner = $this->verifiedUser();
        $listing = $this->publishedListing($listingOwner);

        $job = $this->makeRequest($seeker->id, ['status' => KoifindRequest::STATUS_PENDING, 'bounty' => 1500]);

        $application = KoifindApplication::create([
            'koifind_request_id' => $job->id,
            'user_id' => $hunter->id,
            'completion_date' => '2026-12-25',
            'status' => KoifindApplication::STATUS_PENDING,
        ]);
        $candidate = KoifindCandidate::create([
            'koifind_request_id' => $job->id,
            'listing_id' => $listing->id,
            'description' => 'Delete candidate',
        ]);
        $shortlist = KoifindShortlist::create([
            'koifind_request_id' => $job->id,
            'user_id' => $seeker->id,
            'name' => 'Delete shortlist',
        ]);

        $adminWithoutPermission = $this->makeAdmin();
        $nonAdmin = $this->verifiedUser();

        $this->actingAs($adminWithoutPermission)
            ->delete(route('admin.koifind.destroy', $job))
            ->assertForbidden();
        $this->actingAs($nonAdmin)
            ->delete(route('admin.koifind.destroy', $job))
            ->assertForbidden();
        $this->assertDatabaseHas('koifind_requests', ['id' => $job->id]);

        $this->actingAs($admin)
            ->delete(route('admin.koifind.destroy', $job))
            ->assertRedirect(route('admin.koifind.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('koifind_requests', ['id' => $job->id]);
        $this->assertDatabaseMissing('koifind_applications', ['id' => $application->id]);
        $this->assertDatabaseMissing('koifind_candidates', ['id' => $candidate->id]);
        $this->assertDatabaseMissing('koifind_shortlists', ['id' => $shortlist->id]);
    }
}
