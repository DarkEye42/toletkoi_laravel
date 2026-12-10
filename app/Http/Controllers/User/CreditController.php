<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Concerns\HandlesPaymentInitiation;
use App\Http\Controllers\Controller;
use App\Models\CreditPackage;
use App\Models\CreditTransaction;
use App\Payments\GatewayManager;
use App\Services\CreditService;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class CreditController extends Controller
{
    use HandlesPaymentInitiation;

    public function index(CreditService $credits, GatewayManager $gateways)
    {
        $wallet = $credits->getWallet(Auth::user());
        $packages = CreditPackage::active()->ordered()->get();
        $recentTransactions = CreditTransaction::where('user_id', Auth::id())
            ->latest()
            ->limit(10)
            ->get();
        $availableGateways = $gateways->available();
        $defaultGateway = $gateways->defaultKey();

        return view('dashboard.credits', compact(
            'wallet',
            'packages',
            'recentTransactions',
            'availableGateways',
            'defaultGateway',
        ));
    }

    public function history()
    {
        $transactions = CreditTransaction::where('user_id', Auth::id())
            ->latest()
            ->paginate(20);

        return view('dashboard.credits-history', compact('transactions'));
    }

    public function checkout(Request $request, CreditPackage $package, PaymentService $payments, GatewayManager $gateways)
    {
        $data = $request->validate([
            'gateway' => ['required', 'string', Rule::in(array_keys($gateways->available()))],
            'promo_code' => ['nullable', 'string', 'max:40'],
        ]);

        ['transaction' => $payment, 'initiation' => $initiation] = $payments->checkoutCreditPackage(
            $request->user(),
            $package,
            $data['gateway'],
            $data['promo_code'] ?? null,
            $request->ip(),
        );

        return $this->paymentInitiationResponse($payment, $initiation);
    }
}
