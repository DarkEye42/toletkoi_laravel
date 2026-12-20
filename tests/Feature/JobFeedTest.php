<?php

namespace Tests\Feature;

use App\Models\ContactUnlock;
use App\Models\Conversation;
use App\Models\KoifindApplication;
use App\Models\KoifindCandidate;
use App\Models\KoifindRequest;
use App\Models\PaymentTransaction;
use App\Models\RevenueEntry;
use App\Services\CreditService;
use App\Services\KoifindWorkflowService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\CreatesDashboardFixtures;
use Tests\TestCase;

class JobFeedTest extends TestCase
{
    use CreatesDashboardFixtures, RefreshDatabase;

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
            'bounty' => 1500,
            'bounty_negotiable' => false,
        ], $overrides));
    }

    private function makeApplication(KoifindRequest $request, int $userId, array $overrides = []): KoifindApplication
    {
        return KoifindApplication::create(array_merge([
            'koifind_request_id' => $request->id,
            'user_id' => $userId,
            'message' => 'I can find this flat.',
            'offered_bounty' => null,
            'completion_date' => now()->addDays(7)->toDateString(),
            'status' => KoifindApplication::STATUS_PENDING,
        ], $overrides));
    }

    public function test_koifind_request_supports_bounty_application_fields_and_job_url(): void
    {
        $user = $this->verifiedUser();
        $hunter = $this->verifiedUser();
        $request = $this->makeRequest($user->id);

        $this->assertSame('1500.00', $request->bounty);
        $this->assertFalse($request->bounty_negotiable);
        $this->assertSame(Str::slug($request->title), $request->slug);
        $this->assertSame(
            route('jobs.show', ['slug' => $request->slug, 'koifindRequest' => $request->id]),
            $request->getUrl()
        );

        $application = $this->makeApplication($request, $hunter->id, [
            'offered_bounty' => 2200,
            'completion_date' => '2026-12-31',
        ]);

        $this->assertCount(1, $request->fresh()->applications);
        $this->assertSame('2200.00', $application->offered_bounty);
        $this->assertSame('2026-12-31', $application->completion_date->toDateString());
        $this->assertSame(KoifindApplication::STATUS_PENDING, $application->status);
    }

    public function test_koifind_request_title_falls_back_to_bedrooms_and_type(): void
    {
        $user = $this->verifiedUser();

        $request = $this->makeRequest($user->id, [
            'criteria' => ['bedrooms' => 3, 'listing_type' => 'family'],
        ]);

        $this->assertSame('3 Room For Family', $request->title);

        $request->criteria = ['title' => '', 'bedrooms' => 2, 'listing_type' => 'rent'];
        $request->save();
        $this->assertSame('2 Room For Rent', $request->fresh()->title);

        $request->criteria = [];
        $request->save();
        $this->assertSame('KoiFind Request', $request->fresh()->title);

        $request->criteria = ['title' => 'Explicit Title', 'bedrooms' => 2];
        $request->save();
        $this->assertSame('Explicit Title', $request->fresh()->title);
    }

    public function test_koifind_request_bounty_negotiable_defaults_to_false(): void
    {
        $user = $this->verifiedUser();
        $request = KoifindRequest::create([
            'user_id' => $user->id,
            'status' => KoifindRequest::STATUS_PENDING,
            'criteria' => ['title' => 'Default bounty flags'],
        ]);

        $this->assertFalse($request->fresh()->bounty_negotiable);
    }

    public function test_application_status_scopes_and_unique_user_per_request(): void
    {
        $owner = $this->verifiedUser();
        $hunterA = $this->verifiedUser();
        $hunterB = $this->verifiedUser();
        $request = $this->makeRequest($owner->id);

        $pending = $this->makeApplication($request, $hunterA->id);
        $accepted = $this->makeApplication($request, $hunterB->id, [
            'status' => KoifindApplication::STATUS_ACCEPTED,
        ]);

        $this->assertSame([$pending->id], KoifindApplication::pending()->pluck('id')->all());
        $this->assertSame([$accepted->id], KoifindApplication::accepted()->pluck('id')->all());
        $this->assertSame([], KoifindApplication::rejected()->pluck('id')->all());

        $this->expectException(QueryException::class);
        $this->makeApplication($request, $hunterA->id);
    }

    public function test_accepting_application_assigns_agent_rejects_others_and_agrees_negotiable_bounty(): void
    {
        $service = app(KoifindWorkflowService::class);
        $owner = $this->verifiedUser();
        $hunterA = $this->verifiedUser();
        $hunterB = $this->verifiedUser();

        $request = $this->makeRequest($owner->id, [
            'bounty' => null,
            'bounty_negotiable' => true,
        ]);

        $appA = $this->makeApplication($request, $hunterA->id, ['offered_bounty' => 2500]);
        $appB = $this->makeApplication($request, $hunterB->id, ['offered_bounty' => 3000]);

        $service->acceptApplication($request, $appA);
        $request->refresh();

        $this->assertSame(KoifindRequest::STATUS_ASSIGNED, $request->status);
        $this->assertSame($hunterA->id, $request->agent_id);
        $this->assertNotNull($request->assigned_at);
        $this->assertSame('2500.00', $request->bounty);
        $this->assertSame(KoifindApplication::STATUS_ACCEPTED, $appA->fresh()->status);
        $this->assertSame(KoifindApplication::STATUS_REJECTED, $appB->fresh()->status);

        try {
            $service->acceptApplication($request->fresh(), $appB->fresh());
            $this->fail('Expected accepting a second application to fail.');
        } catch (ValidationException) {
        }

        $this->assertSame(1, KoifindApplication::accepted()->count());
    }

    public function test_fixed_bounty_request_accept_keeps_bounty(): void
    {
        $service = app(KoifindWorkflowService::class);
        $owner = $this->verifiedUser();
        $hunter = $this->verifiedUser();
        $request = $this->makeRequest($owner->id);
        $application = $this->makeApplication($request, $hunter->id, ['offered_bounty' => 2500]);

        $service->acceptApplication($request, $application);

        $this->assertSame('1500.00', $request->fresh()->bounty);
    }

    public function test_reject_application_and_accepted_application_cannot_be_rejected(): void
    {
        $service = app(KoifindWorkflowService::class);
        $owner = $this->verifiedUser();
        $hunter = $this->verifiedUser();
        $request = $this->makeRequest($owner->id);
        $pending = $this->makeApplication($request, $hunter->id);

        $service->rejectApplication($pending);
        $this->assertSame(KoifindApplication::STATUS_REJECTED, $pending->fresh()->status);

        $hunterB = $this->verifiedUser();
        $accepted = $this->makeApplication($request, $hunterB->id, [
            'status' => KoifindApplication::STATUS_ACCEPTED,
        ]);

        try {
            $service->rejectApplication($accepted);
            $this->fail('Expected rejecting an accepted application to fail.');
        } catch (ValidationException) {
        }

        $this->assertSame(KoifindApplication::STATUS_ACCEPTED, $accepted->fresh()->status);
    }

    public function test_assign_agent_supports_application_and_reassignment(): void
    {
        $service = app(KoifindWorkflowService::class);
        $owner = $this->verifiedUser();
        $agentA = $this->verifiedUser();
        $agentB = $this->verifiedUser();
        $agentC = $this->verifiedUser();

        $request = $this->makeRequest($owner->id, [
            'bounty' => null,
            'bounty_negotiable' => true,
        ]);
        $appA = $this->makeApplication($request, $agentA->id, ['offered_bounty' => 2000]);
        $appB = $this->makeApplication($request, $agentB->id, ['offered_bounty' => 2200]);

        $service->assignAgent($request, $agentA, $appA);
        $request->refresh();

        $this->assertSame($agentA->id, $request->agent_id);
        $this->assertSame(KoifindRequest::STATUS_ASSIGNED, $request->status);
        $this->assertSame('2000.00', $request->bounty);
        $this->assertSame(KoifindApplication::STATUS_ACCEPTED, $appA->fresh()->status);
        $this->assertSame(KoifindApplication::STATUS_REJECTED, $appB->fresh()->status);

        $appC = $this->makeApplication($request, $agentC->id, ['offered_bounty' => 2800]);
        $service->assignAgent($request->fresh(), $agentC, $appC);
        $request->refresh();

        $this->assertSame($agentC->id, $request->agent_id);
        $this->assertSame('2800.00', $request->bounty);
        $this->assertSame(KoifindApplication::STATUS_REJECTED, $appA->fresh()->status);
        $this->assertSame(KoifindApplication::STATUS_ACCEPTED, $appC->fresh()->status);
        $this->assertSame(1, KoifindApplication::accepted()->count());
    }

    public function test_assign_agent_without_application_and_validation_failures(): void
    {
        $service = app(KoifindWorkflowService::class);
        $owner = $this->verifiedUser();
        $agentA = $this->verifiedUser();
        $agentB = $this->verifiedUser();
        $request = $this->makeRequest($owner->id);
        $appB = $this->makeApplication($request, $agentB->id);

        try {
            $service->assignAgent($request, $agentA, $appB);
            $this->fail('Expected mismatched application assignment to fail.');
        } catch (ValidationException) {
        }

        try {
            $service->assignAgent($request, $owner);
            $this->fail('Expected assigning the owner to fail.');
        } catch (ValidationException) {
        }

        $service->assignAgent($request, $agentA);
        $this->assertSame($agentA->id, $request->fresh()->agent_id);
        $this->assertSame(KoifindRequest::STATUS_ASSIGNED, $request->fresh()->status);

        $completed = $this->makeRequest($owner->id, ['status' => KoifindRequest::STATUS_COMPLETED]);
        try {
            $service->assignAgent($completed, $agentA);
            $this->fail('Expected assigning a completed request to fail.');
        } catch (ValidationException) {
        }
    }

    public function test_cancel_and_complete_retain_history_and_reject_pending_applications(): void
    {
        $service = app(KoifindWorkflowService::class);
        $owner = $this->verifiedUser();
        $agent = $this->verifiedUser();
        $pendingHunter = $this->verifiedUser();

        $request = $this->makeRequest($owner->id);
        $accepted = $this->makeApplication($request, $agent->id, [
            'status' => KoifindApplication::STATUS_ACCEPTED,
        ]);
        $pending = $this->makeApplication($request, $pendingHunter->id);
        $request->update([
            'agent_id' => $agent->id,
            'status' => KoifindRequest::STATUS_ASSIGNED,
            'assigned_at' => now(),
        ]);

        $service->cancel($request->fresh());
        $request->refresh();

        $this->assertSame(KoifindRequest::STATUS_CANCELLED, $request->status);
        $this->assertNotNull($request->cancelled_at);
        $this->assertSame($agent->id, $request->agent_id);
        $this->assertSame(KoifindApplication::STATUS_ACCEPTED, $accepted->fresh()->status);
        $this->assertSame(KoifindApplication::STATUS_REJECTED, $pending->fresh()->status);

        $request2 = $this->makeRequest($owner->id);
        $accepted2 = $this->makeApplication($request2, $agent->id, [
            'status' => KoifindApplication::STATUS_ACCEPTED,
        ]);
        $pending2 = $this->makeApplication($request2, $pendingHunter->id);
        $request2->update([
            'agent_id' => $agent->id,
            'status' => KoifindRequest::STATUS_IN_PROGRESS,
            'assigned_at' => now(),
        ]);

        $service->complete($request2->fresh());
        $request2->refresh();

        $this->assertSame(KoifindRequest::STATUS_COMPLETED, $request2->status);
        $this->assertNotNull($request2->completed_at);
        $this->assertSame($agent->id, $request2->agent_id);
        $this->assertSame(KoifindApplication::STATUS_ACCEPTED, $accepted2->fresh()->status);
        $this->assertSame(KoifindApplication::STATUS_REJECTED, $pending2->fresh()->status);
    }

    public function test_update_status_applies_side_effects(): void
    {
        $service = app(KoifindWorkflowService::class);
        $owner = $this->verifiedUser();
        $agent = $this->verifiedUser();
        $request = $this->makeRequest($owner->id);
        $accepted = $this->makeApplication($request, $agent->id, [
            'status' => KoifindApplication::STATUS_ACCEPTED,
        ]);
        $request->update([
            'agent_id' => $agent->id,
            'status' => KoifindRequest::STATUS_ASSIGNED,
            'assigned_at' => now(),
        ]);

        $service->updateStatus($request->fresh(), KoifindRequest::STATUS_PENDING);
        $request->refresh();

        $this->assertSame(KoifindRequest::STATUS_PENDING, $request->status);
        $this->assertNull($request->agent_id);
        $this->assertNull($request->assigned_at);
        $this->assertNull($request->completed_at);
        $this->assertNull($request->cancelled_at);
        $this->assertSame(KoifindApplication::STATUS_PENDING, $accepted->fresh()->status);

        try {
            $service->updateStatus($request->fresh(), KoifindRequest::STATUS_ASSIGNED);
            $this->fail('Expected assigning without an agent to fail.');
        } catch (ValidationException) {
        }

        $request->update(['agent_id' => $agent->id]);
        $service->updateStatus($request->fresh(), KoifindRequest::STATUS_ASSIGNED);
        $request->refresh();
        $this->assertSame(KoifindRequest::STATUS_ASSIGNED, $request->status);
        $this->assertNotNull($request->assigned_at);
        $this->assertSame(KoifindApplication::STATUS_ACCEPTED, $accepted->fresh()->status);

        $service->updateStatus($request->fresh(), KoifindRequest::STATUS_COMPLETED);
        $this->assertSame(KoifindRequest::STATUS_COMPLETED, $request->fresh()->status);
        $this->assertNotNull($request->fresh()->completed_at);

        $cancelled = $this->makeRequest($owner->id, [
            'status' => KoifindRequest::STATUS_CANCELLED,
            'agent_id' => $agent->id,
            'cancelled_at' => now(),
        ]);
        $pendingApp = $this->makeApplication($cancelled, $agent->id);
        $service->updateStatus($cancelled, KoifindRequest::STATUS_IN_PROGRESS);
        $cancelled->refresh();
        $this->assertSame(KoifindRequest::STATUS_IN_PROGRESS, $cancelled->status);
        $this->assertSame($agent->id, $cancelled->agent_id);
        $this->assertSame(KoifindApplication::STATUS_ACCEPTED, $pendingApp->fresh()->status);
    }

    public function test_add_candidate_moves_assigned_request_to_in_progress(): void
    {
        $service = app(KoifindWorkflowService::class);
        $owner = $this->verifiedUser();
        $agent = $this->verifiedUser();
        $listingOwner = $this->verifiedUser();
        $listing = $this->publishedListing($listingOwner);
        $request = $this->makeRequest($owner->id, [
            'status' => KoifindRequest::STATUS_ASSIGNED,
            'agent_id' => $agent->id,
            'assigned_at' => now(),
        ]);

        $candidate = $service->addCandidate($request, [
            'listing_id' => $listing->id,
            'description' => 'Spacious flat near lake',
            'price' => 18000,
            'address' => 'House 12, Road 5',
        ]);

        $this->assertSame(KoifindCandidate::STATUS_PENDING, $candidate->status);
        $this->assertSame(KoifindRequest::STATUS_IN_PROGRESS, $request->fresh()->status);

        $service->addCandidate($request->fresh(), [
            'description' => 'Another flat',
            'price' => 17000,
            'address' => 'Road 9',
        ]);
        $this->assertSame(KoifindRequest::STATUS_IN_PROGRESS, $request->fresh()->status);
        $this->assertCount(2, $request->fresh()->candidates);
    }

    public function test_auto_cancel_overdue_requests_and_command(): void
    {
        $service = app(KoifindWorkflowService::class);
        $owner = $this->verifiedUser();
        $agent = $this->verifiedUser();

        $overdueAssigned = $this->makeRequest($owner->id, [
            'status' => KoifindRequest::STATUS_ASSIGNED,
            'agent_id' => $agent->id,
            'assigned_at' => now()->subDays(2),
        ]);
        $this->makeApplication($overdueAssigned, $agent->id, [
            'status' => KoifindApplication::STATUS_ACCEPTED,
            'completion_date' => now()->subDay()->toDateString(),
        ]);

        $overdueInProgress = $this->makeRequest($owner->id, [
            'status' => KoifindRequest::STATUS_IN_PROGRESS,
            'agent_id' => $agent->id,
            'assigned_at' => now()->subDays(2),
        ]);
        $this->makeApplication($overdueInProgress, $agent->id, [
            'status' => KoifindApplication::STATUS_ACCEPTED,
            'completion_date' => now()->subDays(3)->toDateString(),
        ]);

        $dueToday = $this->makeRequest($owner->id, [
            'status' => KoifindRequest::STATUS_ASSIGNED,
            'agent_id' => $agent->id,
            'assigned_at' => now(),
        ]);
        $this->makeApplication($dueToday, $agent->id, [
            'status' => KoifindApplication::STATUS_ACCEPTED,
            'completion_date' => now()->toDateString(),
        ]);

        $completed = $this->makeRequest($owner->id, [
            'status' => KoifindRequest::STATUS_COMPLETED,
            'agent_id' => $agent->id,
            'assigned_at' => now()->subDays(4),
            'completed_at' => now()->subDay(),
        ]);
        $this->makeApplication($completed, $agent->id, [
            'status' => KoifindApplication::STATUS_ACCEPTED,
            'completion_date' => now()->subDay()->toDateString(),
        ]);

        $pending = $this->makeRequest($owner->id);
        $this->makeApplication($pending, $agent->id, [
            'completion_date' => now()->subDay()->toDateString(),
        ]);

        $this->artisan('koifind:auto-cancel-overdue')
            ->expectsOutputToContain('Cancelled 2 overdue KoiFind request(s).')
            ->assertSuccessful();

        $this->assertSame(KoifindRequest::STATUS_CANCELLED, $overdueAssigned->fresh()->status);
        $this->assertNotNull($overdueAssigned->fresh()->cancelled_at);
        $this->assertSame(KoifindRequest::STATUS_CANCELLED, $overdueInProgress->fresh()->status);
        $this->assertSame(KoifindRequest::STATUS_ASSIGNED, $dueToday->fresh()->status);
        $this->assertSame(KoifindRequest::STATUS_COMPLETED, $completed->fresh()->status);
        $this->assertSame(KoifindRequest::STATUS_PENDING, $pending->fresh()->status);
        $this->assertSame(0, $service->autoCancelOverdue());
    }

    public function test_restricted_request_for_listing_only_applies_to_unpaid_seeker_with_candidate(): void
    {
        $service = app(KoifindWorkflowService::class);
        $seeker = $this->verifiedUser();
        $agent = $this->verifiedUser();
        $listingOwner = $this->verifiedUser();
        $unrelated = $this->verifiedUser();
        $listing = $this->publishedListing($listingOwner);

        $request = $this->makeRequest($seeker->id, [
            'status' => KoifindRequest::STATUS_ASSIGNED,
            'agent_id' => $agent->id,
            'assigned_at' => now(),
        ]);
        KoifindCandidate::create([
            'koifind_request_id' => $request->id,
            'listing_id' => $listing->id,
            'description' => 'Offered listing',
        ]);

        $this->assertSame($request->id, $service->restrictedRequestForListing($listing, $seeker)?->id);
        $this->assertNull($service->restrictedRequestForListing($listing, $agent));
        $this->assertNull($service->restrictedRequestForListing($listing, $unrelated));

        $request->update(['status' => KoifindRequest::STATUS_PENDING]);
        $this->assertNull($service->restrictedRequestForListing($listing, $seeker));

        $request->update([
            'status' => KoifindRequest::STATUS_IN_PROGRESS,
            'bounty_paid_at' => now(),
        ]);
        $this->assertNull($service->restrictedRequestForListing($listing, $seeker));

        $otherListing = $this->publishedListing($listingOwner);
        $this->assertNull($service->restrictedRequestForListing($otherListing, $seeker));
    }

    public function test_homepage_job_feed_cards_are_auth_aware_and_links_are_updated(): void
    {
        $owner = $this->verifiedUser();
        $job = $this->makeRequest($owner->id, [
            'criteria' => ['bedrooms' => 3, 'type' => 'family'],
            'bounty' => 1500,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Job Feed')
            ->assertSee('3 Room For Family')
            ->assertSee('EARN ৳600+ PER JOB')
            ->assertSee('href="'.route('jobs.index').'"', false)
            ->assertSee('href="'.route('dashboard.koifind.create').'"', false)
            ->assertSee('href="'.route('login').'"', false)
            ->assertDontSee($job->getUrl(), false);

        $this->actingAs($this->verifiedUser())
            ->get('/')
            ->assertOk()
            ->assertSee($job->getUrl(), false);
    }

    public function test_homepage_job_feed_shows_ten_latest_requests(): void
    {
        $owner = $this->verifiedUser();

        for ($i = 1; $i <= 11; $i++) {
            $this->makeRequest($owner->id, [
                'criteria' => ['title' => sprintf('Home Feed Job %02d', $i), 'listing_type' => 'rent', 'bedrooms' => 2],
            ]);
        }

        $this->get('/')
            ->assertOk()
            ->assertViewHas('jobFeed', function ($jobs) {
                return $jobs->count() === 10
                    && $jobs->first()->title === 'Home Feed Job 11'
                    && ! $jobs->contains(fn ($job) => $job->title === 'Home Feed Job 01');
            });
    }

    public function test_public_jobs_index_lists_only_pending_jobs_with_guest_links(): void
    {
        $owner = $this->verifiedUser();
        $fixed = $this->makeRequest($owner->id, [
            'criteria' => ['title' => 'Fixed Bounty Job', 'listing_type' => 'rent', 'bedrooms' => 2],
            'bounty' => 1500,
            'bounty_negotiable' => false,
        ]);
        $negotiable = $this->makeRequest($owner->id, [
            'criteria' => ['title' => 'Negotiable Bounty Job', 'listing_type' => 'rent', 'bedrooms' => 2],
            'bounty' => null,
            'bounty_negotiable' => true,
        ]);
        $legacy = $this->makeRequest($owner->id, [
            'criteria' => ['title' => 'Legacy Null Bounty Job', 'listing_type' => 'rent', 'bedrooms' => 2],
            'bounty' => null,
            'bounty_negotiable' => false,
        ]);
        $this->makeRequest($owner->id, [
            'criteria' => ['title' => 'Assigned Hidden Job', 'listing_type' => 'rent', 'bedrooms' => 2],
            'status' => KoifindRequest::STATUS_ASSIGNED,
        ]);
        $this->makeRequest($owner->id, [
            'criteria' => ['title' => 'Completed Hidden Job', 'listing_type' => 'rent', 'bedrooms' => 2],
            'status' => KoifindRequest::STATUS_COMPLETED,
        ]);
        $this->makeRequest($owner->id, [
            'criteria' => ['title' => 'Cancelled Hidden Job', 'listing_type' => 'rent', 'bedrooms' => 2],
            'status' => KoifindRequest::STATUS_CANCELLED,
        ]);

        $this->get(route('jobs.index'))
            ->assertOk()
            ->assertSee('Fixed Bounty Job')
            ->assertSee('1,500')
            ->assertSee('Negotiable Bounty Job')
            ->assertSee('Legacy Null Bounty Job')
            ->assertSee('Negotiable')
            ->assertSee('Login to view job details and apply.')
            ->assertSee('href="'.route('login').'"', false)
            ->assertDontSee('Assigned Hidden Job')
            ->assertDontSee('Completed Hidden Job')
            ->assertDontSee('Cancelled Hidden Job')
            ->assertDontSee($fixed->getUrl(), false)
            ->assertDontSee($negotiable->getUrl(), false)
            ->assertDontSee($legacy->getUrl(), false);

        $this->actingAs($this->verifiedUser())
            ->get(route('jobs.index'))
            ->assertOk()
            ->assertSee($fixed->getUrl(), false)
            ->assertSee($negotiable->getUrl(), false);
    }

    public function test_public_jobs_index_shows_empty_state(): void
    {
        $this->get(route('jobs.index'))
            ->assertOk()
            ->assertSee('No jobs found')
            ->assertSee('Post a Request');
    }

    public function test_public_jobs_index_filters_and_sorts(): void
    {
        $owner = $this->verifiedUser();

        $this->makeRequest($owner->id, [
            'criteria' => ['title' => 'Lake View Flat', 'listing_type' => 'rent', 'bedrooms' => 3],
            'preferred_area' => 'Gulshan',
            'budget_min' => 10000,
            'budget_max' => 15000,
            'bounty' => 1500,
        ]);
        $this->makeRequest($owner->id, [
            'criteria' => ['title' => 'Budget Room', 'listing_type' => 'sale', 'bedrooms' => 1],
            'preferred_area' => 'Mirpur',
            'budget_min' => 3000,
            'budget_max' => 5000,
            'bounty' => 900,
        ]);
        $this->makeRequest($owner->id, [
            'criteria' => ['title' => 'Negotiable Villa', 'listing_type' => 'rent', 'bedrooms' => 4],
            'preferred_area' => 'Gulshan',
            'budget_min' => 20000,
            'budget_max' => 30000,
            'bounty' => null,
            'bounty_negotiable' => true,
        ]);
        $this->makeRequest($owner->id, [
            'criteria' => ['title' => 'Notes Match Job', 'listing_type' => 'rent', 'bedrooms' => 2],
            'notes' => 'Near the lake and park',
            'preferred_area' => 'Banani',
            'budget_min' => 8000,
            'budget_max' => 12000,
            'bounty' => 2000,
        ]);

        $this->get(route('jobs.index', ['q' => 'lake']))
            ->assertOk()
            ->assertSee('Lake View Flat')
            ->assertSee('Notes Match Job')
            ->assertDontSee('Budget Room')
            ->assertDontSee('Negotiable Villa');

        $this->get(route('jobs.index', ['listing_type' => 'sale']))
            ->assertOk()
            ->assertSee('Budget Room')
            ->assertDontSee('Lake View Flat');

        $this->get(route('jobs.index', ['bedrooms' => 3]))
            ->assertOk()
            ->assertSee('Lake View Flat')
            ->assertDontSee('Budget Room');

        $this->get(route('jobs.index', ['area' => 'Gulshan']))
            ->assertOk()
            ->assertSee('Lake View Flat')
            ->assertSee('Negotiable Villa')
            ->assertDontSee('Budget Room');

        $this->get(route('jobs.index', ['min_budget' => 12000]))
            ->assertOk()
            ->assertSee('Lake View Flat')
            ->assertSee('Negotiable Villa')
            ->assertSee('Notes Match Job')
            ->assertDontSee('Budget Room');

        $this->get(route('jobs.index', ['max_budget' => 12000]))
            ->assertOk()
            ->assertSee('Lake View Flat')
            ->assertSee('Budget Room')
            ->assertSee('Notes Match Job')
            ->assertDontSee('Negotiable Villa');

        $this->get(route('jobs.index', ['min_bounty' => 1500]))
            ->assertOk()
            ->assertSee('Lake View Flat')
            ->assertSee('Notes Match Job')
            ->assertDontSee('Negotiable Villa')
            ->assertDontSee('Budget Room');

        $this->get(route('jobs.index', ['max_bounty' => 1500]))
            ->assertOk()
            ->assertSee('Lake View Flat')
            ->assertSee('Budget Room')
            ->assertDontSee('Notes Match Job')
            ->assertDontSee('Negotiable Villa');

        $this->get(route('jobs.index', ['sort' => 'bounty_high']))
            ->assertOk()
            ->assertSeeInOrder(['Notes Match Job', 'Lake View Flat', 'Budget Room']);

        $this->get(route('jobs.index', ['sort' => 'bounty_low']))
            ->assertOk()
            ->assertSeeInOrder(['Budget Room', 'Lake View Flat', 'Notes Match Job']);

        $this->get(route('jobs.index', [
            'q' => 'lake',
            'area' => 'Gulshan',
            'min_bounty' => 1000,
            'sort' => 'latest',
        ]))
            ->assertOk()
            ->assertSee('Lake View Flat')
            ->assertDontSee('Notes Match Job');
    }

    public function test_public_jobs_index_paginates_ten_and_preserves_query_string(): void
    {
        $owner = $this->verifiedUser();

        for ($i = 1; $i <= 13; $i++) {
            $this->makeRequest($owner->id, [
                'criteria' => ['title' => sprintf('Job %02d', $i), 'listing_type' => 'rent', 'bedrooms' => 2],
                'preferred_area' => 'Dhanmondi',
                'bounty' => 1000 + $i,
            ]);
        }

        $response = $this->get(route('jobs.index', ['area' => 'Dhanmondi']));

        $response->assertOk()->assertViewHas('jobs', function ($jobs) {
            return $jobs->count() === 10
                && $jobs->total() === 13
                && $jobs->perPage() === 10;
        });

        $this->get(route('jobs.index', ['area' => 'Dhanmondi', 'page' => 2]))
            ->assertOk()
            ->assertSee('Job 01')
            ->assertDontSee('Job 13');
    }

    public function test_job_detail_requires_auth_and_valid_slug_and_is_not_cancelled(): void
    {
        $owner = $this->verifiedUser();
        $viewer = $this->verifiedUser();
        $job = $this->makeRequest($owner->id, [
            'criteria' => ['title' => 'Detail Test Job', 'listing_type' => 'rent', 'bedrooms' => 3],
            'preferred_area' => 'Dhanmondi',
            'notes' => 'Needs gas and water.',
            'bounty' => 1500,
        ]);

        $this->get($job->getUrl())->assertRedirect(route('login'));

        $this->actingAs($viewer)
            ->get(route('jobs.show', ['slug' => 'wrong-slug', 'koifindRequest' => $job->id]))
            ->assertNotFound();

        $cancelled = $this->makeRequest($owner->id, [
            'status' => KoifindRequest::STATUS_CANCELLED,
        ]);
        $this->actingAs($viewer)->get($cancelled->getUrl())->assertNotFound();

        $this->actingAs($viewer)
            ->get($job->getUrl())
            ->assertOk()
            ->assertSee('Detail Test Job')
            ->assertSee('Dhanmondi')
            ->assertSee('10,000')
            ->assertSee('20,000')
            ->assertSee('1,500')
            ->assertSee('Pending')
            ->assertSee('Needs gas and water.')
            ->assertSee('Apply for this Job');
    }

    public function test_job_detail_shows_similar_jobs_same_area_first_and_hides_applicants_from_other_users(): void
    {
        $owner = $this->verifiedUser(['email' => 'seeker@example.com']);
        $hunter = $this->verifiedUser(['name' => 'Hidden Hunter', 'email' => 'hunter@example.com']);
        $viewer = $this->verifiedUser();

        $job = $this->makeRequest($owner->id, [
            'criteria' => ['title' => 'Main Detail Job', 'listing_type' => 'rent', 'bedrooms' => 2],
            'preferred_area' => 'Dhanmondi',
        ]);
        $this->makeApplication($job, $hunter->id, ['message' => 'Secret pitch text']);

        $otherArea = $this->makeRequest($owner->id, [
            'criteria' => ['title' => 'Other Area Job', 'listing_type' => 'rent', 'bedrooms' => 2],
            'preferred_area' => 'Mirpur',
        ]);
        $sameArea = $this->makeRequest($owner->id, [
            'criteria' => ['title' => 'Same Area Job', 'listing_type' => 'rent', 'bedrooms' => 2],
            'preferred_area' => 'Dhanmondi',
        ]);
        $sameArea2 = $this->makeRequest($owner->id, [
            'criteria' => ['title' => 'Same Area Job 2', 'listing_type' => 'rent', 'bedrooms' => 2],
            'preferred_area' => 'Dhanmondi',
        ]);
        $sameArea3 = $this->makeRequest($owner->id, [
            'criteria' => ['title' => 'Same Area Job 3', 'listing_type' => 'rent', 'bedrooms' => 2],
            'preferred_area' => 'Dhanmondi',
        ]);
        $this->makeRequest($owner->id, [
            'criteria' => ['title' => 'Fifth Pending Job', 'listing_type' => 'rent', 'bedrooms' => 2],
            'preferred_area' => 'Banani',
        ]);
        $this->makeRequest($owner->id, [
            'criteria' => ['title' => 'Completed Not Similar', 'listing_type' => 'rent', 'bedrooms' => 2],
            'preferred_area' => 'Dhanmondi',
            'status' => KoifindRequest::STATUS_COMPLETED,
        ]);

        $response = $this->actingAs($viewer)->get($job->getUrl());

        $response->assertOk()
            ->assertSee('Similar Job Posts')
            ->assertSee('Same Area Job')
            ->assertDontSee('Hidden Hunter')
            ->assertDontSee('hunter@example.com')
            ->assertDontSee('Secret pitch text')
            ->assertDontSee('seeker@example.com');

        $response->assertViewHas('relatedJobs', function ($relatedJobs) use ($job, $sameArea, $sameArea2, $sameArea3, $otherArea) {
            return $relatedJobs->count() === 4
                && $relatedJobs->take(3)->pluck('id')->all() === [$sameArea3->id, $sameArea2->id, $sameArea->id]
                && $relatedJobs->pluck('id')->doesntContain($job->id)
                && $relatedJobs->pluck('id')->doesntContain($otherArea->id);
        });

        $this->assertNotNull($otherArea->id);
        $this->assertNotNull($sameArea2->id);
        $this->assertNotNull($sameArea3->id);
    }

    public function test_job_detail_shows_owner_and_assigned_hunter_controls(): void
    {
        $owner = $this->verifiedUser();
        $agent = $this->verifiedUser(['name' => 'Assigned Detail Hunter']);
        $otherHunter = $this->verifiedUser(['name' => 'Applicant Person']);
        $unrelated = $this->verifiedUser();
        $listingOwner = $this->verifiedUser();
        $listing = $this->publishedListing($listingOwner);

        $job = $this->makeRequest($owner->id, [
            'criteria' => ['title' => 'Assigned Detail Job', 'listing_type' => 'rent', 'bedrooms' => 2],
            'bounty' => 1800,
            'status' => KoifindRequest::STATUS_ASSIGNED,
            'agent_id' => $agent->id,
            'assigned_at' => now(),
        ]);
        $this->makeApplication($job, $otherHunter->id, ['message' => 'Applicant pitch']);
        KoifindCandidate::create([
            'koifind_request_id' => $job->id,
            'listing_id' => $listing->id,
            'description' => 'Owner visible candidate description',
        ]);

        $this->actingAs($owner)
            ->get($job->getUrl())
            ->assertOk()
            ->assertSee('Assigned Detail Hunter')
            ->assertSee('Applicant Person')
            ->assertSee('Applicant pitch')
            ->assertSee('Owner visible candidate description')
            ->assertSee('Pay Bounty')
            ->assertSee('Message Hunter');

        $this->actingAs($agent)
            ->get($job->getUrl())
            ->assertOk()
            ->assertSee('Owner visible candidate description')
            ->assertSee('Submit Candidate')
            ->assertDontSee('Applicant pitch')
            ->assertDontSee('Pay Bounty');

        $this->actingAs($unrelated)
            ->get($job->getUrl())
            ->assertOk()
            ->assertSee('This job has been assigned to another hunter.')
            ->assertDontSee('Applicant Person')
            ->assertDontSee('Applicant pitch')
            ->assertDontSee('Owner visible candidate description');
    }

    public function test_hunter_can_apply_to_fixed_bounty_job_and_offer_is_ignored(): void
    {
        $owner = $this->verifiedUser();
        $hunter = $this->verifiedUser();
        $job = $this->makeRequest($owner->id, ['bounty' => 1500, 'bounty_negotiable' => false]);

        $this->post(route('jobs.apply', $job), [
            'message' => 'I can help.',
            'completion_date' => now()->addDays(5)->toDateString(),
        ])->assertRedirect(route('login'));

        $this->actingAs($owner)
            ->post(route('jobs.apply', $job), [
                'message' => 'Owner applying.',
                'completion_date' => now()->addDays(5)->toDateString(),
            ])
            ->assertForbidden();

        $this->actingAs($hunter)
            ->post(route('jobs.apply', $job), [
                'message' => 'I can help.',
                'completion_date' => now()->addDays(5)->toDateString(),
                'offered_bounty' => 2500,
            ])
            ->assertRedirect($job->getUrl())
            ->assertSessionHas('success');

        $application = KoifindApplication::firstOrFail();
        $this->assertSame($hunter->id, $application->user_id);
        $this->assertSame('I can help.', $application->message);
        $this->assertNull($application->offered_bounty);
        $this->assertSame(now()->addDays(5)->toDateString(), $application->completion_date->toDateString());
        $this->assertSame(KoifindApplication::STATUS_PENDING, $application->status);
    }

    public function test_negotiable_and_legacy_jobs_require_valid_offered_bounty(): void
    {
        $owner = $this->verifiedUser();
        $hunter = $this->verifiedUser();
        $job = $this->makeRequest($owner->id, [
            'bounty' => null,
            'bounty_negotiable' => true,
        ]);

        $this->actingAs($hunter)
            ->from($job->getUrl())
            ->post(route('jobs.apply', $job), [
                'completion_date' => now()->addDays(5)->toDateString(),
            ])
            ->assertSessionHasErrors('offered_bounty');

        foreach ([599, 10001] as $invalidBounty) {
            $this->actingAs($hunter)
                ->from($job->getUrl())
                ->post(route('jobs.apply', $job), [
                    'completion_date' => now()->addDays(5)->toDateString(),
                    'offered_bounty' => $invalidBounty,
                ])
                ->assertSessionHasErrors('offered_bounty');
        }

        $this->assertSame(0, KoifindApplication::count());

        $this->actingAs($hunter)
            ->post(route('jobs.apply', $job), [
                'completion_date' => now()->addDays(5)->toDateString(),
                'offered_bounty' => 600,
            ])
            ->assertRedirect($job->getUrl());

        $this->assertSame('600.00', KoifindApplication::firstOrFail()->offered_bounty);

        $secondHunter = $this->verifiedUser();
        $this->actingAs($secondHunter)
            ->post(route('jobs.apply', $job), [
                'completion_date' => now()->addDays(5)->toDateString(),
                'offered_bounty' => 10000,
            ])
            ->assertRedirect($job->getUrl());

        $this->assertDatabaseHas('koifind_applications', [
            'koifind_request_id' => $job->id,
            'user_id' => $secondHunter->id,
            'offered_bounty' => 10000,
        ]);

        $legacy = $this->makeRequest($owner->id, [
            'bounty' => null,
            'bounty_negotiable' => false,
        ]);
        $thirdHunter = $this->verifiedUser();

        $this->actingAs($thirdHunter)
            ->from($legacy->getUrl())
            ->post(route('jobs.apply', $legacy), [
                'completion_date' => now()->addDays(5)->toDateString(),
            ])
            ->assertSessionHasErrors('offered_bounty');

        $this->actingAs($thirdHunter)
            ->post(route('jobs.apply', $legacy), [
                'completion_date' => now()->addDays(5)->toDateString(),
                'offered_bounty' => 700,
            ])
            ->assertRedirect($legacy->getUrl());

        $this->assertDatabaseHas('koifind_applications', [
            'koifind_request_id' => $legacy->id,
            'user_id' => $thirdHunter->id,
            'offered_bounty' => 700,
        ]);
    }

    public function test_apply_validates_completion_date_duplicate_and_non_pending_jobs(): void
    {
        $owner = $this->verifiedUser();
        $hunter = $this->verifiedUser();
        $job = $this->makeRequest($owner->id);

        $this->actingAs($hunter)
            ->from($job->getUrl())
            ->post(route('jobs.apply', $job), [
                'completion_date' => now()->subDay()->toDateString(),
            ])
            ->assertSessionHasErrors('completion_date');

        $this->actingAs($hunter)
            ->from($job->getUrl())
            ->post(route('jobs.apply', $job), [])
            ->assertSessionHasErrors('completion_date');

        $this->actingAs($hunter)
            ->post(route('jobs.apply', $job), [
                'completion_date' => now()->toDateString(),
            ])
            ->assertRedirect($job->getUrl());

        $this->actingAs($hunter)
            ->from($job->getUrl())
            ->post(route('jobs.apply', $job), [
                'completion_date' => now()->addDays(2)->toDateString(),
            ])
            ->assertSessionHasErrors('application');
        $this->assertSame(1, KoifindApplication::count());

        $assigned = $this->makeRequest($owner->id, [
            'status' => KoifindRequest::STATUS_ASSIGNED,
            'agent_id' => $this->verifiedUser()->id,
            'assigned_at' => now(),
        ]);
        $lateHunter = $this->verifiedUser();

        $this->actingAs($lateHunter)
            ->from($assigned->getUrl())
            ->post(route('jobs.apply', $assigned), [
                'completion_date' => now()->addDays(2)->toDateString(),
            ])
            ->assertSessionHasErrors('application');

        $this->assertDatabaseMissing('koifind_applications', ['user_id' => $lateHunter->id]);
    }

    public function test_assigned_hunter_can_submit_candidate_listing(): void
    {
        $owner = $this->verifiedUser();
        $agent = $this->verifiedUser();
        $listing = $this->publishedListing($agent);
        $job = $this->makeRequest($owner->id, [
            'status' => KoifindRequest::STATUS_ASSIGNED,
            'agent_id' => $agent->id,
            'assigned_at' => now(),
        ]);

        $this->post(route('jobs.candidates.store', $job), [
            'description' => 'Guest candidate',
        ])->assertRedirect(route('login'));

        $this->actingAs($this->verifiedUser())
            ->post(route('jobs.candidates.store', $job), [
                'description' => 'Unrelated candidate',
            ])
            ->assertForbidden();

        $this->actingAs($agent)
            ->post(route('jobs.candidates.store', $job), [
                'description' => 'Great candidate flat',
                'price' => 15000,
                'address' => 'House 5, Road 3',
                'listing_id' => $listing->id,
            ])
            ->assertRedirect($job->getUrl())
            ->assertSessionHas('success');

        $this->assertDatabaseHas('koifind_candidates', [
            'koifind_request_id' => $job->id,
            'listing_id' => $listing->id,
            'description' => 'Great candidate flat',
            'price' => 15000,
            'address' => 'House 5, Road 3',
        ]);
        $this->assertSame(KoifindRequest::STATUS_IN_PROGRESS, $job->fresh()->status);
    }

    public function test_candidate_submission_validates_ownership_status_and_description(): void
    {
        $owner = $this->verifiedUser();
        $agent = $this->verifiedUser();
        $otherListingOwner = $this->verifiedUser();
        $foreignListing = $this->publishedListing($otherListingOwner);
        $ownInactiveListing = $this->publishedListing($agent);
        $ownInactiveListing->update(['status' => 'pending']);
        $job = $this->makeRequest($owner->id, [
            'status' => KoifindRequest::STATUS_ASSIGNED,
            'agent_id' => $agent->id,
            'assigned_at' => now(),
        ]);

        $this->actingAs($agent)
            ->from($job->getUrl())
            ->post(route('jobs.candidates.store', $job), [
                'description' => 'Foreign listing candidate',
                'listing_id' => $foreignListing->id,
            ])
            ->assertSessionHasErrors('listing_id');

        $this->actingAs($agent)
            ->from($job->getUrl())
            ->post(route('jobs.candidates.store', $job), [
                'description' => 'Inactive listing candidate',
                'listing_id' => $ownInactiveListing->id,
            ])
            ->assertSessionHasErrors('listing_id');

        $this->actingAs($agent)
            ->from($job->getUrl())
            ->post(route('jobs.candidates.store', $job), [
                'description' => str_repeat('a', 2001),
            ])
            ->assertSessionHasErrors('description');

        $this->actingAs($agent)
            ->from($job->getUrl())
            ->post(route('jobs.candidates.store', $job), [])
            ->assertSessionHasErrors('description');

        $pendingJob = $this->makeRequest($owner->id, [
            'status' => KoifindRequest::STATUS_PENDING,
            'agent_id' => $agent->id,
        ]);

        $this->actingAs($agent)
            ->from($pendingJob->getUrl())
            ->post(route('jobs.candidates.store', $pendingJob), [
                'description' => 'Too early candidate',
            ])
            ->assertSessionHasErrors('candidate');

        $this->assertSame(0, KoifindCandidate::count());
    }

    public function test_bounty_checkout_requires_owner_candidate_agreed_bounty_and_valid_gateway(): void
    {
        config(['payments.gateways.fake.enabled' => true]);

        $seeker = $this->verifiedUser();
        $agent = $this->verifiedUser();
        $other = $this->verifiedUser();
        $listingOwner = $this->verifiedUser();
        $listing = $this->publishedListing($listingOwner, [
            'contact_name' => 'Owner',
            'contact_phone' => '01700000000',
            'contact_email' => 'owner@example.com',
        ]);

        $job = $this->makeRequest($seeker->id, [
            'status' => KoifindRequest::STATUS_ASSIGNED,
            'agent_id' => $agent->id,
            'assigned_at' => now(),
            'bounty' => 1800,
            'bounty_negotiable' => false,
        ]);

        $this->post(route('dashboard.koifind.bounty.checkout', $job), ['gateway' => 'fake'])
            ->assertRedirect(route('login'));

        $this->actingAs($other)
            ->post(route('dashboard.koifind.bounty.checkout', $job), ['gateway' => 'fake'])
            ->assertForbidden();

        $this->actingAs($seeker)
            ->from(route('dashboard.koifind.show', $job))
            ->post(route('dashboard.koifind.bounty.checkout', $job), ['gateway' => 'fake'])
            ->assertSessionHasErrors('candidates');

        KoifindCandidate::create([
            'koifind_request_id' => $job->id,
            'listing_id' => $listing->id,
            'description' => 'Candidate listing',
        ]);

        $this->actingAs($seeker)
            ->from(route('dashboard.koifind.show', $job))
            ->post(route('dashboard.koifind.bounty.checkout', $job), ['gateway' => 'nope'])
            ->assertSessionHasErrors('gateway');

        $negotiable = $this->makeRequest($seeker->id, [
            'status' => KoifindRequest::STATUS_ASSIGNED,
            'agent_id' => $agent->id,
            'assigned_at' => now(),
            'bounty' => null,
            'bounty_negotiable' => true,
        ]);
        KoifindCandidate::create([
            'koifind_request_id' => $negotiable->id,
            'listing_id' => $listing->id,
            'description' => 'Candidate listing',
        ]);

        $this->actingAs($seeker)
            ->from(route('dashboard.koifind.show', $negotiable))
            ->post(route('dashboard.koifind.bounty.checkout', $negotiable), ['gateway' => 'fake'])
            ->assertSessionHasErrors('bounty');

        $paid = $this->makeRequest($seeker->id, [
            'status' => KoifindRequest::STATUS_ASSIGNED,
            'agent_id' => $agent->id,
            'assigned_at' => now(),
            'bounty' => 1800,
            'bounty_paid_at' => now(),
        ]);
        KoifindCandidate::create([
            'koifind_request_id' => $paid->id,
            'listing_id' => $listing->id,
            'description' => 'Candidate listing',
        ]);

        $this->actingAs($seeker)
            ->from(route('dashboard.koifind.show', $paid))
            ->post(route('dashboard.koifind.bounty.checkout', $paid), ['gateway' => 'fake'])
            ->assertSessionHasErrors('bounty');

        $this->assertSame(0, PaymentTransaction::where('type', PaymentTransaction::TYPE_BOUNTY)->count());
    }

    public function test_owner_can_checkout_bounty_payment(): void
    {
        config(['payments.gateways.fake.enabled' => true]);

        $seeker = $this->verifiedUser();
        $agent = $this->verifiedUser();
        $listingOwner = $this->verifiedUser();
        $listingOne = $this->publishedListing($listingOwner, ['contact_phone' => '01700000001']);
        $listingTwo = $this->publishedListing($listingOwner, ['contact_phone' => '01700000002']);

        $job = $this->makeRequest($seeker->id, [
            'status' => KoifindRequest::STATUS_ASSIGNED,
            'agent_id' => $agent->id,
            'assigned_at' => now(),
            'bounty' => 1800,
            'bounty_negotiable' => false,
        ]);

        $candidate = KoifindCandidate::create([
            'koifind_request_id' => $job->id,
            'listing_id' => $listingOne->id,
            'description' => 'Candidate one',
        ]);
        KoifindCandidate::create([
            'koifind_request_id' => $job->id,
            'listing_id' => $listingTwo->id,
            'description' => 'Candidate two',
        ]);

        $response = $this->actingAs($seeker)
            ->post(route('dashboard.koifind.bounty.checkout', $job), [
                'gateway' => 'fake',
                'candidate_id' => $candidate->id,
            ]);

        $response->assertRedirect();
        $this->assertStringContainsString('/payments/callback/fake', (string) $response->headers->get('Location'));

        $payment = PaymentTransaction::where('type', PaymentTransaction::TYPE_BOUNTY)->sole();

        $this->assertSame($seeker->id, $payment->user_id);
        $this->assertSame(1800.0, (float) $payment->amount);
        $this->assertSame(PaymentTransaction::PENDING, $payment->status);
        $this->assertTrue($payment->payable->is($job));
        $this->assertEqualsCanonicalizing(
            [$listingOne->id, $listingTwo->id],
            $payment->metadata['candidate_listing_ids']
        );
    }

    public function test_bounty_callback_fulfills_once_unlocks_contacts_and_records_revenue(): void
    {
        config(['payments.gateways.fake.enabled' => true]);

        $seeker = $this->verifiedUser();
        $agent = $this->verifiedUser();
        $listingOwner = $this->verifiedUser();
        $listingOne = $this->publishedListing($listingOwner, ['contact_phone' => '01700000001']);
        $listingTwo = $this->publishedListing($listingOwner, ['contact_phone' => '01700000002']);

        $job = $this->makeRequest($seeker->id, [
            'status' => KoifindRequest::STATUS_ASSIGNED,
            'agent_id' => $agent->id,
            'assigned_at' => now(),
            'bounty' => 1800,
            'bounty_negotiable' => false,
        ]);

        KoifindCandidate::create([
            'koifind_request_id' => $job->id,
            'listing_id' => $listingOne->id,
            'description' => 'Candidate one',
        ]);
        KoifindCandidate::create([
            'koifind_request_id' => $job->id,
            'listing_id' => $listingTwo->id,
            'description' => 'Candidate two',
        ]);

        $response = $this->actingAs($seeker)
            ->post(route('dashboard.koifind.bounty.checkout', $job), ['gateway' => 'fake']);

        $payment = PaymentTransaction::where('type', PaymentTransaction::TYPE_BOUNTY)->sole();
        $location = (string) $response->headers->get('Location');

        $this->get($location)->assertRedirect(route('dashboard.payments.show', $payment));

        $job->refresh();
        $this->assertNotNull($job->bounty_paid_at);
        $this->assertSame($payment->id, (int) $job->bounty_payment_id);
        $this->assertSame(1800.0, (float) $job->paid_bounty_amount);

        foreach ([$listingOne, $listingTwo] as $listing) {
            $this->assertDatabaseHas('contact_unlocks', [
                'user_id' => $seeker->id,
                'lead_id' => $listing->id,
                'credits_used' => 0,
                'contact_type' => 'koifind_bounty',
            ]);
        }

        $revenue = RevenueEntry::where('payment_transaction_id', $payment->id)->sole();
        $this->assertSame(RevenueEntry::BOUNTY, $revenue->source);
        $this->assertSame(1800.0, (float) $revenue->gross_amount);

        $this->get($location)->assertRedirect();

        $this->assertSame(2, ContactUnlock::where('user_id', $seeker->id)->count());
        $this->assertSame(1, RevenueEntry::where('payment_transaction_id', $payment->id)->count());
        $this->assertSame(1, PaymentTransaction::where('type', PaymentTransaction::TYPE_BOUNTY)->count());

        $this->actingAs($seeker)
            ->from(route('dashboard.koifind.show', $job))
            ->post(route('dashboard.koifind.bounty.checkout', $job), ['gateway' => 'fake'])
            ->assertSessionHasErrors('bounty');
    }

    public function test_unpaid_seeker_is_blocked_from_candidate_listing_contact_but_hunter_and_others_are_not(): void
    {
        $seeker = $this->verifiedUser();
        $agent = $this->verifiedUser();
        $listingOwner = $this->verifiedUser();
        $unrelated = $this->verifiedUser();

        $credits = app(CreditService::class);
        $credits->addCredits($seeker, 20, 'Test credits');
        $credits->addCredits($agent, 20, 'Test credits');
        $credits->addCredits($unrelated, 20, 'Test credits');

        $listing = $this->publishedListing($listingOwner, [
            'contact_name' => 'Owner',
            'contact_phone' => '01700000000',
            'contact_email' => 'owner@example.com',
        ]);

        $job = $this->makeRequest($seeker->id, [
            'status' => KoifindRequest::STATUS_ASSIGNED,
            'agent_id' => $agent->id,
            'assigned_at' => now(),
            'bounty' => 1800,
            'bounty_negotiable' => false,
        ]);

        KoifindCandidate::create([
            'koifind_request_id' => $job->id,
            'listing_id' => $listing->id,
            'description' => 'Candidate listing',
        ]);

        $this->actingAs($seeker)
            ->get($listing->getUrl())
            ->assertOk()
            ->assertSee(KoifindWorkflowService::CONTACT_RESTRICTION_MESSAGE)
            ->assertSee($job->getUrl(), false)
            ->assertDontSee('Unlock Contact')
            ->assertDontSee('Message Owner');

        $this->actingAs($seeker)
            ->postJson(route('listings.unlock-contact', $listing))
            ->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => KoifindWorkflowService::CONTACT_RESTRICTION_MESSAGE,
            ]);

        $this->assertSame(20, $credits->getBalance($seeker));
        $this->assertDatabaseMissing('contact_unlocks', [
            'user_id' => $seeker->id,
            'lead_id' => $listing->id,
        ]);

        $this->actingAs($seeker)
            ->from($listing->getUrl())
            ->post(route('dashboard.messages.start', $listing), ['body' => 'Hello owner'])
            ->assertRedirect($listing->getUrl())
            ->assertSessionHasErrors('message');

        $this->assertSame(0, Conversation::count());

        $this->actingAs($agent)
            ->get($listing->getUrl())
            ->assertOk()
            ->assertSee('Unlock Contact')
            ->assertDontSee('KoiFind Job Property');

        $this->actingAs($agent)
            ->postJson(route('listings.unlock-contact', $listing))
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->actingAs($agent)
            ->post(route('dashboard.messages.start', $listing), ['body' => 'Hunter intro'])
            ->assertRedirect();

        $this->assertSame(1, Conversation::count());

        $this->actingAs($unrelated)
            ->get($listing->getUrl())
            ->assertOk()
            ->assertSee('Unlock Contact')
            ->assertDontSee('KoiFind Job Property');

        $this->actingAs($unrelated)
            ->post(route('dashboard.messages.start', $listing), ['body' => 'Interested'])
            ->assertRedirect();

        $this->assertSame(2, Conversation::count());

        $otherListing = $this->publishedListing($listingOwner, [
            'contact_phone' => '01700000009',
            'contact_email' => 'other@example.com',
        ]);

        $this->actingAs($seeker)
            ->get($otherListing->getUrl())
            ->assertOk()
            ->assertSee('Unlock Contact')
            ->assertDontSee('KoiFind Job Property');

        $this->actingAs($seeker)
            ->post(route('dashboard.messages.start', $otherListing), ['body' => 'Question'])
            ->assertRedirect();

        $this->assertSame(3, Conversation::count());
    }

    public function test_paid_seeker_can_view_contact_and_message_owner_on_candidate_listing(): void
    {
        config(['payments.gateways.fake.enabled' => true]);

        $seeker = $this->verifiedUser();
        $agent = $this->verifiedUser();
        $listingOwner = $this->verifiedUser();
        $listing = $this->publishedListing($listingOwner, [
            'contact_name' => 'Owner',
            'contact_phone' => '01700000000',
            'contact_email' => 'owner@example.com',
        ]);

        $credits = app(CreditService::class);
        $credits->addCredits($seeker, 20, 'Test credits');

        $job = $this->makeRequest($seeker->id, [
            'status' => KoifindRequest::STATUS_ASSIGNED,
            'agent_id' => $agent->id,
            'assigned_at' => now(),
            'bounty' => 1800,
            'bounty_negotiable' => false,
        ]);

        KoifindCandidate::create([
            'koifind_request_id' => $job->id,
            'listing_id' => $listing->id,
            'description' => 'Candidate listing',
        ]);

        $response = $this->actingAs($seeker)
            ->post(route('dashboard.koifind.bounty.checkout', $job), ['gateway' => 'fake']);

        $payment = PaymentTransaction::where('type', PaymentTransaction::TYPE_BOUNTY)->sole();
        $this->get((string) $response->headers->get('Location'))
            ->assertRedirect(route('dashboard.payments.show', $payment));

        $this->actingAs($seeker)
            ->get($listing->getUrl())
            ->assertOk()
            ->assertSee('Contact Information')
            ->assertSee('01700000000')
            ->assertSee('Message Owner')
            ->assertDontSee('KoiFind Job Property')
            ->assertDontSee('Unlock Contact');

        $this->actingAs($seeker)
            ->post(route('dashboard.messages.start', $listing), ['body' => 'Now unlocked'])
            ->assertRedirect();

        $this->assertSame(1, Conversation::count());

        $this->actingAs($seeker)
            ->postJson(route('listings.unlock-contact', $listing))
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertSame(20, $credits->getBalance($seeker));
    }
}
