@extends('layouts.dashboard')
@section('title', 'My Posts')
@section('header', 'My Posts')

@section('content')
@php
    $statusStyles = [
        'pending' => 'bg-amber-50 text-amber-700',
        'assigned' => 'bg-blue-50 text-blue-700',
        'in_progress' => 'bg-indigo-50 text-indigo-700',
        'completed' => 'bg-green-50 text-green-700',
        'cancelled' => 'bg-gray-100 text-gray-600',
    ];
@endphp
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="text-xl font-bold text-dark">My KoiFind Posts</h3>
            <p class="mt-1 text-sm text-muted">Track your requests, applicants, and offered properties.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('dashboard.koifind.offers') }}" class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Manage Offers</a>
            <a href="{{ route('dashboard.koifind.create') }}" class="rounded-lg bg-primary px-4 py-2 text-sm font-bold text-white hover:bg-primary-dark">Post a New Request</a>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('dashboard.koifind.posts') }}" class="rounded-full px-3 py-1.5 text-xs font-medium {{ $currentStatus === '' ? 'bg-primary text-white' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50' }}">All</a>
        @foreach(\App\Models\KoifindRequest::STATUSES as $status)
            <a href="{{ route('dashboard.koifind.posts', ['status' => $status]) }}" class="rounded-full px-3 py-1.5 text-xs font-medium {{ $currentStatus === $status ? 'bg-primary text-white' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50' }}">{{ ucwords(str_replace('_', ' ', $status)) }}</a>
        @endforeach
    </div>

    @if($requests->count())
        <div class="space-y-4">
            @foreach($requests as $req)
                <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm transition hover:border-primary/30">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="min-w-0">
                            <a href="{{ route('dashboard.koifind.show', $req) }}" class="text-base font-semibold text-dark hover:text-primary">{{ $req->title }}</a>
                            <p class="mt-1 text-sm text-muted">
                                {{ ucfirst($req->listing_type) }}
                                @if($req->preferred_area) · {{ $req->preferred_area }} @endif
                                · {{ $req->budget_min ? '৳'.number_format((float) $req->budget_min) : 'Any' }} – {{ $req->budget_max ? '৳'.number_format((float) $req->budget_max) : 'Any' }}
                            </p>
                            <div class="mt-2 flex flex-wrap items-center gap-3 text-xs text-muted">
                                <span class="font-semibold text-primary">{{ $req->bounty !== null ? '৳'.number_format((float) $req->bounty) : 'Negotiable' }}</span>
                                @if($req->bounty_negotiable && $req->bounty !== null)
                                    <span>Agreed bounty</span>
                                @endif
                                @if($req->bounty_paid_at)
                                    <span class="rounded-full bg-green-50 px-2 py-0.5 font-medium text-green-700">Bounty Paid</span>
                                @endif
                                <span>{{ $req->applications_count }} {{ Str::plural('offer', $req->applications_count) }}</span>
                                <span>{{ $req->candidates_count }} {{ Str::plural('candidate', $req->candidates_count) }}</span>
                                <span>Posted {{ $req->created_at->format('d M Y') }}</span>
                            </div>
                        </div>
                        <div class="flex shrink-0 flex-col items-end gap-2">
                            <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium {{ $statusStyles[$req->status] ?? 'bg-gray-50 text-gray-700' }}">{{ ucwords(str_replace('_', ' ', $req->status)) }}</span>
                            <a href="{{ route('dashboard.koifind.show', $req) }}" class="text-sm font-medium text-primary hover:underline">Manage</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <div>{{ $requests->links() }}</div>
    @else
        <div class="rounded-2xl border border-dashed border-gray-200 bg-white p-10 text-center">
            <p class="text-sm text-muted">You have not posted any KoiFind requests yet.</p>
            <a href="{{ route('dashboard.koifind.create') }}" class="mt-4 inline-block rounded-lg bg-primary px-5 py-2.5 text-sm font-bold text-white hover:bg-primary-dark">Post a New Request</a>
        </div>
    @endif
</div>
@endsection
