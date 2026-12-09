<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;

class PaymentHistoryController extends Controller
{
    /**
     * Show the authenticated user's payment transactions.
     */
    public function index()
    {
        $transactions = PaymentTransaction::where('user_id', Auth::id())
            ->with('payable')
            ->latest()
            ->paginate(20);

        return view('dashboard.payments.index', compact('transactions'));
    }

    /**
     * Show a single payment receipt/status page for its owner.
     */
    public function show(PaymentTransaction $paymentTransaction)
    {
        abort_unless($paymentTransaction->user_id === Auth::id(), 403);

        $paymentTransaction->load(['payable', 'revenueEntry']);

        $fakeUrl = null;
        if ($paymentTransaction->gateway === 'fake' && $paymentTransaction->isPending()) {
            $fakeUrl = URL::temporarySignedRoute('payments.callback', now()->addMinutes(30), [
                'gateway' => 'fake',
                'order_id' => $paymentTransaction->order_id,
            ]);
        }

        return view('dashboard.payments.show', compact('paymentTransaction', 'fakeUrl'));
    }
}
