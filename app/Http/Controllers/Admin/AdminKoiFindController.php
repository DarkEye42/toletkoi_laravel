<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KoifindApplication;
use App\Models\KoifindRequest;
use App\Models\User;
use App\Services\KoifindWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminKoiFindController extends Controller
{
    public function __construct(
        protected KoifindWorkflowService $workflow,
    ) {}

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
            ->withCount(['candidates', 'applications'])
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

        $koifindRequest->load(['user', 'agent', 'applications.user', 'candidates.listing', 'shortlists']);

        $agentUsers = User::query()
            ->whereHas('roles', fn ($query) => $query->where('name', 'Agent'))
            ->orderBy('name')
            ->get();

        return view('admin.koifind.show', [
            'koifind' => $koifindRequest,
            'agentUsers' => $agentUsers,
            'pendingApplications' => $koifindRequest->applications
                ->where('status', KoifindApplication::STATUS_PENDING)
                ->values(),
        ]);
    }

    public function acceptApplication(KoifindRequest $koifindRequest, KoifindApplication $application): RedirectResponse
    {
        abort_unless(Schema::hasTable('koifind_requests'), 404);
        abort_if((int) $application->koifind_request_id !== (int) $koifindRequest->id, 404);

        return $this->handleWorkflow(
            fn () => $this->workflow->acceptApplication($koifindRequest, $application),
            $koifindRequest,
            'Application accepted and hunter assigned.'
        );
    }

    public function rejectApplication(KoifindRequest $koifindRequest, KoifindApplication $application): RedirectResponse
    {
        abort_unless(Schema::hasTable('koifind_requests'), 404);
        abort_if((int) $application->koifind_request_id !== (int) $koifindRequest->id, 404);

        return $this->handleWorkflow(
            fn () => $this->workflow->rejectApplication($application),
            $koifindRequest,
            'Application rejected.'
        );
    }

    public function assign(Request $request, KoifindRequest $koifindRequest): RedirectResponse
    {
        abort_unless(Schema::hasTable('koifind_requests'), 404);

        $validated = $request->validate([
            'agent_id' => ['required', 'integer', 'exists:users,id'],
            'application_id' => ['nullable', 'integer'],
        ]);

        $agent = User::findOrFail($validated['agent_id']);
        $application = null;

        if (! empty($validated['application_id'])) {
            $application = $koifindRequest->applications()
                ->whereKey($validated['application_id'])
                ->first();

            if ($application === null) {
                throw ValidationException::withMessages([
                    'application_id' => 'This application does not belong to this job.',
                ]);
            }
        }

        return $this->handleWorkflow(
            fn () => $this->workflow->assignAgent($koifindRequest, $agent, $application),
            $koifindRequest,
            'Hunter assigned.'
        );
    }

    public function updateStatus(Request $request, KoifindRequest $koifindRequest): RedirectResponse
    {
        abort_unless(Schema::hasTable('koifind_requests'), 404);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(KoifindRequest::STATUSES)],
        ]);

        return $this->handleWorkflow(
            fn () => $this->workflow->updateStatus($koifindRequest, $validated['status']),
            $koifindRequest,
            'Request status updated.'
        );
    }

    public function updateBounty(Request $request, KoifindRequest $koifindRequest): RedirectResponse
    {
        abort_unless(Schema::hasTable('koifind_requests'), 404);

        $max = $koifindRequest->bounty_negotiable ? 10000 : 1000000;

        $validated = $request->validate([
            'bounty' => ['required', 'numeric', 'min:600', 'max:'.$max],
        ]);

        $koifindRequest->update(['bounty' => $validated['bounty']]);

        return redirect()
            ->route('admin.koifind.show', $koifindRequest)
            ->with('success', 'Bounty updated.');
    }

    public function destroy(KoifindRequest $koifindRequest): RedirectResponse
    {
        abort_unless(Schema::hasTable('koifind_requests'), 404);

        $koifindRequest->delete();

        return redirect()
            ->route('admin.koifind.index')
            ->with('success', 'KoiFind request deleted.');
    }

    protected function handleWorkflow(callable $callback, KoifindRequest $koifindRequest, string $success): RedirectResponse
    {
        try {
            $callback();
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()
            ->route('admin.koifind.show', $koifindRequest)
            ->with('success', $success);
    }
}
