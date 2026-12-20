@extends('layouts.app')

@section('title', 'Job Feed - ToLetKoi')
@section('description', 'Browse KoiFind rental requests and earn a bounty by finding the right home.')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-5" x-data="{ showFilters: false }">

    {{-- Header --}}
    <div class="flex flex-wrap items-start justify-between gap-3 page-head mb-3">
        <div>
            <h1 class="text-2xl font-extrabold text-[#0f172a]">Job Feed</h1>
            <p class="text-sm text-[#64748b]">Find a home with KoiFind — browse open requests and earn a bounty.</p>
        </div>
        <a href="{{ auth()->check() ? route('dashboard.koifind.create') : route('login') }}" class="btn btn-primary shadow-md shadow-primary/20">
            <i class="material-icons text-[16px]">add_circle_outline</i> Post a Request
        </a>
    </div>

    @guest
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-blue-100 bg-blue-50 px-5 py-3 text-sm text-blue-800">
            <span class="flex items-center gap-2">
                <i class="material-icons text-[18px] text-blue-600">info</i>
                Login to view job details and apply.
            </span>
            <a href="{{ route('login') }}" class="font-bold text-blue-700 underline underline-offset-2">Login</a>
        </div>
    @endguest

    {{-- Mobile Filter Toggle --}}
    <button @click="showFilters = !showFilters" class="lg:hidden w-full mb-4 bg-white border border-[#e2e8f0] rounded-xl px-4 py-3 text-sm font-semibold text-[#0f172a] flex items-center justify-between hover:border-primary transition-colors">
        <span class="flex items-center gap-2">
            <i class="material-icons text-primary text-lg">tune</i> Filters
            @if($hasFilters)
                <span class="w-5 h-5 bg-primary text-white rounded-full text-[10px] flex items-center justify-center font-bold">!</span>
            @endif
        </span>
        <i class="material-icons text-[#94a3b8]" :class="showFilters ? 'rotate-180' : ''" x-cloak>expand_more</i>
    </button>

    <div class="flex gap-5 items-start">

        {{-- Filters Sidebar --}}
        <aside class="w-64 shrink-0" :class="showFilters ? 'block' : 'hidden lg:block'">
            <form id="jobsFiltersForm" action="{{ route('jobs.index') }}" method="GET" class="lg:sticky lg:top-24 bg-white border border-[#e2e8f0] rounded-xl p-4 space-y-3">
                <div class="flex items-center justify-between mb-1">
                    <h3 class="font-bold text-sm text-[#0f172a] flex items-center gap-1.5">
                        <i class="material-icons text-primary text-lg">tune</i> Filters
                    </h3>
                    <a href="{{ route('jobs.index') }}" class="text-[10px] text-[#64748b] hover:text-primary transition-colors">Clear all</a>
                </div>

                <div>
                    <label class="label" for="job-q">Search</label>
                    <input id="job-q" type="text" name="q" value="{{ $filters['q'] }}" placeholder="Title, area, or keyword" class="input text-xs font-medium">
                </div>

                <div>
                    <label class="label" for="job-listing-type">Listing Type</label>
                    <select id="job-listing-type" name="listing_type" class="input text-xs font-medium">
                        <option value="">All Types</option>
                        <option value="rent" @selected($filters['listing_type'] === 'rent')>For Rent</option>
                        <option value="sale" @selected($filters['listing_type'] === 'sale')>For Sale</option>
                        <option value="sublet" @selected($filters['listing_type'] === 'sublet')>Sublet</option>
                        <option value="shared" @selected($filters['listing_type'] === 'shared')>Shared</option>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="label" for="job-bedrooms">Bedrooms</label>
                        <select id="job-bedrooms" name="bedrooms" class="input text-xs font-medium">
                            <option value="">Any</option>
                            @for($i = 1; $i <= 10; $i++)
                                <option value="{{ $i }}" @selected((string) $filters['bedrooms'] === (string) $i)>{{ $i }}</option>
                            @endfor
                        </select>
                    </div>
                    <div>
                        <label class="label" for="job-area">Area</label>
                        <input id="job-area" type="text" name="area" value="{{ $filters['area'] }}" placeholder="e.g. Dhanmondi" class="input text-xs font-medium">
                    </div>
                </div>

                <div>
                    <label class="label">Budget (&#2547;)</label>
                    <div class="flex gap-2">
                        <input type="number" name="min_budget" value="{{ $filters['min_budget'] }}" placeholder="Min" class="input w-1/2 text-xs font-medium">
                        <input type="number" name="max_budget" value="{{ $filters['max_budget'] }}" placeholder="Max" class="input w-1/2 text-xs font-medium">
                    </div>
                </div>

                <div>
                    <label class="label">Bounty (&#2547;)</label>
                    <div class="flex gap-2">
                        <input type="number" name="min_bounty" value="{{ $filters['min_bounty'] }}" placeholder="Min" class="input w-1/2 text-xs font-medium">
                        <input type="number" name="max_bounty" value="{{ $filters['max_bounty'] }}" placeholder="Max" class="input w-1/2 text-xs font-medium">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block py-3 shadow-md shadow-primary/20 hover:shadow-lg hover:shadow-primary/30">
                    <i class="material-icons text-[16px]">search</i> Apply Filters
                </button>
            </form>
        </aside>

        {{-- Results --}}
        <div class="flex-1 min-w-0">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4 bg-white border border-[#e2e8f0] rounded-2xl px-5 py-3">
                <p class="text-xs text-[#64748b]">
                    <span class="font-bold text-[#0f172a] text-sm">{{ $jobs->total() }}</span> open {{ Str::plural('job', $jobs->total()) }} found
                </p>
                <div class="flex items-center gap-1.5">
                    <i class="material-icons text-[#94a3b8] text-[14px]">sort</i>
                    <select onchange="document.getElementById('jobsFiltersForm').submit()" name="sort" form="jobsFiltersForm" class="bg-transparent border-none text-[11px] font-semibold text-[#334155] focus:outline-none cursor-pointer" aria-label="Sort jobs">
                        <option value="latest" @selected($filters['sort'] === 'latest')>Latest</option>
                        <option value="bounty_high" @selected($filters['sort'] === 'bounty_high')>Bounty: High to Low</option>
                        <option value="bounty_low" @selected($filters['sort'] === 'bounty_low')>Bounty: Low to High</option>
                    </select>
                </div>
            </div>

            @if($jobs->count())
                <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-4">
                    @foreach($jobs as $job)
                        <x-jobs.card :job="$job" />
                    @endforeach
                </div>

                <div class="mt-6">
                    {{ $jobs->links() }}
                </div>
            @else
                <div class="bg-white border border-[#e2e8f0] rounded-2xl p-12 text-center">
                    <div class="w-16 h-16 bg-primary-light rounded-2xl flex items-center justify-center mx-auto mb-4">
                        <i class="material-icons text-primary/40 text-3xl">work_off</i>
                    </div>
                    <h3 class="text-lg font-bold text-[#0f172a]">No jobs found</h3>
                    <p class="text-sm text-[#64748b] mt-1.5 max-w-sm mx-auto">Try adjusting your filters or check back soon for new KoiFind requests.</p>
                    <div class="mt-5 flex flex-wrap justify-center gap-2">
                        @if($hasFilters)
                            <a href="{{ route('jobs.index') }}" class="btn btn-outline">
                                <i class="material-icons text-[16px]">refresh</i> Clear All Filters
                            </a>
                        @endif
                        <a href="{{ auth()->check() ? route('dashboard.koifind.create') : route('login') }}" class="btn btn-primary shadow-md shadow-primary/20">
                            Post a Request
                        </a>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
