@extends('layouts.admin')

@section('title', 'KoiFind Requests')
@section('header', 'KoiFind Requests')

@section('content')
    @php
        $statusBadges = [
            'pending' => 'badge-warning',
            'assigned' => 'badge-primary',
            'in_progress' => 'badge-info',
            'completed' => 'badge-success',
            'cancelled' => 'badge-secondary',
        ];
        $tabs = [['key' => '', 'label' => 'All', 'count' => $counts['all']]];
        foreach (\App\Models\KoifindRequest::STATUSES as $statusKey) {
            $tabs[] = [
                'key' => $statusKey,
                'label' => ucwords(str_replace('_', ' ', $statusKey)),
                'count' => $counts[$statusKey],
            ];
        }
    @endphp

    <div class="space-y-6">

        {{-- Status tabs --}}
        <div class="card">
            <div class="card-body p-2">
                <div class="flex flex-wrap gap-1">
                    @foreach ($tabs as $tab)
                        @php $isActive = $currentStatus === $tab['key']; @endphp
                        <a href="{{ route('admin.koifind.index', array_filter(['status' => $tab['key'], 'q' => request('q')])) }}"
                            class="flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold transition-colors
                           {{ $isActive ? 'bg-primary text-white' : 'text-gray-500 hover:bg-gray-50 hover:text-primary' }}">
                            {{ $tab['label'] }}
                            <span
                                class="text-[10px] px-1.5 py-0.5 rounded-full {{ $isActive ? 'bg-white/25' : 'bg-gray-100 text-gray-500' }}">
                                {{ $tab['count'] }}
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Search --}}
        <form method="GET" action="{{ route('admin.koifind.index') }}" class="card">
            <div class="card-body p-4">
                <div class="flex flex-col sm:flex-row gap-3">
                    <input type="hidden" name="status" value="{{ $currentStatus }}">

                    <div class="relative flex-1">
                        <i
                            class="material-icons absolute left-3 top-1/2 -translate-y-1/2 text-gray-300 text-[18px] pointer-events-none">search</i>
                        <input type="text" name="q" value="{{ request('q') }}"
                            placeholder="Search title, area, requirements, or seeker..."
                            class="w-full pl-10 pr-4 py-2.5 bg-gray-50 border-gray-200 rounded-xl text-xs font-medium text-dark focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary placeholder:text-gray-400">
                    </div>

                    <div class="flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm shrink-0">Filter</button>
                        @if (request()->filled('q'))
                            <a href="{{ route('admin.koifind.index', array_filter(['status' => $currentStatus])) }}"
                                class="btn btn-light btn-sm shrink-0">Clear</a>
                        @endif
                    </div>
                </div>
            </div>
        </form>

        {{-- Requests table --}}
        <div class="card">
            <div class="card-header flex items-center justify-between">
                <h5 class="text-base font-bold text-dark mb-0">
                    {{ $requests->total() }} request{{ $requests->total() == 1 ? '' : 's' }}
                </h5>
            </div>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Request</th>
                            <th>Seeker</th>
                            <th>Budget</th>
                            <th>Bounty</th>
                            <th>Candidates</th>
                            <th>Applications</th>
                            <th>Status</th>
                            <th>Submitted</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($requests as $koifind)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.koifind.show', $koifind) }}"
                                        class="font-semibold text-dark text-xs hover:text-primary transition-colors line-clamp-1">
                                        {{ $koifind->title }}
                                    </a>
                                    <div class="text-[10px] text-muted">
                                        {{ ucfirst($koifind->listing_type) }} ·
                                        {{ $koifind->preferred_area ?: 'Any area' }}
                                        @if ($koifind->bedrooms)
                                            · {{ $koifind->bedrooms }} bed
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="text-xs font-medium text-dark">{{ $koifind->user->name ?? '—' }}</div>
                                    <div class="text-[10px] text-muted">{{ $koifind->user->email ?? '' }}</div>
                                </td>
                                <td class="text-xs text-muted whitespace-nowrap">
                                    {{ $koifind->budget_min ? '৳' . number_format((float) $koifind->budget_min) : 'Any' }}
                                    –
                                    {{ $koifind->budget_max ? '৳' . number_format((float) $koifind->budget_max) : 'Any' }}
                                </td>
                                <td class="text-xs whitespace-nowrap">
                                    @if ($koifind->bounty_paid_at)
                                        <span class="font-bold text-dark">৳{{ number_format((float) ($koifind->paid_bounty_amount ?? $koifind->bounty)) }}</span>
                                        <span class="badge badge-success ml-1">Paid</span>
                                    @elseif ($koifind->bounty !== null)
                                        <span class="font-semibold text-dark">৳{{ number_format((float) $koifind->bounty) }}</span>
                                        @if ($koifind->bounty_negotiable)
                                            <div class="text-[10px] text-muted">Negotiable</div>
                                        @endif
                                    @else
                                        <span class="text-muted">Negotiable</span>
                                    @endif
                                </td>
                                <td class="text-xs text-muted">{{ $koifind->candidates_count }}</td>
                                <td class="text-xs text-muted">{{ $koifind->applications_count }}</td>
                                <td>
                                    <span class="badge {{ $statusBadges[$koifind->status] ?? 'badge-secondary' }}">
                                        {{ ucwords(str_replace('_', ' ', $koifind->status)) }}
                                    </span>
                                </td>
                                <td class="text-xs text-muted whitespace-nowrap">
                                    {{ $koifind->created_at?->format('d M Y') }}
                                </td>
                                <td class="text-right">
                                    <a href="{{ route('admin.koifind.show', $koifind) }}"
                                        class="text-primary text-xs font-semibold hover:text-primary-dark transition-colors">View</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-xs text-muted py-8">
                                    @if (request()->filled('q') || $currentStatus !== '')
                                        No KoiFind requests match these filters.
                                    @else
                                        No KoiFind requests yet.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($requests->hasPages())
                <div class="p-4 border-t border-gray-100">
                    {{ $requests->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
