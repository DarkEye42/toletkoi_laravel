@extends('layouts.admin')

@section('title', 'Reports')
@section('header', 'Reports & Analytics')

@section('content')
    <div class="space-y-6">

        {{-- Period selector --}}
        <div class="flex flex-wrap items-center gap-2">
            @foreach ([7 => '7 days', 30 => '30 days', 90 => '90 days'] as $d => $label)
                <a href="{{ route('admin.reports.index', ['days' => $d]) }}"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition-colors {{ $days === $d ? 'bg-primary text-white' : 'bg-white text-gray-500 hover:text-primary border border-gray-200' }}">
                    {{ $label }}</a>
            @endforeach
        </div>

        {{-- Overview tiles --}}
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
            @foreach ([
                    ['label' => 'New users', 'value' => $overview['new_users'], 'icon' => 'person_add'],
                    ['label' => 'New listings', 'value' => $overview['new_listings'], 'icon' => 'apartment'],
                    ['label' => 'Listing views', 'value' => $overview['listing_views'], 'icon' => 'visibility'],
                    ['label' => 'Leads', 'value' => $overview['leads'], 'icon' => 'mark_email_read'],
                    ['label' => 'Contact unlocks', 'value' => $overview['contact_unlocks'], 'icon' => 'lock_open'],
                ] as $tile)
                <div class="card">
                    <div class="card-body p-4">
                        <i class="material-icons text-primary/60 text-[20px]">{{ $tile['icon'] }}</i>
                        <p class="text-xl font-black text-dark mt-2 mb-0">{{ number_format($tile['value']) }}</p>
                        <p class="text-[10px] text-muted mb-0">{{ $tile['label'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Daily charts --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            @foreach ([
                    ['title' => 'New Registrations', 'series' => $userSeries],
                    ['title' => 'New Listings', 'series' => $listingSeries],
                    ['title' => 'Listing Views', 'series' => $viewSeries],
                ] as $chart)
                @php $max = max(1, $chart['series']->max()); @endphp
                <div class="card">
                    <div class="card-header">
                        <h5 class="text-sm font-bold text-dark mb-0">{{ $chart['title'] }}</h5>
                        <span class="badge badge-primary">{{ number_format($chart['series']->sum()) }}</span>
                    </div>
                    <div class="card-body">
                        <div class="flex items-end gap-0.5 h-28">
                            @foreach ($chart['series'] as $date => $count)
                                @php $barPx = max(3, (int) round($count / $max * 100)); @endphp
                                <div class="flex-1 rounded-t bg-primary/70 hover:bg-primary transition-colors"
                                    style="height: {{ $barPx }}px"
                                    title="{{ $date }}: {{ $count }}"></div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Users by role --}}
            <div class="card">
                <div class="card-header">
                    <h5 class="text-sm font-bold text-dark mb-0">Users by Role</h5>
                </div>
                <div class="card-body">
                    @forelse ($usersByRole as $role => $count)
                        <div class="flex items-center justify-between py-2 {{ !$loop->last ? 'border-b border-gray-50' : '' }}">
                            <span class="text-xs font-medium text-gray-600">{{ $role }}</span>
                            <span class="badge badge-secondary">{{ number_format($count) }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-muted text-center py-4 mb-0">No roles assigned.</p>
                    @endforelse
                </div>
            </div>

            {{-- Listings by status --}}
            <div class="card">
                <div class="card-header">
                    <h5 class="text-sm font-bold text-dark mb-0">Listings by Status</h5>
                </div>
                <div class="card-body">
                    @forelse ($listingsByStatus as $status => $count)
                        <div class="flex items-center justify-between py-2 {{ !$loop->last ? 'border-b border-gray-50' : '' }}">
                            <span class="text-xs font-medium text-gray-600">{{ ucfirst($status) }}</span>
                            <span class="badge badge-secondary">{{ number_format($count) }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-muted text-center py-4 mb-0">No listings.</p>
                    @endforelse
                </div>
            </div>

            {{-- Top listings --}}
            <div class="card">
                <div class="card-header">
                    <h5 class="text-sm font-bold text-dark mb-0">Most Viewed Listings</h5>
                </div>
                <div class="card-body">
                    @forelse ($topListings as $listing)
                        <div class="flex items-center justify-between py-2 {{ !$loop->last ? 'border-b border-gray-50' : '' }}">
                            <a href="{{ route('admin.listings.show', $listing) }}"
                                class="text-xs font-semibold text-dark hover:text-primary transition-colors line-clamp-1">
                                {{ Str::limit($listing->title, 36) }}</a>
                            <span class="badge badge-warning">{{ number_format($listing->views_count) }} views</span>
                        </div>
                    @empty
                        <p class="text-xs text-muted text-center py-4 mb-0">No listings.</p>
                    @endforelse
                </div>
            </div>

            {{-- Top areas --}}
            <div class="card">
                <div class="card-header">
                    <h5 class="text-sm font-bold text-dark mb-0">Most Popular Areas</h5>
                </div>
                <div class="card-body">
                    @forelse ($topAreas as $area => $count)
                        <div class="flex items-center justify-between py-2 {{ !$loop->last ? 'border-b border-gray-50' : '' }}">
                            <span class="text-xs font-medium text-gray-600">{{ $area }}</span>
                            <span class="badge badge-secondary">{{ number_format($count) }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-muted text-center py-4 mb-0">No listings.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
