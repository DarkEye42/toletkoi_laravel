<?php

namespace App\Http\Controllers;

use App\Models\KoifindRequest;
use App\Models\Listing;
use App\Payments\GatewayManager;
use App\Services\KoifindWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class JobFeedController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(Schema::hasTable('koifind_requests'), 404);

        $filters = [
            'q' => trim((string) $request->input('q', '')),
            'listing_type' => (string) $request->input('listing_type', ''),
            'bedrooms' => (string) $request->input('bedrooms', ''),
            'area' => trim((string) $request->input('area', '')),
            'min_budget' => (string) $request->input('min_budget', ''),
            'max_budget' => (string) $request->input('max_budget', ''),
            'min_bounty' => (string) $request->input('min_bounty', ''),
            'max_bounty' => (string) $request->input('max_bounty', ''),
            'sort' => (string) $request->input('sort', 'latest'),
        ];

        if (! in_array($filters['listing_type'], ['rent', 'sale', 'sublet', 'shared'], true)) {
            $filters['listing_type'] = '';
        }

        if (! in_array($filters['sort'], ['latest', 'bounty_high', 'bounty_low'], true)) {
            $filters['sort'] = 'latest';
        }

        $query = KoifindRequest::query()
            ->where('status', KoifindRequest::STATUS_PENDING)
            ->withCount('applications');

        if ($filters['q'] !== '') {
            $term = '%'.$filters['q'].'%';
            $query->where(function ($builder) use ($term) {
                $builder->where('criteria->title', 'like', $term)
                    ->orWhere('preferred_area', 'like', $term)
                    ->orWhere('notes', 'like', $term);
            });
        }

        if ($filters['listing_type'] !== '') {
            $query->where('criteria->listing_type', $filters['listing_type']);
        }

        if ($filters['bedrooms'] !== '' && is_numeric($filters['bedrooms'])) {
            $query->where('criteria->bedrooms', (int) $filters['bedrooms']);
        }

        if ($filters['area'] !== '') {
            $query->where('preferred_area', 'like', '%'.$filters['area'].'%');
        }

        if ($filters['min_budget'] !== '' && is_numeric($filters['min_budget'])) {
            $minBudget = (float) $filters['min_budget'];
            $query->where(function ($builder) use ($minBudget) {
                $builder->whereNull('budget_max')->orWhere('budget_max', '>=', $minBudget);
            });
        }

        if ($filters['max_budget'] !== '' && is_numeric($filters['max_budget'])) {
            $maxBudget = (float) $filters['max_budget'];
            $query->where(function ($builder) use ($maxBudget) {
                $builder->whereNull('budget_min')->orWhere('budget_min', '<=', $maxBudget);
            });
        }

        if ($filters['min_bounty'] !== '' && is_numeric($filters['min_bounty'])) {
            $query->whereNotNull('bounty')->where('bounty', '>=', (float) $filters['min_bounty']);
        }

        if ($filters['max_bounty'] !== '' && is_numeric($filters['max_bounty'])) {
            $query->whereNotNull('bounty')->where('bounty', '<=', (float) $filters['max_bounty']);
        }

        match ($filters['sort']) {
            'bounty_high' => $query->orderByDesc('bounty')->latest('id'),
            'bounty_low' => $query->orderBy('bounty')->latest('id'),
            default => $query->latest('id'),
        };

        $jobs = $query->paginate(12)->withQueryString();

        $hasFilters = collect($filters)
            ->except('sort')
            ->contains(fn ($value) => $value !== '');

        return view('jobs.index', [
            'jobs' => $jobs,
            'filters' => $filters,
            'hasFilters' => $hasFilters,
        ]);
    }

    public function show(string $slug, KoifindRequest $koifindRequest, GatewayManager $gateways): View
    {
        abort_unless(Schema::hasTable('koifind_requests'), 404);

        abort_if(
            $koifindRequest->slug !== $slug || $koifindRequest->status === KoifindRequest::STATUS_CANCELLED,
            404
        );

        $koifindRequest->load(['user', 'agent', 'candidates.listing', 'applications.user']);

        $viewer = Auth::user();
        $isOwner = (int) $koifindRequest->user_id === (int) $viewer->id;
        $myApplication = $koifindRequest->applications->first(
            fn ($application) => (int) $application->user_id === (int) $viewer->id
        );
        $isAssignedHunter = (int) $koifindRequest->agent_id === (int) $viewer->id;

        $relatedJobs = KoifindRequest::query()
            ->where('status', KoifindRequest::STATUS_PENDING)
            ->where('id', '!=', $koifindRequest->id)
            ->orderByRaw('CASE WHEN preferred_area = ? THEN 0 ELSE 1 END', [$koifindRequest->preferred_area])
            ->latest('id')
            ->limit(4)
            ->get();

        $myListings = $isAssignedHunter
            ? Listing::query()->where('user_id', $viewer->id)->published()->latest()->get()
            : collect();

        return view('jobs.show', [
            'koifind' => $koifindRequest,
            'isOwner' => $isOwner,
            'myApplication' => $myApplication,
            'isAssignedHunter' => $isAssignedHunter,
            'relatedJobs' => $relatedJobs,
            'myListings' => $myListings,
            'gateways' => $gateways->available(),
            'defaultGateway' => $gateways->defaultKey(),
        ]);
    }

    public function apply(Request $request, KoifindRequest $koifindRequest, KoifindWorkflowService $workflow): RedirectResponse
    {
        abort_unless(
            Schema::hasTable('koifind_requests') && Schema::hasTable('koifind_applications'),
            404
        );

        abort_if((int) $koifindRequest->user_id === (int) $request->user()->id, 403);

        $isNegotiable = $koifindRequest->bounty_negotiable || $koifindRequest->bounty === null;

        $validated = $request->validate([
            'message' => ['nullable', 'string', 'max:1000'],
            'completion_date' => ['required', 'date', 'after_or_equal:today'],
            'offered_bounty' => $isNegotiable
                ? ['required', 'numeric', 'min:600', 'max:10000']
                : ['nullable', 'numeric'],
        ]);

        try {
            $workflow->apply($koifindRequest, $request->user(), [
                'message' => $validated['message'] ?? null,
                'completion_date' => $validated['completion_date'],
                'offered_bounty' => $isNegotiable ? $validated['offered_bounty'] : null,
            ]);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return redirect()
            ->to($koifindRequest->getUrl())
            ->with('success', 'Application submitted! The job owner will review your offer.');
    }

    public function storeCandidate(Request $request, KoifindRequest $koifindRequest, KoifindWorkflowService $workflow): RedirectResponse
    {
        abort_unless(
            Schema::hasTable('koifind_requests') && Schema::hasTable('koifind_candidates'),
            404
        );

        abort_unless((int) $koifindRequest->agent_id === (int) $request->user()->id, 403);

        if (! in_array($koifindRequest->status, [
            KoifindRequest::STATUS_ASSIGNED,
            KoifindRequest::STATUS_IN_PROGRESS,
        ], true)) {
            return back()->withErrors([
                'candidate' => 'Candidates can only be added to assigned or in-progress jobs.',
            ]);
        }

        $validated = $request->validate([
            'description' => ['required', 'string', 'max:2000'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'address' => ['nullable', 'string', 'max:255'],
            'listing_id' => ['nullable', 'integer'],
        ]);

        if (! empty($validated['listing_id'])) {
            $listing = Listing::query()
                ->whereKey($validated['listing_id'])
                ->where('user_id', $request->user()->id)
                ->first();

            if ($listing === null || ! $listing->isPublished()) {
                throw ValidationException::withMessages([
                    'listing_id' => 'Choose one of your active listings.',
                ]);
            }
        }

        try {
            $workflow->addCandidate($koifindRequest, $validated);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return redirect()
            ->to($koifindRequest->getUrl())
            ->with('success', 'Candidate property submitted.');
    }
}
