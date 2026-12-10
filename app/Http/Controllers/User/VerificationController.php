<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Concerns\HandlesPaymentInitiation;
use App\Http\Controllers\Controller;
use App\Models\SelfDeclaration;
use App\Models\Verification;
use App\Models\VerificationDocument;
use App\Models\VerificationType;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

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

    public function evidence(Request $request, Verification $verification): RedirectResponse
    {
        abort_unless($verification->user_id === $request->user()->id, 404);

        $validated = $request->validate([
            'documents' => ['required', 'array', 'min:1'],
            'documents.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'geo_lat' => ['nullable', 'numeric'],
            'geo_lng' => ['nullable', 'numeric'],
            'geo_address' => ['nullable', 'string', 'max:255'],
        ]);

        $user = Auth::user();

        foreach ($validated['documents'] as $file) {
            $path = $file->store('verifications/'.$user->id, 'local');

            VerificationDocument::create([
                'verification_id' => $verification->id,
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => (string) $file->getMimeType(),
                'size' => (int) $file->getSize(),
            ]);
        }

        if (isset($validated['geo_lat'], $validated['geo_lng'])) {
            $verification->metadata = array_merge(
                $verification->metadata ?? [],
                [
                    'geo_lat' => $validated['geo_lat'],
                    'geo_lng' => $validated['geo_lng'],
                    'geo_address' => $validated['geo_address'] ?? '',
                ]
            );
            $verification->save();
        }

        return back()->with('success', 'Evidence uploaded! It will be reviewed within 24-48 hours.');
    }

    public function checkout(Request $request, VerificationType $verificationType, PaymentService $payments): RedirectResponse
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

    public function storeSelfDeclaration(Request $request)
    {
        $user = Auth::user();

        $existing = SelfDeclaration::where('user_id', $user->id)->exists();

        if ($existing) {
            return back()->withErrors([
                'document' => 'You already have a self declaration on file.',
            ]);
        }

        $validated = $request->validate([
            'document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $file = $validated['document'];

        $path = $file->store('self-declarations/'.$user->id, 'local');

        SelfDeclaration::create([
            'user_id' => $user->id,
            'document_path' => $path,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Self declaration submitted for review. It will be reviewed within 24-48 hours.');
    }
}
