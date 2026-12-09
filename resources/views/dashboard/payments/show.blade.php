@extends('layouts.dashboard')

@section('title', 'Payment Status')
@section('header', 'Payment Status')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    @if(session('success'))
        <div class="rounded-xl border border-green-200 bg-green-50 px-5 py-4 text-sm text-green-800">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-800">{{ session('error') }}</div>
    @endif
    @if(session('status'))
        <div class="rounded-xl border border-blue-200 bg-blue-50 px-5 py-4 text-sm text-blue-800">{{ session('status') }}</div>
    @endif

    <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-sm text-muted">Order</p>
                <p class="font-mono text-lg font-bold text-dark">{{ $paymentTransaction->order_id }}</p>
            </div>
            @php
                $status = strtoupper($paymentTransaction->status);
                $badge = match ($status) {
                    'SUCCESS' => 'bg-green-100 text-green-800',
                    'FAILED', 'CANCELLED' => 'bg-red-100 text-red-800',
                    'REFUNDED', 'PARTIALLY_REFUNDED' => 'bg-purple-100 text-purple-800',
                    default => 'bg-amber-100 text-amber-800',
                };
            @endphp
            <span class="rounded-full px-3 py-1 text-xs font-bold uppercase tracking-wide {{ $badge }}">
                {{ str_replace('_', ' ', $status) }}
            </span>
        </div>

        <dl class="mt-6 grid gap-4 sm:grid-cols-2">
            <div>
                <dt class="text-xs uppercase tracking-wide text-muted">Amount</dt>
                <dd class="mt-1 text-xl font-bold text-dark">৳{{ number_format($paymentTransaction->amount, 2) }}</dd>
            </div>
            <div>
                <dt class="text-xs uppercase tracking-wide text-muted">Payment method</dt>
                <dd class="mt-1 font-medium text-dark">{{ ucfirst(str_replace('_', ' ', $paymentTransaction->payment_method ?? $paymentTransaction->gateway)) }}</dd>
            </div>
            <div>
                <dt class="text-xs uppercase tracking-wide text-muted">Created</dt>
                <dd class="mt-1 text-dark">{{ $paymentTransaction->created_at->format('M j, Y g:i A') }}</dd>
            </div>
            <div>
                <dt class="text-xs uppercase tracking-wide text-muted">Paid at</dt>
                <dd class="mt-1 text-dark">{{ $paymentTransaction->paid_at?->format('M j, Y g:i A') ?? 'Not paid yet' }}</dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-xs uppercase tracking-wide text-muted">Description</dt>
                <dd class="mt-1 text-dark">{{ $paymentTransaction->description }}</dd>
            </div>
        </dl>

        @if($paymentTransaction->isPending() && $paymentTransaction->gateway === 'manual')
            <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                <p class="font-semibold">Awaiting manual confirmation</p>
                <p class="mt-1">{{ config('payments.gateways.manual.instructions') }}</p>
            </div>
        @endif

        @if($fakeUrl)
            <div class="mt-6 rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900">
                <p class="font-semibold">Test payment</p>
                <p class="mt-1">This is a local test gateway. Complete the payment below.</p>
                <a href="{{ $fakeUrl }}" class="mt-3 inline-flex rounded-lg bg-blue-600 px-4 py-2 text-sm font-bold text-white hover:bg-blue-700">
                    Complete test payment
                </a>
            </div>
        @endif

        @if($paymentTransaction->failure_reason)
            <div class="mt-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-900">
                {{ $paymentTransaction->failure_reason }}
            </div>
        @endif

        <div class="mt-8 flex flex-wrap gap-3">
            <a href="{{ route('dashboard.payments.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-dark hover:bg-gray-50">Payment history</a>
            <a href="{{ route('dashboard.credits.index') }}" class="rounded-lg bg-primary px-4 py-2 text-sm font-bold text-white hover:bg-primary-dark">Back to credits</a>
        </div>
    </div>

    @if($paymentTransaction->revenueEntry)
        <div class="rounded-2xl border border-gray-100 bg-white p-6 text-sm text-muted shadow-sm">
            Net recorded revenue: <span class="font-bold text-dark">৳{{ number_format($paymentTransaction->revenueEntry->net_amount, 2) }}</span>
        </div>
    @endif
</div>
@endsection
