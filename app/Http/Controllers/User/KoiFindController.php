<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\KoiFindRequest as KoiFindFormRequest;
use App\Models\KoifindApplication;
use App\Models\KoifindRequest;
use App\Models\PropertyType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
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

    public function show(KoifindRequest $koifindRequest)
    {
        $this->ensureTableExists();

        abort_unless($koifindRequest->user_id === Auth::id(), 403);

        $koifindRequest->load(['candidates.listing', 'agent', 'applications.user']);

        return view('dashboard.koifind.show', ['koifind' => $koifindRequest]);
    }

    private function ensureTableExists(): void
    {
        abort_unless(Schema::hasTable('koifind_requests'), 404);
    }
}
