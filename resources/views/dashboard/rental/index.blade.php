@extends('layouts.dashboard')

@section('title', 'My Rental')
@section('header', 'My Rental')

@section('content')
<div class="space-y-6">
    <div class="card">
        <div class="card-body">
            <h4 class="text-xl font-bold text-dark">My Rental</h4>
            <p class="text-sm text-muted mt-1 mb-0">Your active tenancy, rent schedule and maintenance requests.</p>
        </div>
    </div>

    <div class="card">
        <div class="card-header flex items-center justify-between">
            <h5 class="text-base font-bold text-dark">Current Home</h5>
            @if($activeAgreement?->listing?->isPublished())
                <a href="{{ $activeAgreement->listing->getUrl() }}" class="text-xs font-semibold text-primary hover:text-primary-dark">View Listing</a>
            @endif
        </div>
        @if($activeAgreement)
            @php $listing = $activeAgreement->listing; @endphp
            <div class="card-body">
                <div class="flex flex-col gap-5 md:flex-row">
                    <div class="h-40 w-full shrink-0 overflow-hidden rounded-2xl bg-gray-100 md:w-56">
                        @if($listing?->primaryImage)
                            <img src="{{ Storage::disk('public')->url($listing->primaryImage->thumbnail_path ?: $listing->primaryImage->path) }}" alt="{{ $listing->title }}" class="h-full w-full object-cover">
                        @else
                            <div class="flex h-full items-center justify-center text-gray-300">
                                <i class="material-icons text-[44px]">home_work</i>
                            </div>
                        @endif
                    </div>
                    <div class="flex-1">
                        <h5 class="text-lg font-bold text-dark">{{ $listing?->title ?? 'Rental property' }}</h5>
                        <p class="mt-1 text-xs text-muted">{{ $listing?->address ?? 'Address unavailable' }}</p>

                        <div class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
                            <div class="rounded-xl border border-gray-100 bg-gray-50 p-3">
                                <p class="text-[10px] font-semibold uppercase tracking-wide text-muted">Monthly Rent</p>
                                <p class="mt-1 text-sm font-bold text-primary">৳{{ number_format((float) $activeAgreement->monthly_rent) }}</p>
                            </div>
                            <div class="rounded-xl border border-gray-100 bg-gray-50 p-3">
                                <p class="text-[10px] font-semibold uppercase tracking-wide text-muted">Security Deposit</p>
                                <p class="mt-1 text-sm font-bold text-dark">৳{{ number_format((float) $activeAgreement->security_deposit) }}</p>
                            </div>
                            <div class="rounded-xl border border-gray-100 bg-gray-50 p-3">
                                <p class="text-[10px] font-semibold uppercase tracking-wide text-muted">Move-in Date</p>
                                <p class="mt-1 text-sm font-bold text-dark">{{ $activeAgreement->start_date?->format('M j, Y') ?? '-' }}</p>
                            </div>
                            <div class="rounded-xl border border-gray-100 bg-gray-50 p-3">
                                <p class="text-[10px] font-semibold uppercase tracking-wide text-muted">Lease Ends</p>
                                <p class="mt-1 text-sm font-bold text-dark">{{ $activeAgreement->end_date?->format('M j, Y') ?? 'Open-ended' }}</p>
                            </div>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center gap-3 text-xs text-muted">
                            <span class="inline-flex items-center gap-1"><i class="material-icons text-[14px]">person</i> Landlord: <strong class="text-dark">{{ $activeAgreement->landlord?->name ?? 'N/A' }}</strong></span>
                            <span class="inline-flex items-center gap-1"><i class="material-icons text-[14px]">schedule</i> {{ $activeAgreement->end_date ? $activeAgreement->monthsRemaining().' months remaining' : 'Open-ended lease' }}</span>
                            <span class="inline-flex items-center gap-1"><i class="material-icons text-[14px]">receipt_long</i> Total paid: ৳{{ number_format((float) $totalPaid) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        @else
            <div class="card-body p-12 text-center">
                <i class="material-icons text-gray-300 text-[44px]">home_work</i>
                <h3 class="mt-3 text-lg font-semibold text-dark">No active rental</h3>
                <p class="mt-1 text-sm text-muted">When a rental agreement becomes active, your home and move-in details appear here.</p>
                <a href="{{ route('listings.index') }}" class="mt-4 inline-flex rounded-lg bg-primary px-5 py-2.5 text-sm font-bold text-white transition hover:bg-primary-dark">Find a Rental</a>
            </div>
        @endif
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <div class="card">
            <div class="card-header">
                <h5 class="text-base font-bold text-dark">Upcoming Rent</h5>
            </div>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Property</th>
                            <th>Due</th>
                            <th>Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($upcomingPayments as $payment)
                            <tr>
                                <td class="text-sm font-semibold text-dark">{{ $payment->agreement?->listing?->title ?? 'Rental payment' }}</td>
                                <td class="text-muted">{{ $payment->due_date?->format('M j, Y') }}</td>
                                <td class="font-bold text-dark">৳{{ number_format((float) $payment->amount) }}</td>
                                <td>
                                    <span class="badge {{ $payment->status === 'late' || $payment->isOverdue() ? 'badge-danger' : 'badge-warning' }}">
                                        {{ ucfirst($payment->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-8 text-center text-muted">No upcoming rent payments</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h5 class="text-base font-bold text-dark">Recent Rent Payments</h5>
            </div>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Property</th>
                            <th>Paid</th>
                            <th>Amount</th>
                            <th>Method</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentPayments as $payment)
                            <tr>
                                <td class="text-sm font-semibold text-dark">{{ $payment->agreement?->listing?->title ?? 'Rental payment' }}</td>
                                <td class="text-muted">{{ $payment->paid_at?->format('M j, Y') ?? '-' }}</td>
                                <td class="font-bold text-dark">৳{{ number_format((float) $payment->amount) }}</td>
                                <td class="text-muted">{{ ucfirst(str_replace('_', ' ', $payment->payment_method ?? '-')) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-8 text-center text-muted">No rent payments recorded</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="text-base font-bold text-dark">Maintenance Requests</h5>
        </div>
        <div class="divide-y divide-gray-100">
            @forelse($maintenanceRequests as $request)
                <div class="flex flex-col gap-2 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-sm font-semibold text-dark mb-0">{{ $request->title }}</p>
                        <p class="mt-1 text-xs text-muted mb-0">{{ Str::limit($request->description, 120) }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="badge {{ in_array($request->priority, ['high', 'urgent'], true) ? 'badge-danger' : 'badge-info' }}">{{ ucfirst($request->priority) }}</span>
                        <span class="badge badge-warning">{{ ucfirst(str_replace('_', ' ', $request->status)) }}</span>
                        <span class="text-[11px] text-muted">{{ $request->created_at->format('M j, Y') }}</span>
                    </div>
                </div>
            @empty
                <div class="p-10 text-center text-sm text-muted">No maintenance requests</div>
            @endforelse
        </div>
    </div>

    @if($agreements->count())
        <div class="card">
            <div class="card-header">
                <h5 class="text-base font-bold text-dark">Agreement History</h5>
            </div>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Property</th>
                            <th>Lease</th>
                            <th>Monthly Rent</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($agreements as $agreement)
                            <tr>
                                <td class="text-sm font-semibold text-dark">{{ $agreement->listing?->title ?? 'Listing removed' }}</td>
                                <td class="text-muted">{{ $agreement->start_date?->format('M j, Y') }} - {{ $agreement->end_date?->format('M j, Y') ?? 'Open' }}</td>
                                <td class="font-bold text-dark">৳{{ number_format((float) $agreement->monthly_rent) }}</td>
                                <td><span class="badge {{ $agreement->status === 'active' ? 'badge-success' : 'badge-info' }}">{{ ucfirst($agreement->status) }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
