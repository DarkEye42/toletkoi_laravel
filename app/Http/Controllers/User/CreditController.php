<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\CreditWallet;
use App\Models\CreditTransaction;
use App\Models\CreditPackage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CreditController extends Controller
{
    public function index()
    {
        $wallet = CreditWallet::where('user_id', Auth::id())->firstOrCreate(['user_id' => Auth::id()]);
        $packages = CreditPackage::where('is_active', true)->orderBy('price', 'asc')->get();
        $recentTransactions = CreditTransaction::where('user_id', Auth::id())
            ->latest()
            ->limit(10)
            ->get();

        return view('dashboard.credits', compact('wallet', 'packages', 'recentTransactions'));
    }

    public function history()
    {
        $transactions = CreditTransaction::where('user_id', Auth::id())
            ->latest()
            ->paginate(20);

        return view('dashboard.credits-history', compact('transactions'));
    }

    public function purchase(Request $request, CreditPackage $package)
    {
        if (!$package->is_active) {
            return back()->withErrors(['error' => 'This package is no longer available.']);
        }

        // Online payment gateways (bKash/Nagad/SSLCommerz) are not yet active
        // in Phase 1. Reject unverified credit top-ups instead of issuing
        // credits without a verified gateway callback.
        return back()->with('error', 'Online credit purchases are temporarily unavailable while payment gateway integration is being finalized. Please contact support to top up your wallet.');
    }
}
