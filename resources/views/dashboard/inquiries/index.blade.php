@extends('layouts.dashboard')

@section('title', 'My Inquiries')
@section('header', 'My Inquiries')

@section('content')
<div class="space-y-6">
    <div class="card">
        <div class="card-body">
            <h4 class="text-xl font-bold text-dark">{{ $isHost ? 'Inquiries Received' : 'Unlocked Contacts' }}</h4>
            <p class="text-sm text-muted mt-1 mb-0">
                {{ $isHost
                    ? 'People who unlocked your contact details or sent you an inquiry.'
                    : 'Properties whose contact details you have unlocked.' }}
            </p>
        </div>
    </div>

    <div class="card">
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Property</th>
                        <th>{{ $isHost ? 'From' : 'Owner' }}</th>
                        <th>Credits</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($unlocks as $unlock)
                        @php $listing = $unlock->lead; @endphp
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    @if($listing?->primaryImage)
                                        <img src="{{ Storage::disk('public')->url($listing->primaryImage->thumbnail_path ?: $listing->primaryImage->path) }}" alt="{{ $listing->title }}" class="h-10 w-10 rounded-lg object-cover">
                                    @else
                                        <div class="h-10 w-10 rounded-lg bg-primary/5 flex items-center justify-center">
                                            <i class="material-icons text-primary/40 text-[18px]">apartment</i>
                                        </div>
                                    @endif
                                    <div>
                                        @if($listing)
                                            <a href="{{ $listing->getUrl() }}" class="font-semibold text-dark text-sm hover:text-primary transition-colors">{{ Str::limit($listing->title, 36) }}</a>
                                        @else
                                            <span class="font-semibold text-dark text-sm">Listing removed</span>
                                        @endif
                                        <p class="text-[11px] text-muted mb-0">{{ $listing?->address }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="text-muted">
                                {{ $isHost ? ($unlock->user?->name ?? 'Guest') : ($listing?->user?->name ?? '—') }}
                            </td>
                            <td class="font-bold text-dark">{{ number_format($unlock->credits_used) }}</td>
                            <td class="text-muted">{{ $unlock->created_at->format('M j, Y') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-10">
                                {{ $isHost ? 'No contact requests yet.' : 'You have not unlocked any contacts yet.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($unlocks->hasPages())
            <div class="p-4">{{ $unlocks->links() }}</div>
        @endif
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="text-base font-bold text-dark">{{ $isHost ? 'Inquiry Messages' : 'My Inquiry Messages' }}</h5>
        </div>
        <div class="divide-y divide-gray-100">
            @forelse($leads as $lead)
                <div class="px-4 py-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-sm font-semibold text-dark mb-0">
                            {{ $lead->listing?->title ?? 'Listing removed' }}
                        </p>
                        <span class="badge badge-info">{{ ucfirst($lead->status) }}</span>
                    </div>
                    <p class="text-xs text-muted mt-1 mb-0">
                        {{ $isHost ? 'From ' . ($lead->user?->name ?? 'Guest') : 'To ' . ($lead->owner?->name ?? 'Owner') }}
                        · {{ $lead->created_at->diffForHumans() }}
                    </p>
                    @if($lead->message)
                        <p class="text-sm text-gray-700 mt-2 mb-0">{{ $lead->message }}</p>
                    @endif
                </div>
            @empty
                <div class="p-10 text-center text-muted text-sm">No inquiry messages yet.</div>
            @endforelse
        </div>
        @if($leads->hasPages())
            <div class="p-4">{{ $leads->links() }}</div>
        @endif
    </div>
</div>
@endsection
