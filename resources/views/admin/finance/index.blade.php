@extends('layouts.admin')

@section('title', 'Finance')
@section('header', 'Finance')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-bold text-dark">Revenue overview</h2>
            <p class="text-sm text-muted">Payments, gateway fees, refunds and net revenue.</p>
        </div>
        <div class="inline-flex rounded-xl border border-gray-200 bg-white p-1">
            @foreach([7, 30, 90] as $option)
                <a href="{{ route('admin.finance.index', ['range' => $option]) }}"
                   class="rounded-lg px-4 py-2 text-xs font-semibold {{ $range === $option ? 'bg-primary text-white' : 'text-gray-600 hover:bg-gray-50' }}">
                    {{ $option }} days
                </a>
            @endforeach
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-6">
        @foreach([
            ['label' => 'Gross Volume', 'value' => '৳'.number_format($gross, 2), 'icon' => 'payments'],
            ['label' => 'Gateway Fees', 'value' => '৳'.number_format($fees, 2), 'icon' => 'account_balance'],
            ['label' => 'Refunds', 'value' => '৳'.number_format($refunds, 2), 'icon' => 'undo'],
            ['label' => 'Net Revenue', 'value' => '৳'.number_format($net, 2), 'icon' => 'trending_up'],
            ['label' => 'Payments', 'value' => number_format($count), 'icon' => 'receipt_long'],
            ['label' => 'Gross Margin', 'value' => number_format($gpm, 1).'%', 'icon' => 'percent'],
            ['label' => 'Referral cost', 'value' => '৳'.number_format($referral_cost, 2), 'icon' => 'group_add'],
            ['label' => 'Promo discount cost', 'value' => '৳'.number_format($promo_cost, 2), 'icon' => 'sell'],
            ['label' => 'Contribution Margin', 'value' => '৳'.number_format($contribution_margin, 2).' ('.number_format($contribution_margin_pct, 1).'%)', 'icon' => 'account_balance_wallet'],
        ] as $card)
            <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold uppercase tracking-wide text-muted">{{ $card['label'] }}</p>
                    <i class="material-icons text-lg text-primary/70">{{ $card['icon'] }}</i>
                </div>
                <p class="mt-3 text-xl font-extrabold text-dark">{{ $card['value'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
            <h3 class="text-sm font-bold text-dark">Revenue by source</h3>
            <div class="mt-4 space-y-3">
                @forelse($bySource as $source)
                    <div class="flex items-center justify-between rounded-xl bg-gray-50 px-4 py-3 text-sm">
                        <span class="font-semibold capitalize text-dark">{{ $source->source }}</span>
                        <span class="text-muted">৳{{ number_format((float) $source->gross, 2) }} gross / ৳{{ number_format((float) $source->net, 2) }} net</span>
                    </div>
                @empty
                    <p class="text-sm text-muted">No revenue entries in this period.</p>
                @endforelse
            </div>
        </div>

        <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
            <h3 class="text-sm font-bold text-dark">Daily net revenue</h3>
            <div class="mt-4 max-h-64 space-y-2 overflow-y-auto">
                @forelse($daily as $day)
                    <div class="flex items-center justify-between rounded-lg border border-gray-100 px-3 py-2 text-xs">
                        <span class="text-muted">{{ \Illuminate\Support\Carbon::parse($day->day)->format('M j, Y') }}</span>
                        <span class="font-bold text-dark">৳{{ number_format((float) $day->net, 2) }}</span>
                    </div>
                @empty
                    <p class="text-sm text-muted">No daily activity in this period.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
        <div class="border-b border-gray-100 px-6 py-4">
            <h3 class="text-sm font-bold text-dark">Recent payments</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted">Order</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted">User</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted">Type</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted">Amount</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($recentPayments as $payment)
                        @php
                            $remaining = max(0, (float) $payment->amount - (float) $payment->refunded_amount);
                            $statusClass = match ($payment->status) {
                                \App\Models\PaymentTransaction::SUCCESS => 'bg-green-50 text-green-700',
                                \App\Models\PaymentTransaction::PENDING, \App\Models\PaymentTransaction::PROCESSING => 'bg-yellow-50 text-yellow-700',
                                \App\Models\PaymentTransaction::FAILED, \App\Models\PaymentTransaction::CANCELLED => 'bg-red-50 text-red-700',
                                \App\Models\PaymentTransaction::REFUNDED, \App\Models\PaymentTransaction::PARTIALLY_REFUNDED => 'bg-blue-50 text-blue-700',
                                default => 'bg-gray-50 text-gray-700',
                            };
                        @endphp
                        <tr class="align-top hover:bg-gray-50">
                            <td class="whitespace-nowrap px-6 py-4 text-xs font-semibold text-dark">{{ $payment->order_id }}</td>
                            <td class="whitespace-nowrap px-6 py-4 text-sm text-muted">{{ $payment->user->name ?? '-' }}</td>
                            <td class="whitespace-nowrap px-6 py-4 text-xs capitalize text-muted">{{ str_replace('_', ' ', $payment->type) }}</td>
                            <td class="whitespace-nowrap px-6 py-4 text-sm font-semibold text-dark">৳{{ number_format((float) $payment->amount, 2) }}</td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusClass }}">
                                    {{ ucfirst(strtolower($payment->status)) }}
                                </span>
                                @if((float) $payment->refunded_amount > 0)
                                    <p class="mt-1 text-[11px] text-muted">Refunded ৳{{ number_format((float) $payment->refunded_amount, 2) }}</p>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @if($payment->gateway === 'manual' && $payment->isPending())
                                    <form action="{{ route('admin.finance.mark-paid', $payment) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="rounded-lg bg-primary px-3 py-1.5 text-xs font-semibold text-white hover:bg-primary-dark">Mark paid</button>
                                    </form>
                                @endif
                                @if(in_array($payment->status, [\App\Models\PaymentTransaction::SUCCESS, \App\Models\PaymentTransaction::PARTIALLY_REFUNDED], true))
                                    <form action="{{ route('admin.finance.refund', $payment) }}" method="POST" class="mt-2 flex flex-wrap items-center gap-2">
                                        @csrf
                                        <input type="number" name="amount" step="0.01" min="0.01" max="{{ $remaining }}" value="{{ $remaining }}"
                                               class="w-24 rounded-lg border border-gray-200 px-2 py-1.5 text-xs" aria-label="Refund amount">
                                        <input type="text" name="reason" placeholder="Reason (optional)"
                                               class="w-36 rounded-lg border border-gray-200 px-2 py-1.5 text-xs" aria-label="Refund reason">
                                        <button type="submit" class="rounded-lg bg-red-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-red-700">Refund</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-sm text-muted">No payments yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
