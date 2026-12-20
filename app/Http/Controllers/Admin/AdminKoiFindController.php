<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KoifindRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AdminKoiFindController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(Schema::hasTable('koifind_requests'), 404);

        $status = (string) $request->input('status', '');
        if (! in_array($status, KoifindRequest::STATUSES, true)) {
            $status = '';
        }

        $term = trim((string) $request->input('q', ''));

        $requests = KoifindRequest::query()
            ->with(['user', 'agent'])
            ->withCount('candidates')
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($term !== '', function ($query) use ($term) {
                $query->where(function ($sub) use ($term) {
                    $sub->where('criteria->title', 'like', "%{$term}%")
                        ->orWhere('preferred_area', 'like', "%{$term}%")
                        ->orWhere('notes', 'like', "%{$term}%")
                        ->orWhereHas('user', fn ($user) => $user
                            ->where('name', 'like', "%{$term}%")
                            ->orWhere('email', 'like', "%{$term}%"));
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $statusCounts = KoifindRequest::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $counts = ['all' => (int) $statusCounts->sum()];
        foreach (KoifindRequest::STATUSES as $statusKey) {
            $counts[$statusKey] = (int) ($statusCounts[$statusKey] ?? 0);
        }

        return view('admin.koifind.index', [
            'requests' => $requests,
            'counts' => $counts,
            'currentStatus' => $status,
        ]);
    }

    public function show(KoifindRequest $koifindRequest): View
    {
        abort_unless(Schema::hasTable('koifind_requests'), 404);

        $koifindRequest->load(['user', 'agent', 'candidates.listing', 'shortlists']);

        return view('admin.koifind.show', ['koifind' => $koifindRequest]);
    }
}
