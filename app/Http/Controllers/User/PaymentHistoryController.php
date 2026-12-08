<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\Auth;

class PaymentHistoryController extends Controller
{
    /**
     * Show the authenticated user's payment transactions.
     */
    public function index()
    {
        $transactions = PaymentTransaction::where('user_id', Auth::id())
            ->latest()
            ->paginate(20);

        return view('dashboard.payments.index', compact('transactions'));
    }
}
