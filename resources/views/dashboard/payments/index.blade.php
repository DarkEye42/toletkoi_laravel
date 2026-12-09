@extends('layouts.dashboard')

@section('title', 'Payment History')
@section('header', 'Payment History')

@section('content')
<div class="space-y-6">
    <div class="card">
        <div class="card-body">
            <h4 class="text-xl font-bold text-dark">Payment History</h4>
            <p class="text-sm text-muted mt-1 mb-0">Credit purchases, subscriptions and other payments on your account.</p>
        </div>
    </div>

    <div class="card">
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Type</th>
                        <th>Gateway</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $transaction)
                        <tr>
                            <td class="font-semibold text-dark text-sm">
                                <a href="{{ route('dashboard.payments.show', $transaction) }}" class="hover:text-primary">
                                    {{ $transaction->order_id }}
                                </a>
                            </td>
                            <td class="text-muted">{{ ucfirst(str_replace('_', ' ', $transaction->type)) }}</td>
                            <td class="text-muted">{{ ucfirst(str_replace('_', ' ', $transaction->gateway)) }}</td>
                            <td class="font-bold text-dark">৳{{ number_format($transaction->amount) }}</td>
                            <td>
                                <span class="badge {{ $transaction->statusBadgeClass() }}">
                                    {{ $transaction->statusLabel() }}
                                </span>
                            </td>
                            <td class="text-muted">{{ $transaction->created_at->format('M j, Y') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-10">No payments yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($transactions->hasPages())
            <div class="p-4">{{ $transactions->links() }}</div>
        @endif
    </div>
</div>
@endsection
