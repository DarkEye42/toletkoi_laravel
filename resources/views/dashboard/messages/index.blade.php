@extends('layouts.dashboard')

@section('title', 'Messages')
@section('header', 'Messages')

@section('content')
<div class="space-y-6">
    <div class="card">
        <div class="card-body">
            <h4 class="text-xl font-bold text-dark">Messages</h4>
            <p class="text-sm text-muted mt-1 mb-0">Conversations with property owners and renters.</p>
        </div>
    </div>

    <div class="card">
        <div class="divide-y divide-gray-100">
            @forelse($conversations as $conversation)
                @php
                    $other = $conversation->otherParticipant(auth()->user());
                    $latest = $conversation->latestMessage;
                    $listing = $conversation->listing;
                @endphp
                <a href="{{ route('dashboard.messages.show', $conversation) }}" class="flex gap-4 px-5 py-4 transition-colors hover:bg-gray-50">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-primary/10 text-primary">
                        @if($listing?->primaryImage)
                            <img src="{{ Storage::disk('public')->url($listing->primaryImage->thumbnail_path ?: $listing->primaryImage->path) }}" alt="" class="h-full w-full object-cover">
                        @else
                            <i class="material-icons">chat</i>
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-sm font-bold text-dark mb-0">{{ $other?->name ?? 'Member' }}</p>
                            @if(($conversation->unread_count ?? 0) > 0)
                                <span class="rounded-full bg-primary px-2 py-0.5 text-[10px] font-bold text-white">{{ $conversation->unread_count }} new</span>
                            @endif
                            <span class="ml-auto text-[11px] text-muted">
                                {{ $conversation->last_message_at?->diffForHumans() ?? $conversation->created_at->diffForHumans() }}
                            </span>
                        </div>
                        <p class="truncate text-[11px] text-muted mb-1">
                            {{ $listing?->title ?? 'Listing removed' }}
                        </p>
                        <p class="truncate text-sm text-gray-600 mb-0">
                            @if($latest)
                                {{ $latest->sender_id === auth()->id() ? 'You: ' : '' }}{{ $latest->body }}
                            @else
                                No messages yet.
                            @endif
                        </p>
                    </div>
                </a>
            @empty
                <div class="p-12 text-center">
                    <i class="material-icons text-gray-300 text-[42px]">chat_bubble_outline</i>
                    <p class="mt-2 text-sm font-semibold text-dark mb-1">No conversations yet</p>
                    <p class="text-xs text-muted mb-3">Open a property listing and message the owner to start a conversation.</p>
                    <a href="{{ route('listings.index') }}" class="inline-flex rounded-lg bg-primary px-4 py-2 text-xs font-bold text-white hover:bg-primary-dark transition">Browse Listings</a>
                </div>
            @endforelse
        </div>
        @if($conversations->hasPages())
            <div class="border-t border-gray-100 p-4">{{ $conversations->links() }}</div>
        @endif
    </div>
</div>
@endsection
