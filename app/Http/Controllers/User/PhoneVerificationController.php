<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\PhoneOtp;
use App\Services\PhoneVerificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PhoneVerificationController extends Controller
{
    protected $phoneVerificationService;

    public function __construct(PhoneVerificationService $phoneVerificationService)
    {
        $this->phoneVerificationService = $phoneVerificationService;
    }

    public function send(Request $request)
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'regex:/^01[3-9]\d{8}$/'],
        ]);

        $user = Auth::user();

        $user->profile()->firstOrCreate();

        if (PhoneOtp::where('user_id', $user->id)
            ->where('last_sent_at', '>=', now()->subMinutes(60))
            ->exists()) {
            return back()->withErrors(['phone' => 'Please wait 60 seconds before requesting another code.']);
        }

        if (PhoneOtp::where('user_id', $user->id)
            ->where('last_sent_at', '>=', now()->subMinutes(15))
            ->count() >= 3) {
            return back()->withErrors(['phone' => 'You have exceeded the maximum number of SMS requests per 15 minutes.']);
        }

        $this->phoneVerificationService->send($user, $validated['phone']);

        return back()->with('success', 'Verification code sent.');
    }

    public function verify(Request $request)
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'regex:/^01[3-9]\d{8}$/'],
            'code' => ['required', 'string', 'size:6'],
        ]);

        $result = $this->phoneVerificationService->verify(Auth::user(), $validated['phone'], $validated['code']);

        if ($result) {
            return back()->with('success', 'Phone number verified successfully.');
        }

        return back()->withErrors(['code' => 'Invalid verification code.'])->withInput();
    }
}
