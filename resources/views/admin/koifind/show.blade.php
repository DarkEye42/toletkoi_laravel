@extends('layouts.admin')

@section('title', 'KoiFind: ' . Str::limit($koifind->title, 40))
@section('header', 'KoiFind Request')

@section('content')
    @php
        $statusBadges = [
            'pending' => 'badge-warning',
            'assigned' => 'badge-primary',
            'in_progress' => 'badge-info',
            'completed' => 'badge-success',
            'cancelled' => 'badge-secondary',
            'shortlisted' => 'badge-primary',
            'selected' => 'badge-success',
            'rejected' => 'badge-secondary',
        ];
        $budget = ($koifind->budget_min ? '৳' . number_format((float) $koifind->budget_min) : 'Any')
            . ' – '
            . ($koifind->budget_max ? '৳' . number_format((float) $koifind->budget_max) : 'Any');
    @endphp

    <div class="space-y-6">

        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('admin.koifind.index') }}"
                class="inline-flex items-center gap-1 text-xs font-semibold text-primary hover:text-primary-dark transition-colors">
                <i class="material-icons text-[16px]">arrow_back</i> All KoiFind requests
            </a>
            <span class="badge {{ $statusBadges[$koifind->status] ?? 'badge-secondary' }}">
                {{ ucwords(str_replace('_', ' ', $koifind->status)) }}
            </span>
        </div>

        {{-- Request overview --}}
        <div class="card">
            <div class="card-header">
                <h5 class="text-base font-bold text-dark mb-0">{{ $koifind->title }}</h5>
                <p class="text-xs text-muted mb-0">
                    Submitted {{ $koifind->created_at?->format('d M Y, h:i A') }} · #{{ $koifind->id }}
                </p>
            </div>
            <div class="card-body">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="rounded-xl bg-gray-50 p-4">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Seeker</p>
                        <p class="text-sm font-semibold text-dark mb-0">{{ $koifind->user->name ?? '—' }}</p>
                        <p class="text-xs text-muted mb-0">{{ $koifind->user->email ?? '' }}</p>
                    </div>
                    <div class="rounded-xl bg-gray-50 p-4">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Assigned Agent</p>
                        <p class="text-sm font-semibold text-dark mb-0">{{ $koifind->agent->name ?? 'Unassigned' }}</p>
                        @if ($koifind->agent)
                            <p class="text-xs text-muted mb-0">{{ $koifind->agent->email ?? '' }}</p>
                        @endif
                    </div>
                    <div class="rounded-xl bg-gray-50 p-4">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Listing Type</p>
                        <p class="text-sm font-semibold text-dark mb-0">{{ ucfirst($koifind->listing_type) }}</p>
                        <p class="text-xs text-muted mb-0">{{ $koifind->bedrooms ? $koifind->bedrooms . ' bedrooms' : 'Any bedrooms' }}</p>
                    </div>
                    <div class="rounded-xl bg-gray-50 p-4">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Budget</p>
                        <p class="text-sm font-semibold text-dark mb-0">{{ $budget }}</p>
                        <p class="text-xs text-muted mb-0">
                            {{ $koifind->preferred_area ?: 'Any area' }}
                            @if ($koifind->preferred_date)
                                · by {{ $koifind->preferred_date->format('d M Y') }}
                            @endif
                        </p>
                    </div>
                </div>

                @if ($koifind->notes)
                    <div class="mt-4 rounded-xl border border-gray-100 p-4">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Requirements</p>
                        <p class="text-sm text-dark mb-0 whitespace-pre-line">{{ $koifind->notes }}</p>
                    </div>
                @endif
            </div>
        </div>

        {{-- Agent candidates --}}
        <div class="card">
            <div class="card-header flex items-center justify-between">
                <h5 class="text-base font-bold text-dark mb-0">Agent Candidates ({{ $koifind->candidates->count() }})</h5>
            </div>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Property</th>
                            <th>Price</th>
                            <th>Listing</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($koifind->candidates as $candidate)
                            <tr>
                                <td>
                                    <div class="text-xs font-semibold text-dark">{{ $candidate->description ?: 'Candidate property' }}</div>
                                    @if ($candidate->address)
                                        <div class="text-[10px] text-muted">{{ $candidate->address }}</div>
                                    @endif
                                </td>
                                <td class="text-xs font-bold text-dark whitespace-nowrap">
                                    {{ $candidate->price ? '৳' . number_format((float) $candidate->price) : '—' }}
                                </td>
                                <td class="text-xs">
                                    @if ($candidate->listing)
                                        <a href="{{ route('admin.listings.show', $candidate->listing) }}"
                                            class="text-primary font-medium hover:underline">
                                            {{ Str::limit($candidate->listing->title, 32) }}
                                        </a>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $statusBadges[$candidate->status] ?? 'badge-secondary' }}">
                                        {{ ucfirst($candidate->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-xs text-muted py-6">No candidates submitted yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Shortlists --}}
        <div class="card">
            <div class="card-header">
                <h5 class="text-base font-bold text-dark mb-0">Shortlists ({{ $koifind->shortlists->count() }})</h5>
            </div>
            <div class="card-body">
                @forelse($koifind->shortlists as $shortlist)
                    <div class="py-3 {{ !$loop->last ? 'border-b border-gray-50' : '' }}">
                        <p class="text-sm font-semibold text-dark mb-0">{{ $shortlist->name }}</p>
                        @if ($shortlist->notes)
                            <p class="text-xs text-muted mt-1 mb-0">{{ $shortlist->notes }}</p>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-muted text-center py-4 mb-0">No shortlists created yet.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
