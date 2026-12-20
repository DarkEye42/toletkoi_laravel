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
            'accepted' => 'bg-green-50 text-green-700',
        ];
        $isOwner = (int) $koifind->user_id === (int) auth()->id();
        $isActive = in_array($koifind->status, ['pending', 'assigned', 'in_progress'], true);
        $canComplete = in_array($koifind->status, ['assigned', 'in_progress'], true);
        $pendingApplications = $koifind->applications->where('status', 'pending');
        $acceptedApplication = $koifind->applications->firstWhere('status', 'accepted');
        $agreedBounty = $koifind->bounty ?? $acceptedApplication?->offered_bounty;
        $isNegotiable = $koifind->bounty_negotiable || $koifind->bounty === null;
    @endphp

    @if(session('success'))
        <div class="rounded-xl bg-green-50 px-4 py-3 text-sm font-medium text-green-700">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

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
                <div class="sm:col-span-2"><span class="text-muted">Assigned Hunter:</span> <span class="font-medium text-dark">{{ $koifind->agent->name }}</span></div>
            @endif
        </div>

        <div class="mt-4 flex flex-wrap items-center gap-3 border-t border-gray-100 pt-4">
            <div class="text-sm">
                <span class="text-muted">Bounty:</span>
                @if($isNegotiable && $koifind->bounty === null)
                    <span class="font-semibold text-dark">Negotiable (hunter offers)</span>
                @elseif($agreedBounty !== null)
                    <span class="font-semibold text-primary">৳{{ number_format((float) $agreedBounty) }}</span>
                @else
                    <span class="font-semibold text-dark">Not set</span>
                @endif
                @if($koifind->bounty_paid_at)
                    <span class="ml-2 inline-flex rounded-full bg-green-50 px-2 py-1 text-xs font-medium text-green-700">Paid</span>
                @endif
            </div>
            @if($isOwner && $isActive)
                <form method="POST" action="{{ route('dashboard.koifind.cancel', $koifind) }}" class="ml-auto" onsubmit="return confirm('Cancel this KoiFind request?');">
                    @csrf
                    <button type="submit" class="rounded-lg border border-gray-200 px-3 py-1.5 text-sm font-medium text-gray-600 hover:bg-gray-50">Cancel Request</button>
                </form>
            @endif
            @if($isOwner && $canComplete)
                <form method="POST" action="{{ route('dashboard.koifind.complete', $koifind) }}">
                    @csrf
                    <button type="submit" class="rounded-lg bg-green-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-green-700">Mark Complete</button>
                </form>
            @endif
        </div>
    </div>

    {{-- Bounty Payment --}}
    @if($isOwner && $koifind->agent_id && $agreedBounty !== null && ! $koifind->bounty_paid_at)
        <div class="rounded-2xl bg-white p-6 shadow-sm border border-gray-100">
            <h3 class="text-lg font-semibold text-dark">Pay Bounty</h3>
            <p class="mt-1 text-sm text-muted">Pay the agreed bounty of <span class="font-semibold text-primary">৳{{ number_format((float) $agreedBounty) }}</span> to unlock the property owner's contact for the hunter's candidate listings.</p>
            <form method="POST" action="{{ route('dashboard.koifind.bounty.checkout', $koifind) }}" class="mt-4 flex flex-wrap items-center gap-3">
                @csrf
                <select name="gateway" class="rounded-lg border border-gray-200 px-3 py-2 text-sm">
                    @foreach($gateways as $key => $label)
                        <option value="{{ $key }}" @selected($key === $defaultGateway)>{{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-dark">Pay Bounty</button>
            </form>
        </div>
    @endif

    {{-- Applications --}}
    <div>
        <h3 class="text-lg font-semibold text-dark mb-4">Hunter Applications ({{ $koifind->applications->count() }})</h3>
        @if($koifind->applications->count())
            <div class="space-y-4">
                @foreach($koifind->applications as $application)
                    <div class="rounded-2xl bg-white p-4 shadow-sm border border-gray-100">
                        <div class="flex items-start justify-between gap-4">
                            <div class="min-w-0">
                                <p class="font-medium text-dark">{{ $application->user?->name ?? 'Hunter' }}</p>
                                <p class="mt-1 text-sm text-muted">
                                    Completion date: <span class="font-medium text-dark">{{ $application->completion_date?->format('Y-m-d') }}</span>
                                </p>
                                @if($application->offered_bounty !== null)
                                    <p class="mt-1 text-sm text-muted">
                                        Offered bounty: <span class="font-semibold text-primary">৳{{ number_format((float) $application->offered_bounty) }}</span>
                                    </p>
                                @endif
                                @if($application->message)
                                    <p class="mt-2 text-sm text-gray-600">{{ $application->message }}</p>
                                @endif
                            </div>
                            <span class="inline-flex shrink-0 rounded-full px-2 py-1 text-xs font-medium {{ $statusStyles[$application->status] ?? 'bg-gray-50 text-gray-700' }}">{{ ucfirst($application->status) }}</span>
                        </div>

                        @if($isOwner && $koifind->status === 'pending' && $application->status === 'pending')
                            <div class="mt-3 flex flex-wrap gap-2 border-t border-gray-100 pt-3">
                                <form method="POST" action="{{ route('dashboard.koifind.applications.accept', [$koifind, $application]) }}">
                                    @csrf
                                    <button type="submit" class="rounded-lg bg-primary px-3 py-1.5 text-sm font-medium text-white hover:bg-primary-dark">Accept</button>
                                </form>
                                <form method="POST" action="{{ route('dashboard.koifind.applications.reject', [$koifind, $application]) }}">
                                    @csrf
                                    <button type="submit" class="rounded-lg border border-gray-200 px-3 py-1.5 text-sm font-medium text-gray-600 hover:bg-gray-50">Reject</button>
                                </form>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-muted text-sm">No applications yet. Verified hunters can apply from the public job page.</p>
        @endif
    </div>

    {{-- Contact Hunter --}}
    @if($isOwner && $koifind->agent_id)
        <div class="rounded-2xl bg-white p-6 shadow-sm border border-gray-100">
            <h3 class="text-lg font-semibold text-dark">Message Hunter</h3>
            <p class="mt-1 text-sm text-muted">Send a message to {{ $koifind->agent->name ?? 'your assigned hunter' }}.</p>
            <form method="POST" action="{{ route('dashboard.koifind.contact-hunter', $koifind) }}" class="mt-4 space-y-3">
                @csrf
                @if($koifind->candidates->whereNotNull('listing_id')->count())
                    <select name="candidate_id" class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm">
                        <option value="">General question about this job</option>
                        @foreach($koifind->candidates->whereNotNull('listing_id') as $candidate)
                            <option value="{{ $candidate->id }}">{{ Str::limit($candidate->listing?->title ?? $candidate->description ?? 'Candidate', 60) }}</option>
                        @endforeach
                    </select>
                @endif
                <textarea name="body" rows="3" required maxlength="2000" class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm" placeholder="Write your message...">{{ old('body') }}</textarea>
                <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-dark">Message Hunter</button>
            </form>
        </div>
    @endif

    {{-- Candidates --}}
    <div>
        <h3 class="text-lg font-semibold text-dark mb-4">Hunter Candidates ({{ $koifind->candidates->count() }})</h3>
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
            <p class="text-muted text-sm">No candidates yet. Your assigned hunter will submit candidate properties here.</p>
        @endif
    </div>
</div>
@endsection
