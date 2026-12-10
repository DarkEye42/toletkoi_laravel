@extends('layouts.dashboard')

@section('title', 'Listing Analytics')
@section('header', 'Listing Analytics')

@section('header-actions')
<div class="flex items-center gap-2">
    <a href="{{ route('dashboard.listings.index') }}" class="rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-600 transition hover:border-primary hover:text-primary">
        My Listings
    </a>
    @if($listing->isPublished())
        <a href="{{ $listing->getUrl() }}" target="_blank" rel="noopener" class="rounded-lg bg-primary px-4 py-2 text-xs font-semibold text-white transition hover:bg-primary-dark">
            View Public Page
        </a>
    @endif
</div>
@endsection

@section('content')
@php
    $tiles = [
        ['label' => 'Total Views', 'value' => $stats['views'], 'icon' => 'visibility', 'color' => 'bg-blue-50 text-blue-600'],
        ['label' => 'Unique Viewers', 'value' => $stats['unique_viewers'], 'icon' => 'group', 'color' => 'bg-emerald-50 text-emerald-600'],
        ['label' => 'Favorites', 'value' => $stats['favorites'], 'icon' => 'favorite', 'color' => 'bg-rose-50 text-rose-600'],
        ['label' => 'Inquiry Messages', 'value' => $stats['leads'], 'icon' => 'mail', 'color' => 'bg-amber-50 text-amber-600'],
        ['label' => 'Contact Unlocks', 'value' => $stats['contact_unlocks'], 'icon' => 'lock_open', 'color' => 'bg-purple-50 text-purple-600'],
    ];
@endphp

<div class="space-y-6">
    <div class="card">
        <div class="card-body flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-4">
                <div class="h-16 w-16 shrink-0 overflow-hidden rounded-2xl bg-gray-100">
                    @if($listing->primaryImage)
                        <img src="{{ Storage::disk('public')->url($listing->primaryImage->thumbnail_path ?: $listing->primaryImage->path) }}" alt="{{ $listing->title }}" class="h-full w-full object-cover">
                    @else
                        <div class="flex h-full items-center justify-center text-gray-300">
                            <i class="material-icons text-[28px]">apartment</i>
                        </div>
                    @endif
                </div>
                <div>
                    <h4 class="text-lg font-bold text-dark">{{ $listing->title }}</h4>
                    <p class="text-xs text-muted mt-1 mb-0">{{ $listing->address }}</p>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-bold uppercase text-gray-600">{{ $listing->statusLabel() }}</span>
                        <span class="rounded-full bg-primary/10 px-2 py-0.5 text-[10px] font-bold uppercase text-primary">৳{{ number_format((float) $listing->price) }}</span>
                        @if($activePromotion)
                            <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-bold uppercase text-amber-700">Promoted</span>
                        @endif
                    </div>
                </div>
            </div>
            <a href="{{ route('dashboard.listings.edit', $listing) }}" class="rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-600 transition hover:border-primary hover:text-primary">
                Edit Listing
            </a>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
        @foreach($tiles as $tile)
            <div class="card">
                <div class="card-body p-5">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl {{ $tile['color'] }}">
                        <i class="material-icons text-[18px]">{{ $tile['icon'] }}</i>
                    </div>
                    <p class="mt-3 text-2xl font-black text-dark">{{ number_format($tile['value']) }}</p>
                    <p class="text-[11px] font-medium text-muted mb-0">{{ $tile['label'] }}</p>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header flex items-center justify-between">
            <div>
                <h5 class="text-base font-bold text-dark">Views - Last 14 Days</h5>
                <p class="text-xs text-muted mb-0">Daily page views recorded for this listing.</p>
            </div>
            @if($stats['last_viewed_at'])
                <span class="text-[11px] text-muted">Last view {{ $stats['last_viewed_at']->diffForHumans() }}</span>
            @endif
        </div>
        <div class="card-body">
            <div class="flex h-40 items-end gap-1.5 sm:gap-2">
                @foreach($chart as $day)
                    <div class="group flex h-full flex-1 flex-col items-center justify-end gap-1">
                        <span class="text-[9px] font-semibold text-muted opacity-0 transition group-hover:opacity-100">{{ $day['count'] }}</span>
                        <div class="w-full rounded-t-md bg-primary/70 transition group-hover:bg-primary" style="height: {{ max(4, (int) round(($day['count'] / $peakViews) * 100)) }}%"></div>
                        <span class="text-[8px] text-muted">{{ $day['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="text-base font-bold text-dark">Recent Inquiries</h5>
        </div>
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>From</th>
                        <th>Message</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentLeads as $lead)
                        <tr>
                            <td class="font-semibold text-dark text-sm">{{ $lead->user?->name ?? 'Guest' }}</td>
                            <td class="text-muted text-sm">{{ Str::limit($lead->message, 80) ?: '-' }}</td>
                            <td><span class="badge badge-info">{{ ucfirst($lead->status) }}</span></td>
                            <td class="text-muted">{{ $lead->created_at->format('M j, Y') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-8">No inquiries yet. Share your listing to attract renters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
