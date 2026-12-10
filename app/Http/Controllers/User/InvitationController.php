<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\CreditTransaction;
use App\Models\Referral;
use App\Models\ReferralClick;
use App\Models\ReferralCode;

class InvitationController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $code = ReferralCode::forUser($user);

        $clicks = ReferralClick::where('referral_code_id', $code->id)->count();

        $referred = Referral::where('referrer_id', $user->id)->count();

        $credits = CreditTransaction::where('user_id', $user->id)
            ->where('reference_type', Referral::class)
            ->sum('amount');

        return view('dashboard.invitations.index', [
            'code' => $code,
            'clicks' => $clicks,
            'referred' => $referred,
            'credits' => $credits,
        ]);
    }
}
