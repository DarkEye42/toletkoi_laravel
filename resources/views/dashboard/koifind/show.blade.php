@extends('layouts.dashboard')
@section('title', 'KoiFind Details')
@section('header', 'KoiFind: ' . Str::limit($koifind->title, 40))

@section('content')
<div class="max-w-3xl space-y-8">
    @php
        $statusStyles = [
            'pending' => 'bg-amber-50 text-amber-700',
            'assigned' => 'bg-blue-50 text-blue-700',
            'in_progress' => 'bg-indigo-50 text-indigo-700',
            'completed' => 'bg-green-50 text-green-700',
            'cancelled' => 'bg-gray-100 text-gray-600',
            'shortlisted' => 'bg-blue-50 text-blue-700',
            'selected' => 'bg-green-50 text-green-700',
            'rejected' => 'bg-gray-100 text-gray-600',
        ];
    @endphp

    {{-- Request Details --}}
    <div class="rounded-2xl bg-white p-6 shadow-sm border border-gray-100">
        <div class="flex items-center justify-between gap-4">
            <h3 class="text-lg font-semibold text-dark">Request Details</h3>
            <span class="inline-flex rounded-full px-2 py-1 text-xs font-medium {{ $statusStyles[$koifind->status] ?? 'bg-gray-50 text-gray-700' }}">{{ ucwords(str_replace('_', ' ', $koifind->status)) }}</span>
        </div>
        <div class="mt-4 grid gap-3 sm:grid-cols-2 text-sm">
            <div><span class="text-muted">Type:</span> <span class="font-medium text-dark">{{ ucfirst($koifind->listing_type) }}</span></div>
            <div><span class="text-muted">Budget:</span> <span class="font-medium text-dark">{{ $koifind->budget_min ? '৳'.number_format((float) $koifind->budget_min) : 'Any' }} – {{ $koifind->budget_max ? '৳'.number_format((float) $koifind->budget_max) : 'Any' }}</span></div>
            <div><span class="text-muted">Bedrooms:</span> <span class="font-medium text-dark">{{ $koifind->bedrooms ?? 'Any' }}</span></div>
            <div><span class="text-muted">Preferred Date:</span> <span class="font-medium text-dark">{{ $koifind->preferred_date?->format('d M Y') ?? 'Flexible' }}</span></div>
            @if($koifind->preferred_area)
                <div class="sm:col-span-2"><span class="text-muted">Preferred Area:</span> <span class="font-medium text-dark">{{ $koifind->preferred_area }}</span></div>
            @endif
            @if($koifind->notes)
                <div class="sm:col-span-2"><span class="text-muted">Requirements:</span> <span class="font-medium text-dark">{{ $koifind->notes }}</span></div>
            @endif
            @if($koifind->agent)
                <div class="sm:col-span-2"><span class="text-muted">Assigned Agent:</span> <span class="font-medium text-dark">{{ $koifind->agent->name }}</span></div>
            @endif
        </div>
    </div>

    {{-- Candidates --}}
    <div>
        <h3 class="text-lg font-semibold text-dark mb-4">Agent Candidates ({{ $koifind->candidates->count() }})</h3>
        @if($koifind->candidates->count())
            <div class="space-y-4">
                @foreach($koifind->candidates as $candidate)
                    <div class="rounded-2xl bg-white p-4 shadow-sm border border-gray-100">
                        <div class="flex items-start justify-between gap-4">
                            <div class="min-w-0">
                                <p class="font-medium text-dark">{{ $candidate->description ?: 'Candidate property' }}</p>
                                @if($candidate->address)
                                    <p class="text-sm text-muted mt-1">{{ $candidate->address }}</p>
                                @endif
                                @if($candidate->price)
                                    <p class="text-sm font-semibold text-primary mt-1">৳{{ number_format((float) $candidate->price) }}</p>
                                @endif
                                @if($candidate->listing)
                                    <a href="{{ $candidate->listing->getUrl() }}" class="mt-2 inline-block text-sm font-medium text-primary hover:underline">View listing</a>
                                @endif
                            </div>
                            <span class="inline-flex shrink-0 rounded-full px-2 py-1 text-xs font-medium {{ $statusStyles[$candidate->status] ?? 'bg-gray-50 text-gray-700' }}">{{ ucfirst($candidate->status) }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-muted text-sm">No candidates yet. Agents will be notified about your request.</p>
        @endif
    </div>
</div>
@endsection
