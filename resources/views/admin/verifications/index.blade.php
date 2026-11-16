@extends('layouts.admin')
@section('title', 'Verification Queue')
@section('header', 'Verification Queue')

@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-3 gap-4">
        <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
            <p class="text-sm text-muted">Pending</p>
            <p class="mt-1 text-2xl font-bold text-dark">{{ $counts['pending'] }}</p>
        </div>
        <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
            <p class="text-sm text-muted">Approved</p>
            <p class="mt-1 text-2xl font-bold text-dark">{{ $counts['approved'] }}</p>
        </div>
        <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
            <p class="text-sm text-muted">Rejected</p>
            <p class="mt-1 text-2xl font-bold text-dark">{{ $counts['rejected'] }}</p>
        </div>
    </div>

    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.verifications.index') }}" class="rounded-lg px-3 py-2 text-sm font-semibold {{ request('status') ? 'bg-gray-100 text-dark' : 'bg-primary text-white' }}">All</a>
        @foreach (['pending', 'approved', 'rejected'] as $status)
            <a href="{{ route('admin.verifications.index', ['status' => $status]) }}"
               class="rounded-lg px-3 py-2 text-sm font-semibold {{ request('status') === $status ? 'bg-primary text-white' : 'bg-gray-100 text-dark' }}">
                {{ ucfirst($status) }}
            </a>
        @endforeach
    </div>

    <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-gray-100 text-sm">
            <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th class="px-5 py-3">User</th>
                    <th class="px-5 py-3">Type</th>
                    <th class="px-5 py-3">Documents</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3">Submitted</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @forelse ($verifications as $verification)
                    <tr>
                        <td class="px-5 py-4">
                            <p class="font-semibold text-dark">{{ $verification->user?->name ?? 'Deleted user' }}</p>
                            <p class="text-xs text-muted">{{ $verification->user?->email }}</p>
                        </td>
                        <td class="px-5 py-4">{{ $verification->verificationType?->name ?? '—' }}</td>
                        <td class="px-5 py-4">
                            @forelse ($verification->documents as $document)
                                <a href="{{ route('admin.verifications.download', [$verification, $document]) }}"
                                   class="block text-primary hover:underline">{{ $document->original_name }}</a>
                            @empty
                                <span class="text-muted">No document</span>
                            @endforelse
                        </td>
                        <td class="px-5 py-4">
                            <span class="inline-flex rounded-full px-2 py-1 text-xs font-medium
                                {{ $verification->status === 'approved' ? 'bg-green-50 text-green-700' : '' }}
                                {{ $verification->status === 'pending' ? 'bg-yellow-50 text-yellow-700' : '' }}
                                {{ $verification->status === 'rejected' ? 'bg-red-50 text-red-700' : '' }}">
                                {{ ucfirst($verification->status) }}
                            </span>
                            @if ($verification->rejection_reason)
                                <p class="mt-1 text-xs text-red-600">{{ $verification->rejection_reason }}</p>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-muted">{{ $verification->created_at->format('d M Y H:i') }}</td>
                        <td class="px-5 py-4">
                            @if ($verification->status === 'pending')
                                <div class="flex flex-col items-end gap-2">
                                    <form method="POST" action="{{ route('admin.verifications.approve', $verification) }}">
                                        @csrf
                                        <button class="rounded-lg bg-primary px-3 py-2 text-xs font-bold text-white hover:bg-primary-dark">Approve</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.verifications.reject', $verification) }}" class="flex items-center gap-2">
                                        @csrf
                                        <input type="text" name="rejection_reason" required maxlength="500" placeholder="Rejection reason"
                                               class="w-40 rounded-lg border-gray-300 text-xs">
                                        <button class="rounded-lg bg-red-600 px-3 py-2 text-xs font-bold text-white hover:bg-red-700">Reject</button>
                                    </form>
                                </div>
                            @else
                                <span class="text-xs text-muted">Reviewed</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-10 text-center text-muted">No verification requests found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $verifications->links() }}
</div>
@endsection
