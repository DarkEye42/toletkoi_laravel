<?php

namespace Tests\Feature;

use App\Models\KoifindApplication;
use App\Models\KoifindCandidate;
use App\Models\KoifindRequest;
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
}
