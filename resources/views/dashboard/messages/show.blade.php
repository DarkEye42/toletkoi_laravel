@extends('layouts.dashboard')

@section('title', 'Conversation')
@section('header', 'Conversation')

@section('header-actions')
<a href="{{ route('dashboard.messages.index') }}" class="rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-600 transition hover:border-primary hover:text-primary">
    Back to Messages
</a>
@endsection

@section('content')
@php
    $user = auth()->user();
    $other = $conversation->otherParticipant($user);
    $listing = $conversation->listing;
@endphp

<div class="mx-auto max-w-3xl space-y-6">
    <div class="card">
        <div class="card-body flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-primary/10 text-primary">
                    <i class="material-icons">person</i>
                </div>
                <div>
                    <p class="text-sm font-bold text-dark mb-0">{{ $other?->name ?? 'Member' }}</p>
                    @if($listing)
                        <a href="{{ $listing->getUrl() }}" class="text-[11px] text-primary hover:underline">{{ $listing->title }}</a>
                    @else
                        <span class="text-[11px] text-muted">Listing removed</span>
                    @endif
                </div>
            </div>
            @if($listing)
                <a href="{{ $listing->getUrl() }}" class="rounded-lg border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-600 transition hover:border-primary hover:text-primary">
                    View Property
                </a>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="max-h-[55vh] space-y-4 overflow-y-auto p-5">
            @forelse($conversation->messages as $message)
                @php $mine = $message->sender_id === $user->id; @endphp
                <div class="flex {{ $mine ? 'justify-end' : 'justify-start' }}">
                    <div class="max-w-[80%]">
                        <div class="rounded-2xl px-4 py-3 text-sm leading-relaxed {{ $mine ? 'rounded-br-md bg-primary text-white' : 'rounded-bl-md bg-gray-100 text-gray-700' }}">
                            {!! nl2br(e($message->body)) !!}
                        </div>
                        <p class="mt-1 text-[10px] text-muted {{ $mine ? 'text-right' : '' }}">
                            {{ $message->sender?->name ?? 'Member' }} &middot; {{ $message->created_at->format('M j, g:i A') }}
                        </p>
                    </div>
                </div>
            @empty
                <div class="py-10 text-center text-sm text-muted">No messages in this conversation yet.</div>
            @endforelse
        </div>

        <div class="border-t border-gray-100 p-5">
            <form method="POST" action="{{ route('dashboard.messages.store', $conversation) }}" class="space-y-3">
                @csrf
                <textarea name="body" rows="3" required maxlength="2000" placeholder="Write a reply..."
                          class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm text-dark focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">{{ old('body') }}</textarea>
                @error('body')
                    <p class="text-xs text-red-600 mb-0">{{ $message }}</p>
                @enderror
                <div class="flex justify-end">
                    <button type="submit" class="rounded-lg bg-primary px-5 py-2.5 text-xs font-bold text-white transition hover:bg-primary-dark">
                        Send Reply
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
