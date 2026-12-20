<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\KoiFindRequest as KoiFindFormRequest;
use App\Models\Conversation;
use App\Models\KoifindApplication;
use App\Models\KoifindRequest;
use App\Models\PropertyType;
use App\Payments\GatewayManager;
use App\Services\KoifindWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class KoiFindController extends Controller
{
    public function index(): RedirectResponse
    {
        $this->ensureTableExists();

        return redirect()->route('dashboard.koifind.posts');
    }

    public function create(): View
    {
        $this->ensureTableExists();

        $propertyTypes = PropertyType::orderBy('name')->get();

        return view('dashboard.koifind.create', compact('propertyTypes'));
    }

    public function store(KoiFindFormRequest $request): RedirectResponse
    {
        $this->ensureTableExists();

        $validated = $request->validated();
        $negotiable = $request->boolean('bounty_negotiable');

        $koifind = KoifindRequest::create([
            'user_id' => Auth::id(),
            'status' => KoifindRequest::STATUS_PENDING,
            'criteria' => [
                'title' => $validated['title'],
                'property_type_id' => $validated['property_type_id'] ?? null,
                'listing_type' => $validated['listing_type'],
                'bedrooms' => $validated['bedrooms'] ?? null,
            ],
            'budget_min' => $validated['budget_min'] ?? null,
            'budget_max' => $validated['budget_max'] ?? null,
            'bounty' => $negotiable ? null : $validated['bounty'],
            'bounty_negotiable' => $negotiable,
            'preferred_area' => $validated['preferred_area'] ?? null,
            'preferred_date' => $validated['preferred_date'] ?? null,
            'notes' => $validated['description'] ?? null,
        ]);

        return redirect()->route('dashboard.koifind.show', $koifind)
            ->with('success', 'KoiFind request created! Hunters can now apply to your job.');
    }

    public function posts(Request $request): View
    {
        $this->ensureTableExists();

        $status = (string) $request->input('status', '');
        if (! in_array($status, KoifindRequest::STATUSES, true)) {
            $status = '';
        }

        $requests = KoifindRequest::query()
            ->where('user_id', Auth::id())
            ->withCount(['applications', 'candidates'])
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('dashboard.koifind.posts', [
            'requests' => $requests,
            'currentStatus' => $status,
        ]);
    }

    public function offers(Request $request): View
    {
        $this->ensureTableExists();

        $status = (string) $request->input('status', '');
        if (! in_array($status, KoifindApplication::STATUSES, true)) {
            $status = '';
        }

        $applications = KoifindApplication::query()
            ->whereHas('koifindRequest', fn ($query) => $query->where('user_id', Auth::id()))
            ->with(['koifindRequest', 'user'])
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('dashboard.koifind.offers', [
            'applications' => $applications,
            'currentStatus' => $status,
        ]);
    }

    public function show(KoifindRequest $koifindRequest, GatewayManager $gateways)
    {
        $this->ensureTableExists();

        abort_unless($koifindRequest->user_id === Auth::id(), 403);

        $koifindRequest->load(['candidates.listing', 'agent', 'applications.user']);

        return view('dashboard.koifind.show', [
            'koifind' => $koifindRequest,
            'gateways' => $gateways->available(),
            'defaultGateway' => $gateways->defaultKey(),
        ]);
    }

    public function cancel(Request $request, KoifindRequest $koifindRequest, KoifindWorkflowService $workflow): RedirectResponse
    {
        abort_unless((int) $koifindRequest->user_id === (int) $request->user()->id, 403);

        try {
            $workflow->cancel($koifindRequest);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return redirect()
            ->route('dashboard.koifind.show', $koifindRequest)
            ->with('success', 'KoiFind request cancelled.');
    }

    public function complete(Request $request, KoifindRequest $koifindRequest, KoifindWorkflowService $workflow): RedirectResponse
    {
        abort_unless((int) $koifindRequest->user_id === (int) $request->user()->id, 403);

        try {
            $workflow->complete($koifindRequest);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return redirect()
            ->route('dashboard.koifind.show', $koifindRequest)
            ->with('success', 'KoiFind request marked as completed.');
    }

    public function contactHunter(Request $request, KoifindRequest $koifindRequest): RedirectResponse
    {
        abort_unless((int) $koifindRequest->user_id === (int) $request->user()->id, 403);

        if ($koifindRequest->agent_id === null) {
            return back()->withErrors([
                'agent' => 'Assign a hunter before contacting them.',
            ]);
        }

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
            'candidate_id' => ['nullable', 'integer'],
        ]);

        $listingId = null;

        if (! empty($validated['candidate_id'])) {
            $candidate = $koifindRequest->candidates()
                ->whereKey($validated['candidate_id'])
                ->first();

            if ($candidate === null) {
                throw ValidationException::withMessages([
                    'candidate_id' => 'The selected candidate does not belong to this job.',
                ]);
            }

            $listingId = $candidate->listing_id;
        }

        $participants = [$request->user()->id, $koifindRequest->agent_id];
        sort($participants);

        $conversation = Conversation::firstOrCreate(
            [
                'listing_id' => $listingId,
                'participant_one_id' => $participants[0],
                'participant_two_id' => $participants[1],
            ],
            ['last_message_at' => now()]
        );

        $conversation->messages()->create([
            'sender_id' => $request->user()->id,
            'body' => $validated['body'],
        ]);

        $conversation->update(['last_message_at' => now()]);

        return redirect()
            ->route('dashboard.messages.show', $conversation)
            ->with('success', 'Message sent to your hunter.');
    }

    private function ensureTableExists(): void
    {
        abort_unless(Schema::hasTable('koifind_requests'), 404);
    }
}
