@extends('layouts.dashboard')
@section('title', 'Manage Offers')
@section('header', 'Manage Offers')

@section('content')
@php
    $statusStyles = [
        'pending' => 'bg-amber-50 text-amber-700',
        'accepted' => 'bg-green-50 text-green-700',
        'rejected' => 'bg-gray-100 text-gray-600',
    ];
@endphp
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="text-xl font-bold text-dark">Manage Offers</h3>
            <p class="mt-1 text-sm text-muted">Review hunter applications and bounty offers for your KoiFind jobs.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('dashboard.koifind.posts') }}" class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">My Posts</a>
            <a href="{{ route('dashboard.koifind.create') }}" class="rounded-lg bg-primary px-4 py-2 text-sm font-bold text-white hover:bg-primary-dark">Post a New Request</a>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('dashboard.koifind.offers') }}" class="rounded-full px-3 py-1.5 text-xs font-medium {{ $currentStatus === '' ? 'bg-primary text-white' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50' }}">All</a>
        @foreach(\App\Models\KoifindApplication::STATUSES as $status)
            <a href="{{ route('dashboard.koifind.offers', ['status' => $status]) }}" class="rounded-full px-3 py-1.5 text-xs font-medium {{ $currentStatus === $status ? 'bg-primary text-white' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50' }}">{{ ucfirst($status) }}</a>
        @endforeach
    </div>

    @if($applications->count())
        <div class="space-y-4">
            @foreach($applications as $application)
                @php($job = $application->koifindRequest)
                <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="min-w-0">
                            <a href="{{ route('dashboard.koifind.show', $job) }}" class="text-base font-semibold text-dark hover:text-primary">{{ $job->title }}</a>
                            <p class="mt-1 text-sm text-muted">
                                Applied by <span class="font-medium text-dark">{{ $application->user->name }}</span>
                                · {{ $application->user->email }}
                            </p>
                            @if($application->message)
                                <p class="mt-2 text-sm text-gray-700">{{ $application->message }}</p>
                            @endif
                            <div class="mt-3 flex flex-wrap items-center gap-3 text-xs text-muted">
                                @if($application->offered_bounty !== null)
                                    <span class="font-semibold text-primary">Offered bounty: ৳{{ number_format((float) $application->offered_bounty) }}</span>
                                @endif
                                <span>Completion date: <span class="font-medium text-dark">{{ $application->completion_date?->format('Y-m-d') }}</span></span>
                                <span>Applied {{ $application->created_at->format('d M Y') }}</span>
                            </div>
                        </div>
                        <span class="inline-flex shrink-0 rounded-full px-2.5 py-1 text-xs font-medium {{ $statusStyles[$application->status] ?? 'bg-gray-50 text-gray-700' }}">{{ ucfirst($application->status) }}</span>
                    </div>
                </div>
            @endforeach
        </div>
        <div>{{ $applications->links() }}</div>
    @else
        <div class="rounded-2xl border border-dashed border-gray-200 bg-white p-10 text-center">
            <p class="text-sm text-muted">No offers yet. New hunter applications will appear here.</p>
        </div>
    @endif
</div>
@endsection
