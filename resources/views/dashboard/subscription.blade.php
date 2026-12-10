@extends('layouts.dashboard')
@section('title', 'Subscription')
@section('header', 'Subscription Plans')

@section('content')
<div class="space-y-6">
    {{-- Current Subscription --}}
    @if($currentSubscription)
        <div class="rounded-2xl bg-gradient-to-r from-primary to-secondary p-6 text-white shadow-lg shadow-primary/20">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-white/20 flex items-center justify-center shrink-0">
                        <i class="material-icons">workspace_premium</i>
                    </div>
                    <div>
                        <p class="text-xs text-white/80 mb-0">Current Plan</p>
                        <p class="text-lg font-bold mb-0">{{ $currentSubscription->plan->name ?? 'N/A' }}</p>
                        <p class="text-xs text-white/80 mb-0">
                            @if($currentSubscription->ends_at)
                                Valid: {{ $currentSubscription->starts_at?->format('M j') }} - {{ $currentSubscription->ends_at?->format('M j, Y') }}
                            @else
                                Active with no expiry
                            @endif
                        </p>
                    </div>
                </div>
                <form action="{{ route('dashboard.subscription.cancel') }}" method="POST" onsubmit="return confirm('Cancel your subscription?')">
                    @csrf
                    <button type="submit" class="rounded-2xl bg-white/20 px-5 py-2.5 text-xs font-bold text-white hover:bg-white/30 transition-colors">Cancel Subscription</button>
                </form>
            </div>
        </div>
    @endif

    {{-- Audience --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-bold text-dark mb-1">Plans for {{ $audience === 'owner' ? 'owners and agents' : 'tenants' }}</h2>
            <p class="text-sm text-muted mb-0">Choose a plan that fits how you use ToLetKoi.</p>
        </div>
        <div class="inline-flex rounded-xl border border-gray-200 bg-white p-1">
            <a href="{{ route('dashboard.subscription.index', ['audience' => 'tenant']) }}"
               class="rounded-lg px-4 py-2 text-xs font-semibold {{ $audience === 'tenant' ? 'bg-primary text-white' : 'text-gray-600 hover:bg-gray-50' }}">Tenant</a>
            <a href="{{ route('dashboard.subscription.index', ['audience' => 'owner']) }}"
               class="rounded-lg px-4 py-2 text-xs font-semibold {{ $audience === 'owner' ? 'bg-primary text-white' : 'text-gray-600 hover:bg-gray-50' }}">Owner</a>
        </div>
    </div>

    {{-- Available Plans --}}
    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @forelse($plans as $plan)
            @php
                $isCurrent = $currentSubscription?->subscription_plan_id === $plan->id;
                $isFree = (float) $plan->price_monthly <= 0.0 && (float) $plan->price_yearly <= 0.0;
            @endphp
            <div class="card {{ $isCurrent ? 'border-primary shadow-md shadow-primary/10' : '' }}">
                <div class="card-body p-6 flex-col h-full">
                    <div class="flex items-start justify-between gap-3">
                        <h3 class="text-base font-bold text-dark">{{ $plan->name }}</h3>
                        @if($plan->is_default)
                            <span class="rounded-full bg-primary/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-primary">Default</span>
                        @endif
                    </div>
                    @if($plan->description)
                        <p class="mt-1 text-xs text-muted">{{ $plan->description }}</p>
                    @endif

                    <div class="mt-3 flex items-end gap-1">
                        <span class="text-2xl font-extrabold text-primary">৳{{ number_format((float) $plan->price_monthly) }}</span>
                        <span class="text-[11px] text-muted font-medium mb-1">/ month</span>
                    </div>
                    @if((float) $plan->price_yearly > 0)
                        <p class="text-[11px] text-muted">or ৳{{ number_format((float) $plan->price_yearly) }} / year</p>
                    @endif

                    <ul class="mt-4 space-y-2 flex-1">
                        <li class="flex items-center gap-2 text-xs text-gray-600">
                            <i class="material-icons text-success text-[15px]">check_circle</i>
                            {{ $plan->max_listings === -1 ? 'Unlimited listings' : $plan->max_listings.' listing'.($plan->max_listings == 1 ? '' : 's') }}
                        </li>
                        <li class="flex items-center gap-2 text-xs text-gray-600">
                            <i class="material-icons text-success text-[15px]">check_circle</i>
                            {{ $plan->contact_unlocks_per_month }} contact unlocks per month
                        </li>
                        @foreach((array) $plan->features as $feature)
                            <li class="flex items-center gap-2 text-xs text-gray-600">
                                <i class="material-icons text-success text-[15px]">check_circle</i> {{ $feature }}
                            </li>
                        @endforeach
                    </ul>

                    @if(! $isCurrent)
                        <form action="{{ route('dashboard.subscription.checkout', $plan) }}" method="POST" class="mt-6 space-y-3">
                            @csrf
                            <select name="billing_cycle" class="form-select w-full text-xs" aria-label="Billing cycle">
                                <option value="monthly">Monthly</option>
                                @if((float) $plan->price_yearly > 0)
                                    <option value="yearly">Yearly</option>
                                @endif
                            </select>
                            @unless($isFree)
                                <select name="gateway" class="form-select w-full text-xs" aria-label="Payment method">
                                    @foreach($availableGateways as $key => $label)
                                        <option value="{{ $key }}" @selected($key === $defaultGateway)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <input type="text" name="promo_code" value="{{ old('promo_code') }}" placeholder="Promo code (optional)" class="form-input w-full text-xs">
                                @error('promo_code')
                                    <p class="text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            @endunless
                            <button type="submit" class="w-full btn {{ $isFree ? 'btn-light' : 'btn-primary' }}">
                                {{ $isFree ? 'Switch to Free' : 'Subscribe' }}
                            </button>
                        </form>
                    @else
                        <div class="mt-6 w-full rounded-xl bg-primary/10 px-4 py-2.5 text-center text-xs font-bold text-primary">Current Plan</div>
                    @endif
                </div>
            </div>
        @empty
            <div class="sm:col-span-2 lg:col-span-3 card">
                <div class="card-body p-10 text-center">
                    <i class="material-icons text-gray-300 text-4xl">sell</i>
                    <p class="text-sm text-muted mt-2 mb-0">No subscription plans are available right now.</p>
                </div>
            </div>
        @endforelse
    </div>
</div>
@endsection
