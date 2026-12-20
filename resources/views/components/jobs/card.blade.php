@props(['job'])

@php
    $url = auth()->check() ? $job->getUrl() : route('login');
    $isNegotiable = $job->bounty_negotiable || $job->bounty === null;
    $bountyLabel = $isNegotiable ? 'Negotiable' : '৳'.number_format((float) $job->bounty);
    $budgetLabel = ($job->budget_min || $job->budget_max)
        ? (($job->budget_min ? '৳'.number_format((float) $job->budget_min) : 'Any').' – '.($job->budget_max ? '৳'.number_format((float) $job->budget_max) : 'Any'))
        : 'Negotiable';
    $typeLabel = ucfirst($job->listing_type);
@endphp

<a href="{{ $url }}" class="group flex h-full flex-col overflow-hidden rounded-[18px] border border-[#e3ebf7] bg-[linear-gradient(160deg,#ffffff_50%,#e8f1fb_100%)] shadow-[0_8px_22px_-10px_rgba(30,64,175,0.20)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_14px_30px_-12px_rgba(30,64,175,0.28)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#3b7ae0] motion-reduce:transition-none motion-reduce:hover:translate-y-0">
    <div class="relative flex h-28 shrink-0 items-center justify-center bg-[#0f172a] px-3 text-center text-white">
        <span class="line-clamp-2 text-sm font-bold leading-snug group-hover:text-blue-100">{{ $job->title }}</span>
        <span class="absolute left-2 top-2 rounded-full bg-white/15 px-2 py-0.5 text-[10px] font-semibold text-white backdrop-blur-sm">{{ $typeLabel }}</span>
        @if($job->bounty_paid_at)
            <span class="absolute right-2 top-2 rounded-full bg-green-500/90 px-2 py-0.5 text-[10px] font-bold text-white">Paid</span>
        @endif
    </div>

    <div class="flex flex-1 flex-col gap-1.5 p-3.5">
        <p class="flex items-center gap-1 text-[11.5px] text-[#6b7280]">
            <i class="material-icons shrink-0 text-[15px] leading-none text-[#3b7ae0]" aria-hidden="true">location_on</i>
            <span class="min-w-0 line-clamp-1">{{ $job->preferred_area ?: 'Bangladesh' }}</span>
        </p>

        <p class="flex items-center gap-1 text-[11.5px] text-[#6b7280]">
            <i class="material-icons shrink-0 text-[15px] leading-none text-[#3b7ae0]" aria-hidden="true">king_bed</i>
            <span>{{ $job->bedrooms ? $job->bedrooms.' Bedrooms' : 'Any Bedrooms' }}</span>
        </p>

        <p class="text-[11.5px] text-[#334155]">
            <span class="text-[#6b7280]">Budget:</span> <span class="font-semibold">{{ $budgetLabel }}</span>
        </p>

        <div class="mt-auto flex items-center justify-between gap-2 border-t border-[#e3ebf7] pt-2.5">
            <span class="inline-flex items-center gap-1 rounded-full px-2 py-1 text-[11px] font-bold {{ $isNegotiable ? 'bg-amber-50 text-amber-700' : 'bg-blue-50 text-blue-700' }}">
                <i class="material-icons text-[13px] leading-none" aria-hidden="true">payments</i>
                {{ $bountyLabel }}
            </span>
            <span class="text-[10.5px] text-[#94a3b8]">{{ $job->created_at?->diffForHumans() }}</span>
        </div>

        @if(isset($job->applications_count))
            <p class="text-[10.5px] text-[#94a3b8]">{{ $job->applications_count }} {{ Str::plural('applicant', $job->applications_count) }}</p>
        @endif
    </div>
</a>
