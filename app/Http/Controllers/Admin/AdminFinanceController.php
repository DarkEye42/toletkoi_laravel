<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\PaymentTransaction;
use App\Models\RevenueEntry;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class AdminFinanceController extends Controller
{
    public function index(Request $request): View
    {
        $range = (int) $request->query('range', 30);

        if (! in_array($range, [7, 30, 90], true)) {
            $range = 30;
        }

        $from = now()->subDays($range)->startOfDay();
        $entries = RevenueEntry::where('recognized_at', '>=', $from);

        $gross = (float) (clone $entries)->sum('gross_amount');
        $fees = (float) (clone $entries)->sum('gateway_fee');
        $refunds = (float) (clone $entries)->sum('refund_amount');
        $net = (float) (clone $entries)->sum('net_amount');
        $count = (clone $entries)->count();
        $gpm = $gross > 0 ? round(($net / $gross) * 100, 1) : 0;

        $bySource = (clone $entries)
            ->selectRaw('source, SUM(gross_amount) as gross, SUM(net_amount) as net')
            ->groupBy('source')
            ->orderBy('source')
            ->get();

        $daily = (clone $entries)
            ->selectRaw('DATE(recognized_at) as day, SUM(net_amount) as net')
            ->groupBy('day')
            ->orderBy('day')
            ->get();

        $recentPayments = PaymentTransaction::with('user')->latest()->limit(20)->get();

        return view('admin.finance.index', compact(
            'range',
            'gross',
            'fees',
            'refunds',
            'net',
            'count',
            'gpm',
            'bySource',
            'daily',
            'recentPayments',
        ));
    }

    public function markPaid(Request $request, PaymentTransaction $paymentTransaction, PaymentService $payments): RedirectResponse
    {
        if ($paymentTransaction->gateway !== 'manual') {
            return back()->with('error', 'Only manual payments can be confirmed manually.');
        }

        try {
            $payments->markPaidManually($paymentTransaction, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        AuditLog::log(
            'payment.marked_paid',
            $paymentTransaction,
            ['status' => $paymentTransaction->status],
            ['status' => PaymentTransaction::SUCCESS],
            $request->user()->id
        );

        return back()->with('success', 'Payment marked paid.');
    }

    public function refund(Request $request, PaymentTransaction $paymentTransaction, PaymentService $payments): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $payments->refund(
                $paymentTransaction,
                (float) $data['amount'],
                $request->user(),
                $data['reason'] ?? null,
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->with('error', 'Refund could not be processed.');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Refund recorded.');
    }
}
