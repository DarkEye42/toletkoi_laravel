@extends('layouts.app')

@section('title', $koifind->title.' - Job Feed - ToLetKoi')
@section('description', 'KoiFind rental request: '.$koifind->title.' in '.($koifind->preferred_area ?: 'Bangladesh'))

@section('content')
@php
    $statusStyles = [
        'pending' => 'bg-amber-50 text-amber-700 border-amber-200',
        'assigned' => 'bg-blue-50 text-blue-700 border-blue-200',
        'in_progress' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
        'completed' => 'bg-green-50 text-green-700 border-green-200',
        'cancelled' => 'bg-gray-100 text-gray-600 border-gray-200',
    ];
    $isNegotiable = $koifind->bounty_negotiable || $koifind->bounty === null;
    $acceptedApplication = $koifind->applications->firstWhere('status', 'accepted');
    $agreedBounty = $koifind->bounty ?? $acceptedApplication?->offered_bounty;
    $budgetLabel = ($koifind->budget_min ? '৳'.number_format((float) $koifind->budget_min) : 'Any').' – '.($koifind->budget_max ? '৳'.number_format((float) $koifind->budget_max) : 'Any');
    $canManage = $isOwner || $isAssignedHunter;
@endphp

<div class="max-w-6xl mx-auto px-4 py-5">
    {{-- Breadcrumb --}}
    <nav class="mb-4 flex flex-wrap items-center gap-1.5 text-xs text-[#64748b]" aria-label="Breadcrumb">
        <a href="{{ route('home') }}" class="hover:text-primary">Home</a>
        <i class="material-icons text-[14px]">chevron_right</i>
        <a href="{{ route('jobs.index') }}" class="hover:text-primary">Job Feed</a>
        <i class="material-icons text-[14px]">chevron_right</i>
        <span class="font-semibold text-[#0f172a]">{{ $koifind->title }}</span>
    </nav>

    @if(session('success'))
        <div class="mb-4 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Hero --}}
    <div class="mb-6 overflow-hidden rounded-2xl bg-gradient-to-br from-primary to-primary-dark p-6 text-white md:p-8">
        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex rounded-full border px-3 py-1 text-xs font-bold {{ $statusStyles[$koifind->status] ?? 'bg-white/10 text-white border-white/20' }}">{{ ucwords(str_replace('_', ' ', $koifind->status)) }}</span>
            <span class="inline-flex rounded-full border border-white/25 bg-white/10 px-3 py-1 text-xs font-semibold">{{ ucfirst($koifind->listing_type) }}</span>
            <span class="inline-flex rounded-full border border-white/25 bg-white/10 px-3 py-1 text-xs font-semibold">KoiFind Job</span>
        </div>
        <h1 class="mt-4 text-2xl font-extrabold leading-tight text-white md:text-3xl">{{ $koifind->title }}</h1>
        <p class="mt-2 flex items-center gap-1.5 text-sm text-white/85">
            <i class="material-icons text-[18px]">location_on</i>
            {{ $koifind->preferred_area ?: 'Location flexible' }}
        </p>
    </div>

    <div class="flex items-start gap-6">
        <div class="min-w-0 flex-1 space-y-6">

            {{-- Key Facts --}}
            <section class="rounded-2xl border border-[#e2e8f0] bg-white p-5">
                <h2 class="text-lg font-bold text-[#0f172a]">Job Details</h2>
                <div class="mt-4 grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <p class="text-xs text-[#64748b]">Listing Type</p>
                        <p class="mt-0.5 font-semibold text-[#0f172a]">{{ ucfirst($koifind->listing_type) }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-[#64748b]">Bedrooms</p>
                        <p class="mt-0.5 font-semibold text-[#0f172a]">{{ $koifind->bedrooms ?? 'Any' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-[#64748b]">Preferred Area</p>
                        <p class="mt-0.5 font-semibold text-[#0f172a]">{{ $koifind->preferred_area ?: 'Any' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-[#64748b]">Preferred Move-in Date</p>
                        <p class="mt-0.5 font-semibold text-[#0f172a]">{{ $koifind->preferred_date?->format('d M Y') ?? 'Flexible' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-[#64748b]">Budget</p>
                        <p class="mt-0.5 font-semibold text-[#0f172a]">{{ $budgetLabel }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-[#64748b]">Bounty</p>
                        <p class="mt-0.5 font-semibold text-[#0f172a]">
                            @if($isNegotiable && $agreedBounty === null)
                                Negotiable
                            @elseif($agreedBounty !== null)
                                ৳{{ number_format((float) $agreedBounty) }}
                            @else
                                Negotiable
                            @endif
                        </p>
                    </div>
                </div>
                <p class="mt-4 border-t border-[#e2e8f0] pt-3 text-xs text-[#64748b]">
                    Posted {{ $koifind->created_at?->diffForHumans() }}
                </p>
            </section>

            @if($koifind->notes)
                <section class="rounded-2xl border border-[#e2e8f0] bg-white p-5">
                    <h2 class="text-lg font-bold text-[#0f172a]">Requirements</h2>
                    <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-[#475569]">{{ $koifind->notes }}</p>
                </section>
            @endif

            @if($koifind->agent)
                <section class="rounded-2xl border border-[#e2e8f0] bg-white p-5">
                    <h2 class="text-lg font-bold text-[#0f172a]">Assigned Hunter</h2>
                    <div class="mt-3 flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-full bg-primary/10 font-bold text-primary">{{ strtoupper(substr($koifind->agent->name ?? 'H', 0, 1)) }}</span>
                        <div>
                            <p class="text-sm font-semibold text-[#0f172a]">{{ $koifind->agent->name }}</p>
                            <p class="text-xs text-[#64748b]">KoiFind Hunter</p>
                        </div>
                    </div>
                </section>
            @endif

            {{-- Owner Applications --}}
            @if($isOwner)
                <section class="rounded-2xl border border-[#e2e8f0] bg-white p-5">
                    <h2 class="text-lg font-bold text-[#0f172a]">Hunter Applications ({{ $koifind->applications->count() }})</h2>
                    @if($koifind->applications->count())
                        <div class="mt-4 space-y-3">
                            @foreach($koifind->applications as $application)
                                <div class="rounded-xl border border-[#e2e8f0] p-4">
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <div>
                                            <p class="font-semibold text-[#0f172a]">{{ $application->user?->name ?? 'Hunter' }}</p>
                                            <p class="mt-0.5 text-xs text-[#64748b]">Completion date: {{ $application->completion_date?->format('Y-m-d') }}</p>
                                            @if($application->offered_bounty !== null)
                                                <p class="mt-0.5 text-xs text-[#64748b]">Offered bounty: <span class="font-semibold text-primary">৳{{ number_format((float) $application->offered_bounty) }}</span></p>
                                            @endif
                                        </div>
                                        <span class="inline-flex rounded-full px-2 py-1 text-xs font-semibold {{ $application->status === 'accepted' ? 'bg-green-50 text-green-700' : ($application->status === 'rejected' ? 'bg-gray-100 text-gray-600' : 'bg-amber-50 text-amber-700') }}">{{ ucfirst($application->status) }}</span>
                                    </div>
                                    @if($application->message)
                                        <p class="mt-2 text-sm text-[#475569]">{{ $application->message }}</p>
                                    @endif
                                    @if($koifind->status === 'pending' && $application->status === 'pending')
                                        <div class="mt-3 flex flex-wrap gap-2 border-t border-[#e2e8f0] pt-3">
                                            <form method="POST" action="{{ route('dashboard.koifind.applications.accept', [$koifind, $application]) }}">
                                                @csrf
                                                <button type="submit" class="rounded-lg bg-primary px-3 py-1.5 text-xs font-bold text-white hover:bg-primary-dark">Accept</button>
                                            </form>
                                            <form method="POST" action="{{ route('dashboard.koifind.applications.reject', [$koifind, $application]) }}">
                                                @csrf
                                                <button type="submit" class="rounded-lg border border-[#e2e8f0] px-3 py-1.5 text-xs font-semibold text-[#475569] hover:bg-gray-50">Reject</button>
                                            </form>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-2 text-sm text-[#64748b]">No applications yet.</p>
                    @endif
                </section>
            @endif

            {{-- Candidate Properties --}}
            @if($canManage)
                <section class="rounded-2xl border border-[#e2e8f0] bg-white p-5">
                    <h2 class="text-lg font-bold text-[#0f172a]">Candidate Properties ({{ $koifind->candidates->count() }})</h2>
                    @if($koifind->candidates->count())
                        <div class="mt-4 space-y-4">
                            @foreach($koifind->candidates as $candidate)
                                <div class="rounded-xl border border-[#e2e8f0] p-4">
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="font-semibold text-[#0f172a]">{{ $candidate->description ?: 'Candidate property' }}</p>
                                            @if($candidate->address)
                                                <p class="mt-0.5 text-sm text-[#64748b]">{{ $candidate->address }}</p>
                                            @endif
                                            @if($candidate->price)
                                                <p class="mt-0.5 text-sm font-semibold text-primary">৳{{ number_format((float) $candidate->price) }}</p>
                                            @endif
                                            @if($candidate->listing)
                                                <a href="{{ $candidate->listing->getUrl() }}" class="mt-1 inline-block text-xs font-semibold text-primary hover:underline">View listing</a>
                                            @endif
                                        </div>
                                        <span class="inline-flex rounded-full bg-amber-50 px-2 py-1 text-xs font-semibold text-amber-700">{{ ucfirst($candidate->status) }}</span>
                                    </div>

                                    @if($isOwner)
                                        <div class="mt-3 flex flex-wrap items-start gap-3 border-t border-[#e2e8f0] pt-3">
                                            @if($candidate->listing && ! $koifind->bounty_paid_at)
                                                <form method="POST" action="{{ route('dashboard.koifind.bounty.checkout', $koifind) }}" class="flex flex-wrap items-center gap-2">
                                                    @csrf
                                                    <input type="hidden" name="candidate_id" value="{{ $candidate->id }}">
                                                    <select name="gateway" class="rounded-lg border border-[#e2e8f0] px-2 py-1.5 text-xs">
                                                        @foreach($gateways as $key => $label)
                                                            <option value="{{ $key }}" @selected($key === $defaultGateway)>{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                    <button type="submit" class="rounded-lg bg-primary px-3 py-1.5 text-xs font-bold text-white hover:bg-primary-dark">Pay Bounty &amp; Unlock Owner Contact</button>
                                                </form>
                                            @elseif($candidate->listing && $koifind->bounty_paid_at)
                                                <p class="text-xs font-medium text-green-700">Owner contact unlocked for this property.</p>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-2 text-sm text-[#64748b]">
                            @if($isAssignedHunter)
                                No candidates submitted yet. Use the form to submit your first matching property.
                            @else
                                Your hunter has not submitted any candidates yet.
                            @endif
                        </p>
                    @endif

                    @if($isOwner && $koifind->agent_id)
                        <div class="mt-5 border-t border-[#e2e8f0] pt-4">
                            <h3 class="text-sm font-bold text-[#0f172a]">Message Hunter</h3>
                            <form method="POST" action="{{ route('dashboard.koifind.contact-hunter', $koifind) }}" class="mt-2 space-y-2">
                                @csrf
                                @if($koifind->candidates->whereNotNull('listing_id')->count())
                                    <select name="candidate_id" class="w-full rounded-lg border border-[#e2e8f0] px-3 py-2 text-xs">
                                        <option value="">General question about this job</option>
                                        @foreach($koifind->candidates->whereNotNull('listing_id') as $candidate)
                                            <option value="{{ $candidate->id }}">{{ Str::limit($candidate->listing?->title ?? $candidate->description ?? 'Candidate', 60) }}</option>
                                        @endforeach
                                    </select>
                                @endif
                                <textarea name="body" rows="2" required maxlength="2000" class="w-full rounded-lg border border-[#e2e8f0] px-3 py-2 text-sm" placeholder="Ask your hunter about a property...">{{ old('body') }}</textarea>
                                <button type="submit" class="rounded-lg bg-primary px-3 py-1.5 text-xs font-bold text-white hover:bg-primary-dark">Message Hunter</button>
                            </form>
                        </div>
                    @endif
                </section>
            @endif

            {{-- Similar Jobs --}}
            @if($relatedJobs->count())
                <section>
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="text-lg font-bold text-[#0f172a]">Similar Job Posts</h2>
                        <a href="{{ route('jobs.index') }}" class="text-xs font-semibold text-primary hover:underline">View all jobs</a>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        @foreach($relatedJobs as $relatedJob)
                            <x-jobs.card :job="$relatedJob" />
                        @endforeach
                    </div>
                </section>
            @endif
        </div>

        {{-- Sticky Sidebar --}}
        <aside class="w-full max-w-xs shrink-0 space-y-4 lg:sticky lg:top-24">
            <div class="rounded-2xl border border-[#e2e8f0] bg-white p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#64748b]">Bounty</p>
                <p class="mt-1 text-2xl font-extrabold text-[#0f172a]">
                    @if($isNegotiable && $agreedBounty === null)
                        Negotiable
                    @elseif($agreedBounty !== null)
                        ৳{{ number_format((float) $agreedBounty) }}
                    @else
                        Negotiable
                    @endif
                </p>
                @if($isNegotiable)
                    <p class="mt-1 text-xs text-[#64748b]">Hunters offer ৳600–৳10,000 with their application.</p>
                @endif
                @if($koifind->bounty_paid_at)
                    <span class="mt-2 inline-flex rounded-full bg-green-50 px-2 py-1 text-xs font-semibold text-green-700">Bounty Paid</span>
                @endif
            </div>

            @if($isOwner)
                <div class="rounded-2xl border border-[#e2e8f0] bg-white p-5">
                    <p class="text-sm font-bold text-[#0f172a]">This is your request</p>
                    <p class="mt-1 text-xs text-[#64748b]">Manage applications, candidates, and bounty payment.</p>
                    <div class="mt-3 space-y-2">
                        <a href="{{ route('dashboard.koifind.show', $koifind) }}" class="btn btn-primary btn-block py-2 text-xs">Manage Request</a>
                        <a href="{{ route('dashboard.koifind.offers') }}" class="btn btn-outline btn-block py-2 text-xs">Manage Offers</a>
                    </div>
                </div>
            @elseif($koifind->status === 'pending')
                @if($myApplication)
                    <div class="rounded-2xl border border-[#e2e8f0] bg-white p-5">
                        <p class="text-sm font-bold text-[#0f172a]">Application Submitted</p>
                        <p class="mt-2 text-xs text-[#64748b]">Status: <span class="font-semibold text-[#0f172a]">{{ ucfirst($myApplication->status) }}</span></p>
                        @if($myApplication->offered_bounty !== null)
                            <p class="mt-1 text-xs text-[#64748b]">Offered bounty: <span class="font-semibold text-primary">৳{{ number_format((float) $myApplication->offered_bounty) }}</span></p>
                        @endif
                        <p class="mt-1 text-xs text-[#64748b]">Completion date: <span class="font-semibold text-[#0f172a]">{{ $myApplication->completion_date?->format('Y-m-d') }}</span></p>
                    </div>
                @else
                    <div class="rounded-2xl border border-[#e2e8f0] bg-white p-5">
                        <h2 class="text-sm font-bold text-[#0f172a]">Apply for this Job</h2>
                        <form method="POST" action="{{ route('jobs.apply', $koifind) }}" class="mt-3 space-y-3">
                            @csrf
                            <div>
                                <label class="label" for="apply-message">Message (optional)</label>
                                <textarea id="apply-message" name="message" rows="3" maxlength="1000" class="input text-xs" placeholder="Tell the seeker why you can find this home...">{{ old('message') }}</textarea>
                            </div>
                            <div>
                                <label class="label" for="apply-completion">Can complete by</label>
                                <input id="apply-completion" type="date" name="completion_date" min="{{ now()->toDateString() }}" value="{{ old('completion_date') }}" required class="input text-xs">
                            </div>
                            @if($isNegotiable)
                                <div>
                                    <label class="label" for="apply-bounty">Your Bounty Offer (&#2547;)</label>
                                    <input id="apply-bounty" type="number" name="offered_bounty" min="600" max="10000" value="{{ old('offered_bounty') }}" required class="input text-xs" placeholder="600 - 10,000">
                                    <p class="mt-1 text-[11px] text-[#64748b]">Offer between ৳600 and ৳10,000.</p>
                                </div>
                            @endif
                            <button type="submit" class="btn btn-primary btn-block py-2.5 text-sm">Apply for this Job</button>
                        </form>
                    </div>
                @endif
            @elseif(in_array($koifind->status, ['assigned', 'in_progress'], true))
                @if($isAssignedHunter)
                    <div class="rounded-2xl border border-[#e2e8f0] bg-white p-5">
                        <p class="text-sm font-bold text-[#0f172a]">You are the assigned hunter</p>
                        <p class="mt-1 text-xs text-[#64748b]">Submit matching properties for the seeker to review.</p>
                        <form method="POST" action="{{ route('jobs.candidates.store', $koifind) }}" class="mt-3 space-y-3">
                            @csrf
                            <div>
                                <label class="label" for="candidate-description">Description</label>
                                <textarea id="candidate-description" name="description" rows="3" maxlength="2000" required class="input text-xs" placeholder="Describe the property and why it fits...">{{ old('description') }}</textarea>
                            </div>
                            <div>
                                <label class="label" for="candidate-price">Price (&#2547;)</label>
                                <input id="candidate-price" type="number" name="price" min="0" step="0.01" value="{{ old('price') }}" class="input text-xs">
                            </div>
                            <div>
                                <label class="label" for="candidate-address">Address</label>
                                <input id="candidate-address" type="text" name="address" maxlength="255" value="{{ old('address') }}" class="input text-xs">
                            </div>
                            <div>
                                <label class="label" for="candidate-listing">Link your active listing (optional)</label>
                                <select id="candidate-listing" name="listing_id" class="input text-xs">
                                    <option value="">No linked listing</option>
                                    @foreach($myListings as $listing)
                                        <option value="{{ $listing->id }}" @selected((string) old('listing_id') === (string) $listing->id)>{{ Str::limit($listing->title, 60) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block py-2.5 text-sm">Submit Candidate</button>
                        </form>
                    </div>
                @else
                    <div class="rounded-2xl border border-[#e2e8f0] bg-white p-5">
                        <p class="text-sm font-semibold text-[#0f172a]">This job has been assigned to another hunter.</p>
                    </div>
                @endif
            @elseif($koifind->status === 'completed')
                <div class="rounded-2xl border border-[#e2e8f0] bg-white p-5">
                    <p class="text-sm font-semibold text-[#0f172a]">This job has been completed.</p>
                </div>
            @endif
        </aside>
    </div>
</div>
@endsection
