<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SelfDeclaration;
use App\Models\Verification;
use App\Models\VerificationDocument;
use App\Notifications\VerificationReviewedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class AdminVerificationController extends Controller
{
    public function index(Request $request)
    {
        $verifications = Verification::query()
            ->with(['user', 'verificationType', 'documents'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $counts = [
            'pending' => Verification::where('status', 'pending')->count(),
            'approved' => Verification::where('status', 'approved')->count(),
            'rejected' => Verification::where('status', 'rejected')->count(),
        ];

        return view('admin.verifications.index', compact('verifications', 'counts'));
    }

    /**
     * Stream a private KYC document to an authorised admin.
     */
    public function download(Verification $verification, VerificationDocument $document)
    {
        if ($document->verification_id !== $verification->id) {
            abort(404);
        }

        if (! Storage::disk('local')->exists($document->path)) {
            abort(404);
        }

        return Storage::disk('local')->download($document->path, $document->original_name);
    }

    public function approve(Verification $verification)
    {
        if ($verification->status !== 'pending') {
            return back()->withErrors(['verification' => 'Only pending verifications can be approved.']);
        }

        DB::transaction(function () use ($verification) {
            $verification->update([
                'status' => 'approved',
                'verified_at' => now(),
                'verified_by' => (string) request()->user()->id,
                'rejection_reason' => null,
                'expires_at' => now()->addYear(),
            ]);

            if ($verification->verificationType?->slug === 'nid') {
                $verification->user?->profile?->update(['nid_verified_at' => now()]);
            }

            AuditLog::log('verification.approved', $verification, null, [
                'status' => 'approved',
                'verified_by' => request()->user()->id,
            ], request()->user()->id);
        });

        $this->notifyOwner($verification, true);

        return back()->with('success', 'Verification approved.');
    }

    public function reject(Request $request, Verification $verification)
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        if ($verification->status !== 'pending') {
            return back()->withErrors(['verification' => 'Only pending verifications can be rejected.']);
        }

        DB::transaction(function () use ($verification, $validated) {
            $verification->update([
                'status' => 'rejected',
                'verified_by' => (string) request()->user()->id,
                'rejection_reason' => $validated['rejection_reason'],
            ]);

            AuditLog::log('verification.rejected', $verification, null, [
                'status' => 'rejected',
                'rejection_reason' => $validated['rejection_reason'],
            ], request()->user()->id);
        });

        $this->notifyOwner($verification, false);

        return back()->with('success', 'Verification rejected.');
    }

    public function approveSelfDeclaration($selfDeclarationId)
    {
        if (! request()->user()->can('manage verifications')) {
            abort(403);
        }

        $declaration = SelfDeclaration::findOrFail($selfDeclarationId);

        DB::transaction(function () use ($declaration) {
            $declaration->approve('Approved by admin', request()->user()->id);

            $user = $declaration->user;

            $type = $user->verifications()
                ->whereHas('verificationType', fn ($q) => $q->where('kind', 'tier'))
                ->where('verifications.status', 'approved')
                ->latest()
                ->first();

            if (! $type) {
                return;
            }

            $type->slug; // just to have it available
        });

        return back()->with('success', 'Self declaration approved.');
    }

    public function rejectSelfDeclaration($selfDeclarationId, Request $request)
    {
        if (! request()->user()->can('manage verifications')) {
            abort(403);
        }

        $declaration = SelfDeclaration::findOrFail($selfDeclarationId);

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($declaration, $validated) {
            $declaration->reject($validated['rejection_reason'], request()->user()->id);
        });

        return back()->with('success', 'Self declaration rejected.');
    }

    protected function notifyOwner(Verification $verification, bool $approved): void
    {
        $owner = $verification->user;

        if (! $owner) {
            return;
        }

        try {
            $owner->notify(new VerificationReviewedNotification($verification, $approved));
        } catch (\Throwable $e) {
            Log::warning('Verification review notification failed.', [
                'verification_id' => $verification->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
