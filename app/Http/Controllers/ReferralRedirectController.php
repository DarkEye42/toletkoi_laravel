<?php

namespace App\Http\Controllers;

use App\Models\ReferralClick;
use App\Models\ReferralCode;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ReferralRedirectController extends Controller
{
    public function __invoke(string $code)
    {
        $referralCode = ReferralCode::where('code', $code)
            ->where('is_active', true)
            ->whereNull('expires_at')
            ->first();

        if ($referralCode) {
            $request = Request::createFromGlobals();
            ReferralClick::create([
                'user_id' => auth()?->id(),
                'referral_code_id' => $referralCode->id,
                'ip_address' => $request->ip(),
                'user_agent' => $request->header('User-Agent'),
                'session_hash' => hash('sha256', $request->ip().$request->header('User-Agent').session_id()),
            ]);

            session(['referral.code' => $referralCode->code]);
        }

        return redirect()->route('register');
    }
}
