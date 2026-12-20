@extends('layouts.admin')

@section('title', 'KoiFind: ' . Str::limit($koifind->title, 40))
@section('header', 'KoiFind Request')

@section('content')
    @php
        $statusBadges = [
            'pending' => 'badge-warning',
            'assigned' => 'badge-primary',
            'in_progress' => 'badge-info',
            'completed' => 'badge-success',
            'cancelled' => 'badge-secondary',
            'shortlisted' => 'badge-primary',
            'selected' => 'badge-success',
            'accepted' => 'badge-success',
            'rejected' => 'badge-secondary',
        ];
        $budget = ($koifind->budget_min ? '৳' . number_format((float) $koifind->budget_min) : 'Any')
            . ' – '
            . ($koifind->budget_max ? '৳' . number_format((float) $koifind->budget_max) : 'Any');
    @endphp

    <div class="space-y-6">

        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('admin.koifind.index') }}"
                class="inline-flex items-center gap-1 text-xs font-semibold text-primary hover:text-primary-dark transition-colors">
                <i class="material-icons text-[16px]">arrow_back</i> All KoiFind requests
            </a>
            <span class="badge {{ $statusBadges[$koifind->status] ?? 'badge-secondary' }}">
                {{ ucwords(str_replace('_', ' ', $koifind->status)) }}
            </span>
        </div>

        {{-- Request overview --}}
        <div class="card">
            <div class="card-header">
                <h5 class="text-base font-bold text-dark mb-0">{{ $koifind->title }}</h5>
                <p class="text-xs text-muted mb-0">
                    Submitted {{ $koifind->created_at?->format('d M Y, h:i A') }} · #{{ $koifind->id }}
                </p>
            </div>
            <div class="card-body">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="rounded-xl bg-gray-50 p-4">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Seeker</p>
                        <p class="text-sm font-semibold text-dark mb-0">{{ $koifind->user->name ?? '—' }}</p>
                        <p class="text-xs text-muted mb-0">{{ $koifind->user->email ?? '' }}</p>
                    </div>
                    <div class="rounded-xl bg-gray-50 p-4">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Assigned Agent</p>
                        <p class="text-sm font-semibold text-dark mb-0">{{ $koifind->agent->name ?? 'Unassigned' }}</p>
                        @if ($koifind->agent)
                            <p class="text-xs text-muted mb-0">{{ $koifind->agent->email ?? '' }}</p>
                        @endif
                    </div>
                    <div class="rounded-xl bg-gray-50 p-4">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Listing Type</p>
                        <p class="text-sm font-semibold text-dark mb-0">{{ ucfirst($koifind->listing_type) }}</p>
                        <p class="text-xs text-muted mb-0">{{ $koifind->bedrooms ? $koifind->bedrooms . ' bedrooms' : 'Any bedrooms' }}</p>
                    </div>
                    <div class="rounded-xl bg-gray-50 p-4">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Budget</p>
                        <p class="text-sm font-semibold text-dark mb-0">{{ $budget }}</p>
                        <p class="text-xs text-muted mb-0">
                            {{ $koifind->preferred_area ?: 'Any area' }}
                            @if ($koifind->preferred_date)
                                · by {{ $koifind->preferred_date->format('d M Y') }}
                            @endif
                        </p>
                    </div>
                    <div class="rounded-xl bg-gray-50 p-4">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Bounty</p>
                        @if ($koifind->bounty !== null)
                            <p class="text-sm font-semibold text-dark mb-0">৳{{ number_format((float) $koifind->bounty) }}</p>
                            <p class="text-xs text-muted mb-0">{{ $koifind->bounty_negotiable ? 'Negotiable (agreed)' : 'Fixed bounty' }}</p>
                        @else
                            <p class="text-sm font-semibold text-dark mb-0">Negotiable</p>
                            <p class="text-xs text-muted mb-0">No agreed bounty yet</p>
                        @endif
                    </div>
                    <div class="rounded-xl bg-gray-50 p-4">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Payment</p>
                        @if ($koifind->bounty_paid_at)
                            <p class="text-sm font-semibold text-success mb-0">Paid ৳{{ number_format((float) ($koifind->paid_bounty_amount ?? $koifind->bounty)) }}</p>
                            <p class="text-xs text-muted mb-0">{{ $koifind->bounty_paid_at->format('d M Y, h:i A') }}</p>
                        @else
                            <p class="text-sm font-semibold text-dark mb-0">Unpaid</p>
                            <p class="text-xs text-muted mb-0">Bounty not paid yet</p>
                        @endif
                    </div>
                </div>

                @if ($koifind->notes)
                    <div class="mt-4 rounded-xl border border-gray-100 p-4">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Requirements</p>
                        <p class="text-sm text-dark mb-0 whitespace-pre-line">{{ $koifind->notes }}</p>
                    </div>
                @endif
            </div>
        </div>

        {{-- Applications / Offers --}}
        <div class="card">
            <div class="card-header flex items-center justify-between">
                <h5 class="text-base font-bold text-dark mb-0">Applications / Offers ({{ $koifind->applications->count() }})</h5>
            </div>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Hunter</th>
                            <th>Pitch</th>
                            <th>Offered Bounty</th>
                            <th>Completion Date</th>
                            <th>Status</th>
                            <th>Applied</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($koifind->applications as $application)
                            <tr>
                                <td>
                                    <div class="text-xs font-semibold text-dark">{{ $application->user->name ?? '—' }}</div>
                                    <div class="text-[10px] text-muted">{{ $application->user->email ?? '' }}</div>
                                </td>
                                <td class="text-xs text-muted">{{ $application->message ?: '—' }}</td>
                                <td class="text-xs font-semibold text-dark whitespace-nowrap">
                                    {{ $application->offered_bounty !== null ? '৳' . number_format((float) $application->offered_bounty) : '—' }}
                                </td>
                                <td class="text-xs text-muted whitespace-nowrap">
                                    {{ $application->completion_date?->format('d M Y') ?? '—' }}
                                </td>
                                <td>
                                    <span class="badge {{ $statusBadges[$application->status] ?? 'badge-secondary' }}">
                                        {{ ucfirst($application->status) }}
                                    </span>
                                </td>
                                <td class="text-xs text-muted whitespace-nowrap">
                                    {{ $application->created_at?->format('d M Y') }}
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    @if ($application->status === 'pending')
                                        <div class="inline-flex items-center gap-1">
                                            <form method="POST" action="{{ route('admin.koifind.applications.accept', [$koifind, $application]) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-primary btn-sm">Accept</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.koifind.applications.reject', [$koifind, $application]) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-light btn-sm">Reject</button>
                                            </form>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-xs text-muted py-6">No applications yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Admin controls --}}
        <div class="card">
            <div class="card-header">
                <h5 class="text-base font-bold text-dark mb-0">Admin Controls</h5>
            </div>
            <div class="card-body">
                @if ($errors->any())
                    <div class="mb-4 rounded-xl bg-red-50 border border-red-100 p-3">
                        <ul class="text-xs text-red-600 mb-0 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <form method="POST" action="{{ route('admin.koifind.assign', $koifind) }}" class="space-y-3">
                        @csrf
                        <h6 class="text-sm font-bold text-dark mb-0">Assign Hunter</h6>
                        <div>
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Hunter</label>
                            <select name="agent_id" required class="input text-xs">
                                @foreach ($agentUsers as $agentUser)
                                    <option value="{{ $agentUser->id }}" @selected((int) old('agent_id', $koifind->agent_id) === (int) $agentUser->id)>
                                        {{ $agentUser->name }} (Agent)
                                    </option>
                                @endforeach
                                @foreach ($pendingApplications as $pendingApplication)
                                    @if (! $agentUsers->contains('id', $pendingApplication->user_id))
                                        <option value="{{ $pendingApplication->user_id }}" @selected((int) old('agent_id', $koifind->agent_id) === (int) $pendingApplication->user_id)>
                                            {{ $pendingApplication->user->name ?? 'Applicant' }} (Applicant)
                                        </option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Linked Application (optional)</label>
                            <select name="application_id" class="input text-xs">
                                <option value="">No linked application</option>
                                @foreach ($pendingApplications as $pendingApplication)
                                    <option value="{{ $pendingApplication->id }}" @selected((int) old('application_id') === (int) $pendingApplication->id)>
                                        {{ $pendingApplication->user->name ?? 'Hunter' }}
                                        @if ($pendingApplication->offered_bounty !== null)
                                            — ৳{{ number_format((float) $pendingApplication->offered_bounty) }}
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Assign Hunter</button>
                    </form>

                    <form method="POST" action="{{ route('admin.koifind.status', $koifind) }}" class="space-y-3">
                        @csrf
                        @method('PATCH')
                        <h6 class="text-sm font-bold text-dark mb-0">Update Status</h6>
                        <select name="status" class="input text-xs">
                            @foreach (\App\Models\KoifindRequest::STATUSES as $statusKey)
                                <option value="{{ $statusKey }}" @selected(old('status', $koifind->status) === $statusKey)>
                                    {{ ucwords(str_replace('_', ' ', $statusKey)) }}
                                </option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-primary btn-sm">Update Status</button>
                    </form>

                    <form method="POST" action="{{ route('admin.koifind.bounty', $koifind) }}" class="space-y-3">
                        @csrf
                        @method('PATCH')
                        <h6 class="text-sm font-bold text-dark mb-0">Update Bounty</h6>
                        <input type="number" name="bounty" step="0.01"
                            min="600" max="{{ $koifind->bounty_negotiable ? 10000 : 1000000 }}"
                            value="{{ old('bounty', $koifind->bounty) }}" required class="input text-xs">
                        <p class="text-[10px] text-muted mb-0">
                            Allowed range: ৳600 – ৳{{ number_format($koifind->bounty_negotiable ? 10000 : 1000000) }}
                        </p>
                        <button type="submit" class="btn btn-primary btn-sm">Update Bounty</button>
                    </form>

                    <form method="POST" action="{{ route('admin.koifind.destroy', $koifind) }}" class="space-y-3"
                        onsubmit="return confirm('Delete this KoiFind request and all related records?');">
                        @csrf
                        @method('DELETE')
                        <h6 class="text-sm font-bold text-dark mb-0">Danger Zone</h6>
                        <p class="text-xs text-muted mb-0">Deleting removes applications, candidates, and shortlists.</p>
                        <button type="submit" class="btn btn-danger btn-sm">Delete Request</button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Agent candidates --}}
        <div class="card">
            <div class="card-header flex items-center justify-between">
                <h5 class="text-base font-bold text-dark mb-0">Agent Candidates ({{ $koifind->candidates->count() }})</h5>
            </div>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Property</th>
                            <th>Price</th>
                            <th>Listing</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($koifind->candidates as $candidate)
                            <tr>
                                <td>
                                    <div class="text-xs font-semibold text-dark">{{ $candidate->description ?: 'Candidate property' }}</div>
                                    @if ($candidate->address)
                                        <div class="text-[10px] text-muted">{{ $candidate->address }}</div>
                                    @endif
                                </td>
                                <td class="text-xs font-bold text-dark whitespace-nowrap">
                                    {{ $candidate->price ? '৳' . number_format((float) $candidate->price) : '—' }}
                                </td>
                                <td class="text-xs">
                                    @if ($candidate->listing)
                                        <a href="{{ route('admin.listings.show', $candidate->listing) }}"
                                            class="text-primary font-medium hover:underline">
                                            {{ Str::limit($candidate->listing->title, 32) }}
                                        </a>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $statusBadges[$candidate->status] ?? 'badge-secondary' }}">
                                        {{ ucfirst($candidate->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-xs text-muted py-6">No candidates submitted yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Shortlists --}}
        <div class="card">
            <div class="card-header">
                <h5 class="text-base font-bold text-dark mb-0">Shortlists ({{ $koifind->shortlists->count() }})</h5>
            </div>
            <div class="card-body">
                @forelse($koifind->shortlists as $shortlist)
                    <div class="py-3 {{ !$loop->last ? 'border-b border-gray-50' : '' }}">
                        <p class="text-sm font-semibold text-dark mb-0">{{ $shortlist->name }}</p>
                        @if ($shortlist->notes)
                            <p class="text-xs text-muted mt-1 mb-0">{{ $shortlist->notes }}</p>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-muted text-center py-4 mb-0">No shortlists created yet.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
