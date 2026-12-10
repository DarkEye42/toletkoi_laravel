<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Verification;
use App\Models\VerificationDocument;
use App\Models\VerificationType;
use App\Http\Controllers\Concerns\HandlesPaymentInitiation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Services\PaymentService;

class VerificationController extends Controller
{
    use HandlesPaymentInitiation;

    public function index()
    {
        $user = Auth::user();
        $verifications = Verification::where('user_id', $user->id)
            ->with(['verificationType', 'documents'])
            ->latest()
            ->get();
        $verificationTypes = VerificationType::where('is_active', true)
            ->where('kind', VerificationType::KIND_DOCUMENT)
            ->get();

        return view('dashboard.verification', compact('verifications', 'verificationTypes'));
    }

    public function submit(Request $request)
    {
        $validated = $request->validate([
            'verification_type_id' => ['required', Rule::exists('verification_types', 'id')->where('kind', VerificationType::KIND_DOCUMENT)],
            'document' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
        ]);

        $user = Auth::user();

        $existing = Verification::where('user_id', $user->id)
            ->where('verification_type_id', $validated['verification_type_id'])
            ->whereIn('status', ['pending', 'approved'])
            ->exists();

        if ($existing) {
            return back()->withErrors([
                'document' => 'You already have a pending or approved verification of this type.',
            ]);
        }

        $file = $validated['document'];

        // KYC documents are private by design: store them on the local disk
        // (not the public/storage symlink) with a random filename.
        $path = $file->store('verifications/'.$user->id, 'local');

        DB::transaction(function () use ($user, $validated, $file, $path) {
            $verification = Verification::create([
                'user_id' => $user->id,
                'verification_type_id' => $validated['verification_type_id'],
                'status' => 'pending',
                'metadata' => [
                    'submitted_ip' => request()->ip(),
                ],
            ]);

            VerificationDocument::create([
                'verification_id' => $verification->id,
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => (string) $file->getMimeType(),
                'size' => (int) $file->getSize(),
            ]);
        });

        return back()->with('success', 'Verification document submitted! It will be reviewed within 24-48 hours.');
    }

    public function checkout(Request $request, VerificationType $verificationType, PaymentService $payments): \Illuminate\Http\RedirectResponse
    {
        $data = $request->validate([
            'gateway' => ['required', 'string'],
        ]);

        ['transaction' => $payment, 'initiation' => $initiation] = $payments->checkoutVerification(
            $request->user(),
            $verificationType,
            $data['gateway'],
            $request->ip(),
        );

        return $this->paymentInitiationResponse($payment, $initiation);
    }
}