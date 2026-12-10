@extends('layouts.dashboard')

@section('title', 'Activity History')
@section('header', 'Activity History')

@section('content')
@php
    $labels = [
        'login' => ['Signed in', 'login', 'bg-blue-50 text-blue-700'],
        'logout' => ['Signed out', 'logout', 'bg-gray-100 text-gray-700'],
        'profile_updated' => ['Profile', 'person', 'bg-indigo-50 text-indigo-700'],
        'password_changed' => ['Password', 'lock', 'bg-amber-50 text-amber-700'],
        'preferences_updated' => ['Preferences', 'tune', 'bg-gray-100 text-gray-700'],
        'role_switch' => ['Role switch', 'swap_horiz', 'bg-purple-50 text-purple-700'],
        'listing_created' => ['Listing created', 'add_home', 'bg-green-50 text-green-700'],
        'listing_updated' => ['Listing updated', 'edit', 'bg-blue-50 text-blue-700'],
        'listing_archived' => ['Listing archived', 'archive', 'bg-red-50 text-red-700'],
    ];
@endphp

<div class="space-y-6">
    <div class="card">
        <div class="card-body flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h4 class="text-xl font-bold text-dark">Activity History</h4>
                <p class="text-sm text-muted mt-1 mb-0">Security and account events recorded on your ToLetKoi account.</p>
            </div>
            <form method="GET" action="{{ route('dashboard.activity.index') }}" class="flex items-center gap-2">
                <select name="type" class="rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs text-gray-600 focus:border-primary focus:outline-none">
                    <option value="">All activity</option>
                    @foreach($types as $type)
                        <option value="{{ $type }}" @selected(request('type') === $type)>{{ $labels[$type][0] ?? ucfirst(str_replace('_', ' ', $type)) }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-xs font-semibold text-white hover:bg-primary-dark transition">Filter</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="divide-y divide-gray-100">
            @forelse($activities as $activity)
                @php
                    $meta = $labels[$activity->type] ?? [ucfirst(str_replace('_', ' ', $activity->type)), 'history', 'bg-gray-100 text-gray-700'];
                    $description = $activity->description ?: $meta[0];
                @endphp
                <div class="flex gap-4 px-5 py-4">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $meta[2] }}">
                        <i class="material-icons text-[18px]">{{ $meta[1] }}</i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide {{ $meta[2] }}">{{ $meta[0] }}</span>
                            <span class="text-[11px] text-muted">{{ $activity->created_at->format('M j, Y g:i A') }}</span>
                        </div>
                        <p class="mt-1 text-sm font-semibold text-dark mb-0">{{ $description }}</p>
                        <p class="mt-1 text-[11px] text-muted mb-0">
                            {{ $activity->created_at->diffForHumans() }}
                            @if($activity->ip_address)
                                &middot; IP {{ $activity->ip_address }}
                            @endif
                        </p>
                    </div>
                </div>
            @empty
                <div class="p-12 text-center">
                    <i class="material-icons text-gray-300 text-[42px]">history</i>
                    <p class="mt-2 text-sm font-semibold text-dark mb-1">No activity recorded yet</p>
                    <p class="text-xs text-muted mb-0">Account and security events will appear here as you use ToLetKoi.</p>
                </div>
            @endforelse
        </div>
        @if($activities->hasPages())
            <div class="border-t border-gray-100 p-4">{{ $activities->links() }}</div>
        @endif
    </div>
</div>
@endsection
