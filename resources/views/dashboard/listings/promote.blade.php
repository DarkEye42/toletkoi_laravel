@extends('layouts.dashboard')

@section('title', 'Promote Listing')
@section('header', 'Promote Listing')

@section('content')
<div class="max-w-5xl space-y-6">
    <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">Listing</p>
                <h2 class="mt-1 text-lg font-bold text-dark">{{ $listing->title }}</h2>
                <p class="mt-1 text-sm text-muted">{{ $listing->address }}</p>
            </div>
            <a href="{{ route('dashboard.listings.index') }}" class="btn btn-light text-xs">Back to listings</a>
        </div>
        @if($listing->is_featured || $listing->is_promoted)
            <div class="mt-4 flex flex-wrap gap-2 text-xs">
                @if($listing->is_featured)
                    <span class="rounded-full bg-amber-50 px-3 py-1 font-semibold text-amber-700">
                        Featured{{ $listing->featured_until ? ' until '.$listing->featured_until->format('M j, Y') : '' }}
                    </span>
                @endif
                @if($listing->is_promoted)
                    <span class="rounded-full bg-blue-50 px-3 py-1 font-semibold text-blue-700">
                        Boosted{{ $listing->promoted_until ? ' until '.$listing->promoted_until->format('M j, Y') : '' }}
                    </span>
                @endif
            </div>
        @endif
    </div>

    <div class="grid gap-6 md:grid-cols-3">
        @foreach($types as $key => $type)
            <div class="card">
                <div class="card-body p-6 flex-col h-full">
                    <div class="flex items-center gap-2">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary/10 text-primary">
                            <i class="material-icons text-xl">{{ $key === 'premium' ? 'workspace_premium' : ($key === 'featured' ? 'star' : 'rocket_launch') }}</i>
                        </span>
                        <h3 class="text-base font-bold text-dark">{{ $type['label'] }}</h3>
                    </div>

                    <ul class="mt-4 space-y-2 text-xs text-gray-600">
                        @if($type['flag_featured'])
                            <li class="flex items-center gap-2">
                                <i class="material-icons text-success text-[15px]">check_circle</i>
                                Featured placement
                            </li>
                        @endif
                        @if($type['flag_boost'])
                            <li class="flex items-center gap-2">
                                <i class="material-icons text-success text-[15px]">check_circle</i>
                                Boosted visibility
                            </li>
                        @endif
                        <li class="flex items-center gap-2">
                            <i class="material-icons text-success text-[15px]">check_circle</i>
                            Highlighted in search
                        </li>
                    </ul>

                    <form action="{{ route('dashboard.listings.promote.checkout', $listing) }}" method="POST" class="mt-6 space-y-3">
                        @csrf
                        <input type="hidden" name="type" value="{{ $key }}">

                        <select name="days" class="form-select w-full text-xs" aria-label="Promotion duration">
                            @foreach($type['durations'] as $days => $price)
                                <option value="{{ $days }}">{{ $days }} days - ৳{{ number_format((float) $price) }}</option>
                            @endforeach
                        </select>

                        <select name="gateway" class="form-select w-full text-xs" aria-label="Payment method">
                            @foreach($gateways as $gatewayKey => $label)
                                <option value="{{ $gatewayKey }}" @selected($gatewayKey === $defaultGateway)>{{ $label }}</option>
                            @endforeach
                        </select>

                        <button type="submit" class="w-full btn btn-primary">Pay and promote</button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
