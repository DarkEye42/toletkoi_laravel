@extends('layouts.dashboard')

@section('title', 'My Inquiries')
@section('header', 'My Inquiries')

@section('content')
    <div class="space-y-8">

        {{-- Leads I sent (as seeker) or received (as host) --}}
        <div class="overflow-hidden rounded-2xl bg-white shadow-sm border border-gray-100">
            <div class="border-b border-gray-100 px-6 py-4">
                <h3 class="text-sm font-semibold uppercase tracking-wider text-muted">
                    {{ $isHost ? 'Leads Received' : 'My Leads' }}
                </h3>
            </div>

            @if($leads->count())
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-muted">
                                {{ $isHost ? 'From' : 'Listing' }}</th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-muted">Message</th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-muted">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach($leads as $lead)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm">
                                    {{ $isHost ? ($lead->user->name ?? '—') : ($lead->listing->title ?? '—') }}
                                </td>
                                <td class="px-6 py-4 text-sm text-muted">{{ Str::limit($lead->message, 80) }}</td>
                                <td class="px-6 py-4 text-sm text-muted">{{ $lead->created_at->format('M j, Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="px-6 py-4">{{ $leads->links() }}</div>
            @else
                <div class="px-6 py-12 text-center text-sm text-muted">
                    {{ $isHost ? 'No leads received yet.' : 'You have not sent any inquiries yet.' }}
                </div>
            @endif
        </div>

        {{-- Contact unlocks --}}
        <div class="overflow-hidden rounded-2xl bg-white shadow-sm border border-gray-100">
            <div class="border-b border-gray-100 px-6 py-4">
                <h3 class="text-sm font-semibold uppercase tracking-wider text-muted">Contact Unlocks</h3>
            </div>

            @if($unlocks->count())
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-muted">User</th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-muted">Listing</th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-muted">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach($unlocks as $unlock)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm">{{ $unlock->user->name ?? '—' }}</td>
                                <td class="px-6 py-4 text-sm">{{ $unlock->lead?->listing?->title ?? '—' }}</td>
                                <td class="px-6 py-4 text-sm text-muted">{{ $unlock->created_at->format('M j, Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="px-6 py-4">{{ $unlocks->links() }}</div>
            @else
                <div class="px-6 py-12 text-center text-sm text-muted">No contact unlocks yet.</div>
            @endif
        </div>

    </div>
@endsection
