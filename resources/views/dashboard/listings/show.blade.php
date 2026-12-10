@extends('layouts.dashboard')

@section('title', 'Listing Preview')
@section('header', 'Listing Preview')

@section('header-actions')
    <div class="flex items-center gap-2">
        <a href="{{ route('dashboard.listings.index') }}" class="rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-600 hover:border-primary hover:text-primary transition">
            My Listings
        </a>
        <a href="{{ route('dashboard.listings.analytics', $listing) }}" class="rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-600 hover:border-primary hover:text-primary transition">
            Analytics
        </a>
        @if($listing->status !== 'archived')
            <a href="{{ route('dashboard.listings.edit', $listing) }}" class="rounded-lg bg-primary px-4 py-2 text-xs font-semibold text-white hover:bg-primary-dark transition">
                Edit Listing
            </a>
        @endif
    </div>
@endsection

@section('content')
@php
    $featureLabels = [
        'has_parking' => 'Parking',
        'has_lift' => 'Lift / Elevator',
        'has_generator' => 'Generator Backup',
        'has_gas' => 'Gas Connection',
        'electricity_included' => 'Electricity Included',
        'water_included' => 'Water Included',
        'has_security' => '24/7 Security',
        'has_cctv' => 'CCTV Surveillance',
        'has_wifi' => 'Wi-Fi / Internet',
        'is_furnished' => 'Furnished',
        'has_ac' => 'Air Conditioning',
        'has_washing_machine' => 'Washing Machine',
        'shared_kitchen' => 'Shared Kitchen',
        'attached_bathroom' => 'Attached Bathroom',
    ];
    $activeFeatures = $listing->features
        ? collect($featureLabels)->filter(fn ($label, $col) => (bool) ($listing->features->{$col} ?? false))
        : collect();
@endphp
<div class="max-w-5xl space-y-6">
    {{-- Moderation & Lifecycle Banner --}}
    <div class="rounded-2xl bg-white p-6 shadow-sm border border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold
                    {{ $listing->status === 'active' ? 'bg-green-50 text-green-700' : '' }}
                    {{ $listing->status === 'pending' ? 'bg-yellow-50 text-yellow-700' : '' }}
                    {{ $listing->status === 'rejected' ? 'bg-red-50 text-red-700' : '' }}
                    {{ $listing->status === 'expired' ? 'bg-orange-50 text-orange-700' : '' }}
                    {{ in_array($listing->status, ['inactive', 'archived'], true) ? 'bg-gray-100 text-gray-700' : '' }}">
                    {{ $listing->statusLabel() }}
                </span>
                <span class="text-xs text-muted">Cycle #{{ $listing->publication_cycle ?? 1 }}</span>
            </div>
            <h2 class="mt-2 text-xl font-bold text-dark">{{ $listing->title }}</h2>
            <p class="text-xs text-muted mt-1 mb-0">{{ $listing->address }}</p>
            @include('dashboard.listings.partials.expiry', ['listing' => $listing, 'class' => 'text-xs mt-1'])
            @if($listing->status === 'rejected' && $listing->rejection_reason)
                <p class="mt-2 rounded-lg bg-red-50 px-3 py-2 text-xs text-red-700 mb-0">
                    <strong>Rejection Reason:</strong> {{ $listing->rejection_reason }}
                </p>
            @endif
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            @if($listing->isPublished())
                <a href="{{ $listing->getUrl() }}" target="_blank" rel="noopener" class="rounded-lg border border-gray-200 px-3 py-2 text-xs font-semibold text-dark hover:border-primary hover:text-primary transition">
                    View Public Page
                </a>
            @endif
            @if($listing->canBeReactivated())
                <form action="{{ route('dashboard.listings.reactivate', $listing) }}" method="POST">
                    @csrf
                    <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-xs font-semibold text-white hover:bg-primary-dark transition">
                        Reactivate Listing
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Gallery --}}
    <div class="rounded-2xl bg-white p-6 shadow-sm border border-gray-100">
        <h3 class="text-base font-bold text-dark mb-4">Photos ({{ $listing->images->count() }}/6)</h3>
        @if($listing->images->count())
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                @foreach($listing->images as $image)
                    <div class="relative rounded-xl overflow-hidden bg-gray-100 aspect-[4/3]">
                        <img src="{{ Storage::disk('public')->url($image->path) }}" alt="{{ $listing->title }}" class="h-full w-full object-cover">
                        @if($image->is_primary)
                            <span class="absolute top-2 left-2 rounded-full bg-primary px-2 py-0.5 text-[10px] font-bold text-white">Primary</span>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-sm text-muted mb-0">No photos uploaded yet.</p>
        @endif
    </div>

    {{-- Specs & Details --}}
    <div class="grid gap-6 md:grid-cols-3">
        <div class="md:col-span-2 rounded-2xl bg-white p-6 shadow-sm border border-gray-100 space-y-4">
            <h3 class="text-base font-bold text-dark">Description</h3>
            <div class="text-sm text-gray-600 leading-relaxed">{!! nl2br(e($listing->description)) !!}</div>

            @if($activeFeatures->count())
                <div class="pt-4 border-t border-gray-100">
                    <h4 class="text-sm font-bold text-dark mb-3">Amenities & Features</h4>
                    <div class="flex flex-wrap gap-2">
                        @foreach($activeFeatures as $label)
                            <span class="rounded-lg bg-gray-50 border border-gray-200 px-3 py-1 text-xs font-medium text-gray-700">{{ $label }}</span>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div class="rounded-2xl bg-white p-6 shadow-sm border border-gray-100 space-y-3 text-xs">
            <h3 class="text-base font-bold text-dark mb-2">Summary</h3>
            <div class="flex justify-between"><span class="text-muted">Price</span><span class="font-bold text-primary">৳{{ number_format((float) $listing->price) }} / {{ str_replace('_', ' ', $listing->price_type ?? 'monthly') }}</span></div>
            <div class="flex justify-between"><span class="text-muted">Category</span><span class="font-semibold text-dark">{{ $listing->propertyType?->name ?? '—' }} ({{ $listing->propertySubtype?->name ?? '—' }})</span></div>
            <div class="flex justify-between"><span class="text-muted">Purpose</span><span class="font-semibold text-dark">{{ ucfirst($listing->listing_type) }}</span></div>
            <div class="flex justify-between"><span class="text-muted">Bedrooms / Bathrooms</span><span class="font-semibold text-dark">{{ $listing->bedrooms }} / {{ $listing->bathrooms }}</span></div>
            <div class="flex justify-between"><span class="text-muted">Views</span><span class="font-semibold text-dark">{{ number_format($listing->stats->view_count ?? 0) }}</span></div>
            <div class="flex justify-between"><span class="text-muted">Published</span><span class="font-semibold text-dark">{{ $listing->published_at?->format('M d, Y') ?? 'Not yet' }}</span></div>
            <div class="flex justify-between"><span class="text-muted">Expires</span><span class="font-semibold text-dark">{{ $listing->expires_at?->format('M d, Y') ?? '—' }}</span></div>
        </div>
    </div>
</div>
@endsection
