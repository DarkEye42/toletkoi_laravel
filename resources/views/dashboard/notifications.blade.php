@extends('layouts.dashboard')

@section('title', 'Notifications')
@section('header', 'Notifications')

@section('header-actions')
    @if($unreadCount > 0)
        <form method="POST" action="{{ route('dashboard.notifications.read-all') }}">
            @csrf
            <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-xs font-semibold text-white hover:bg-primary-dark transition">
                Mark All Read ({{ $unreadCount }})
            </button>
        </form>
    @endif
@endsection

@section('content')
<div class="max-w-4xl space-y-4">
    @forelse($notifications as $notification)
        @php $data = $notification->data; @endphp
        <div class="rounded-2xl bg-white p-5 shadow-sm border {{ $notification->read_at ? 'border-gray-100' : 'border-primary/30 bg-primary/5' }} flex items-start justify-between gap-4">
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <h4 class="text-sm font-bold text-dark mb-0">{{ $data['title'] ?? 'Notification' }}</h4>
                    @if(!$notification->read_at)
                        <span class="rounded-full bg-primary px-2 py-0.5 text-[10px] font-bold text-white">New</span>
                    @endif
                </div>
                <p class="text-xs text-gray-600 mt-1 mb-0">{{ $data['message'] ?? '' }}</p>
                <p class="text-[11px] text-muted mt-1 mb-0">{{ $notification->created_at->diffForHumans() }}</p>
            </div>
            @if(!empty($data['action_url']))
                <a href="{{ $data['action_url'] }}" class="shrink-0 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-dark hover:border-primary hover:text-primary transition">
                    View
                </a>
            @endif
        </div>
    @empty
        <div class="rounded-2xl bg-white p-12 text-center shadow-sm border border-gray-100">
            <i class="material-icons text-gray-300 text-4xl">notifications_none</i>
            <h3 class="mt-3 text-base font-bold text-dark">No notifications yet</h3>
            <p class="mt-1 text-xs text-muted mb-0">Listing moderation updates, expiry reminders, and unlock receipts will appear here.</p>
        </div>
    @endforelse

    <div class="mt-4">
        {{ $notifications->links() }}
    </div>
</div>
@endsection
