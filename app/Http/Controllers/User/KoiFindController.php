<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\KoiFindRequest as KoiFindFormRequest;
use App\Models\KoifindRequest;
use App\Models\PropertyType;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class KoiFindController extends Controller
{
    public function index()
    {
        $this->ensureTableExists();

        $requests = KoifindRequest::where('user_id', Auth::id())
            ->withCount('candidates')
            ->latest()
            ->paginate(10);

        $propertyTypes = PropertyType::orderBy('name')->get();

        return view('dashboard.koifind.index', compact('requests', 'propertyTypes'));
    }

    public function store(KoiFindFormRequest $request)
    {
        $this->ensureTableExists();

        $validated = $request->validated();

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
            'preferred_area' => $validated['preferred_area'] ?? null,
            'preferred_date' => $validated['preferred_date'] ?? null,
            'notes' => $validated['description'] ?? null,
        ]);

        return redirect()->route('dashboard.koifind.show', $koifind)
            ->with('success', 'KoiFind request created! Agents will contact you with matching properties.');
    }

    public function show(KoifindRequest $koifindRequest)
    {
        $this->ensureTableExists();

        abort_unless($koifindRequest->user_id === Auth::id(), 403);

        $koifindRequest->load(['candidates.listing', 'agent']);

        return view('dashboard.koifind.show', ['koifind' => $koifindRequest]);
    }

    private function ensureTableExists(): void
    {
        abort_unless(Schema::hasTable('koifind_requests'), 404);
    }
}
