<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\KoifindApplication;
use App\Models\KoifindRequest;
use App\Services\KoifindWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class KoiFindApplicationController extends Controller
{
    public function __construct(private readonly KoifindWorkflowService $workflow) {}

    public function accept(Request $request, KoifindRequest $koifindRequest, KoifindApplication $application): RedirectResponse
    {
        $this->authorizeOwner($request, $koifindRequest);

        abort_unless((int) $application->koifind_request_id === (int) $koifindRequest->id, 404);

        try {
            $this->workflow->acceptApplication($koifindRequest, $application);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return redirect()
            ->route('dashboard.koifind.show', $koifindRequest)
            ->with('success', 'Application accepted. The hunter is now assigned to this job.');
    }

    public function reject(Request $request, KoifindRequest $koifindRequest, KoifindApplication $application): RedirectResponse
    {
        $this->authorizeOwner($request, $koifindRequest);

        abort_unless((int) $application->koifind_request_id === (int) $koifindRequest->id, 404);

        try {
            $this->workflow->rejectApplication($application);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return redirect()
            ->route('dashboard.koifind.show', $koifindRequest)
            ->with('success', 'Application rejected.');
    }

    private function authorizeOwner(Request $request, KoifindRequest $koifindRequest): void
    {
        abort_unless((int) $koifindRequest->user_id === (int) $request->user()->id, 403);
    }
}
