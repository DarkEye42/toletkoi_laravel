<?php

namespace App\Services;

use App\Models\KoifindApplication;
use App\Models\KoifindCandidate;
use App\Models\KoifindRequest;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class KoifindWorkflowService
{
    public function apply(KoifindRequest $request, User $hunter, array $data): KoifindApplication
    {
        if ($request->status !== KoifindRequest::STATUS_PENDING) {
            throw ValidationException::withMessages(['application' => 'This job is no longer accepting applications.']);
        }

        if ($request->user_id === $hunter->id) {
            throw ValidationException::withMessages(['application' => 'You cannot apply to your own job.']);
        }

        if ($request->applications()->where('user_id', $hunter->id)->exists()) {
            throw ValidationException::withMessages(['application' => 'You have already applied to this job.']);
        }

        $isNegotiable = $request->bounty_negotiable || $request->bounty === null;

        return $request->applications()->create([
            'user_id' => $hunter->id,
            'message' => $data['message'] ?? null,
            'offered_bounty' => $isNegotiable ? ($data['offered_bounty'] ?? null) : null,
            'completion_date' => $data['completion_date'],
            'status' => KoifindApplication::STATUS_PENDING,
        ]);
    }

    public function acceptApplication(KoifindRequest $request, KoifindApplication $application): void
    {
        if ($application->koifind_request_id !== $request->id) {
            throw ValidationException::withMessages(['application' => 'This application does not belong to this job.']);
        }

        if ($application->status !== KoifindApplication::STATUS_PENDING) {
            throw ValidationException::withMessages(['application' => 'Only pending applications can be accepted.']);
        }

        if ($request->status !== KoifindRequest::STATUS_PENDING) {
            throw ValidationException::withMessages(['application' => 'This job is not open for accepting applications.']);
        }

        DB::transaction(function () use ($request, $application) {
            $request = KoifindRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            $application = KoifindApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();

            if ($application->status !== KoifindApplication::STATUS_PENDING) {
                throw ValidationException::withMessages(['application' => 'Only pending applications can be accepted.']);
            }

            $application->update(['status' => KoifindApplication::STATUS_ACCEPTED]);

            $request->applications()
                ->where('id', '!=', $application->id)
                ->where('status', KoifindApplication::STATUS_PENDING)
                ->update(['status' => KoifindApplication::STATUS_REJECTED]);

            $updates = [
                'agent_id' => $application->user_id,
                'status' => KoifindRequest::STATUS_ASSIGNED,
                'assigned_at' => now(),
                'cancelled_at' => null,
                'completed_at' => null,
            ];

            if ($this->isNegotiable($request) && $application->offered_bounty !== null) {
                $updates['bounty'] = $application->offered_bounty;
            }

            $request->update($updates);
        });
    }

    public function rejectApplication(KoifindApplication $application): void
    {
        if ($application->status !== KoifindApplication::STATUS_PENDING) {
            throw ValidationException::withMessages(['application' => 'Only pending applications can be rejected.']);
        }

        $application->update(['status' => KoifindApplication::STATUS_REJECTED]);
    }

    public function assignAgent(KoifindRequest $request, User $agent, ?KoifindApplication $application = null): void
    {
        if ($request->user_id === $agent->id) {
            throw ValidationException::withMessages(['agent_id' => 'The request owner cannot be assigned as the hunter.']);
        }

        if (! in_array($request->status, [
            KoifindRequest::STATUS_PENDING,
            KoifindRequest::STATUS_ASSIGNED,
            KoifindRequest::STATUS_IN_PROGRESS,
        ], true)) {
            throw ValidationException::withMessages(['agent_id' => 'Only active jobs can be assigned.']);
        }

        if ($application !== null) {
            if ($application->koifind_request_id !== $request->id) {
                throw ValidationException::withMessages(['application_id' => 'This application does not belong to this job.']);
            }

            if ($application->user_id !== $agent->id) {
                throw ValidationException::withMessages(['application_id' => 'The application must belong to the selected hunter.']);
            }

            if ($application->status !== KoifindApplication::STATUS_PENDING) {
                throw ValidationException::withMessages(['application_id' => 'Only pending applications can be assigned.']);
            }
        }

        DB::transaction(function () use ($request, $agent, $application) {
            $request = KoifindRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();

            $request->applications()
                ->where('status', KoifindApplication::STATUS_ACCEPTED)
                ->where('user_id', '!=', $agent->id)
                ->update(['status' => KoifindApplication::STATUS_REJECTED]);

            $accepted = $application;

            if ($accepted === null) {
                $accepted = $request->applications()
                    ->where('user_id', $agent->id)
                    ->where('status', KoifindApplication::STATUS_PENDING)
                    ->latest('id')
                    ->first();
            }

            if ($accepted !== null) {
                $accepted->update(['status' => KoifindApplication::STATUS_ACCEPTED]);
            }

            $request->applications()
                ->where('status', KoifindApplication::STATUS_PENDING)
                ->when($accepted !== null, fn ($query) => $query->where('id', '!=', $accepted->id))
                ->update(['status' => KoifindApplication::STATUS_REJECTED]);

            $updates = [
                'agent_id' => $agent->id,
                'status' => KoifindRequest::STATUS_ASSIGNED,
                'assigned_at' => now(),
                'cancelled_at' => null,
                'completed_at' => null,
            ];

            if ($accepted !== null && $this->isNegotiable($request) && $accepted->offered_bounty !== null) {
                $updates['bounty'] = $accepted->offered_bounty;
            }

            $request->update($updates);
        });
    }

    public function cancel(KoifindRequest $request): void
    {
        if (! in_array($request->status, [
            KoifindRequest::STATUS_PENDING,
            KoifindRequest::STATUS_ASSIGNED,
            KoifindRequest::STATUS_IN_PROGRESS,
        ], true)) {
            throw ValidationException::withMessages(['status' => 'Only active jobs can be cancelled.']);
        }

        DB::transaction(function () use ($request) {
            $request = KoifindRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();

            $request->applications()
                ->where('status', KoifindApplication::STATUS_PENDING)
                ->update(['status' => KoifindApplication::STATUS_REJECTED]);

            $request->update([
                'status' => KoifindRequest::STATUS_CANCELLED,
                'cancelled_at' => now(),
            ]);
        });
    }

    public function complete(KoifindRequest $request): void
    {
        if (! in_array($request->status, [
            KoifindRequest::STATUS_ASSIGNED,
            KoifindRequest::STATUS_IN_PROGRESS,
        ], true)) {
            throw ValidationException::withMessages(['status' => 'Only assigned or in-progress jobs can be completed.']);
        }

        DB::transaction(function () use ($request) {
            $request = KoifindRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();

            $request->applications()
                ->where('status', KoifindApplication::STATUS_PENDING)
                ->update(['status' => KoifindApplication::STATUS_REJECTED]);

            $request->update([
                'status' => KoifindRequest::STATUS_COMPLETED,
                'completed_at' => now(),
            ]);
        });
    }

    public function updateStatus(KoifindRequest $request, string $status): void
    {
        if (! in_array($status, KoifindRequest::STATUSES, true)) {
            throw ValidationException::withMessages(['status' => 'Choose a valid status.']);
        }

        if (in_array($status, [KoifindRequest::STATUS_ASSIGNED, KoifindRequest::STATUS_IN_PROGRESS], true)
            && $request->agent_id === null) {
            throw ValidationException::withMessages(['status' => 'Assign a hunter before moving this job to that status.']);
        }

        DB::transaction(function () use ($request, $status) {
            $request = KoifindRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();

            if ($status === KoifindRequest::STATUS_PENDING) {
                $request->applications()
                    ->where('status', KoifindApplication::STATUS_ACCEPTED)
                    ->update(['status' => KoifindApplication::STATUS_PENDING]);

                $request->update([
                    'status' => KoifindRequest::STATUS_PENDING,
                    'agent_id' => null,
                    'assigned_at' => null,
                    'completed_at' => null,
                    'cancelled_at' => null,
                ]);

                return;
            }

            if (in_array($status, [KoifindRequest::STATUS_ASSIGNED, KoifindRequest::STATUS_IN_PROGRESS], true)) {
                $request->applications()
                    ->where('status', KoifindApplication::STATUS_ACCEPTED)
                    ->where('user_id', '!=', $request->agent_id)
                    ->update(['status' => KoifindApplication::STATUS_REJECTED]);

                $accepted = $request->applications()
                    ->where('user_id', $request->agent_id)
                    ->where('status', KoifindApplication::STATUS_PENDING)
                    ->latest('id')
                    ->first();

                if ($accepted !== null) {
                    $accepted->update(['status' => KoifindApplication::STATUS_ACCEPTED]);
                } else {
                    $accepted = $request->applications()
                        ->where('user_id', $request->agent_id)
                        ->where('status', KoifindApplication::STATUS_ACCEPTED)
                        ->latest('id')
                        ->first();
                }

                $request->applications()
                    ->where('status', KoifindApplication::STATUS_PENDING)
                    ->when($accepted !== null, fn ($query) => $query->where('id', '!=', $accepted->id))
                    ->update(['status' => KoifindApplication::STATUS_REJECTED]);

                $updates = [
                    'status' => $status,
                    'assigned_at' => $request->assigned_at ?? now(),
                    'completed_at' => null,
                    'cancelled_at' => null,
                ];

                if ($accepted !== null && $this->isNegotiable($request) && $accepted->offered_bounty !== null) {
                    $updates['bounty'] = $accepted->offered_bounty;
                }

                $request->update($updates);

                return;
            }

            $request->applications()
                ->where('status', KoifindApplication::STATUS_PENDING)
                ->update(['status' => KoifindApplication::STATUS_REJECTED]);

            if ($status === KoifindRequest::STATUS_COMPLETED) {
                $request->update([
                    'status' => KoifindRequest::STATUS_COMPLETED,
                    'completed_at' => $request->completed_at ?? now(),
                ]);
            } else {
                $request->update([
                    'status' => KoifindRequest::STATUS_CANCELLED,
                    'cancelled_at' => now(),
                ]);
            }
        });
    }

    public function addCandidate(KoifindRequest $request, array $data): KoifindCandidate
    {
        if (! in_array($request->status, [
            KoifindRequest::STATUS_ASSIGNED,
            KoifindRequest::STATUS_IN_PROGRESS,
        ], true)) {
            throw ValidationException::withMessages(['candidate' => 'Candidates can only be added to assigned or in-progress jobs.']);
        }

        return DB::transaction(function () use ($request, $data) {
            $candidate = $request->candidates()->create([
                'listing_id' => $data['listing_id'] ?? null,
                'description' => $data['description'] ?? null,
                'price' => $data['price'] ?? null,
                'address' => $data['address'] ?? null,
                'status' => KoifindCandidate::STATUS_PENDING,
            ]);

            if ($request->status === KoifindRequest::STATUS_ASSIGNED) {
                $request->update(['status' => KoifindRequest::STATUS_IN_PROGRESS]);
            }

            return $candidate;
        });
    }

    public function autoCancelOverdue(): int
    {
        if (! Schema::hasTable('koifind_requests') || ! Schema::hasTable('koifind_applications')) {
            return 0;
        }

        $overdue = KoifindRequest::query()
            ->whereIn('status', [
                KoifindRequest::STATUS_ASSIGNED,
                KoifindRequest::STATUS_IN_PROGRESS,
            ])
            ->whereHas('applications', function ($query) {
                $query->where('status', KoifindApplication::STATUS_ACCEPTED)
                    ->whereDate('completion_date', '<', today());
            })
            ->get();

        $count = 0;

        foreach ($overdue as $request) {
            $this->cancel($request);
            $count++;
        }

        return $count;
    }

    public const CONTACT_RESTRICTION_MESSAGE = 'This property was offered through your KoiFind request. Pay the bounty to unlock owner contact or message your hunter.';

    public function restrictedRequestForListing(Listing $listing, User $user): ?KoifindRequest
    {
        if (! Schema::hasTable('koifind_requests') || ! Schema::hasTable('koifind_candidates')) {
            return null;
        }

        return KoifindRequest::query()
            ->where('user_id', $user->id)
            ->whereNotNull('agent_id')
            ->where('agent_id', '!=', $user->id)
            ->whereNull('bounty_paid_at')
            ->whereIn('status', [
                KoifindRequest::STATUS_ASSIGNED,
                KoifindRequest::STATUS_IN_PROGRESS,
                KoifindRequest::STATUS_COMPLETED,
            ])
            ->whereHas('candidates', fn ($query) => $query->where('listing_id', $listing->id))
            ->first();
    }

    protected function isNegotiable(KoifindRequest $request): bool
    {
        return $request->bounty_negotiable || $request->bounty === null;
    }
}
