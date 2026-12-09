<?php

namespace App\Http\Controllers;

use App\Exceptions\InvalidPaymentCallbackException;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class PaymentCallbackController extends Controller
{
    public function __invoke(Request $request, string $gateway, PaymentService $payments)
    {
        abort_unless(array_key_exists($gateway, config('payments.gateways', [])), 404);

        try {
            $payment = $payments->handleCallback($gateway, $request);
        } catch (InvalidPaymentCallbackException $e) {
            abort(400, $e->getMessage());
        }

        if ($request->user() && $request->user()->id === $payment->user_id) {
            return redirect()->route('dashboard.payments.show', $payment)
                ->with(
                    $payment->isCompleted() ? 'success' : 'error',
                    $payment->isCompleted() ? 'Payment confirmed.' : 'Payment was not completed.'
                );
        }

        return redirect('/login')->with('status', 'Payment processed. Sign in to view the receipt.');
    }
}
