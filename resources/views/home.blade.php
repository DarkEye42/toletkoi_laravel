@extends('layouts.app')

@section('content')
    <div class="bg-[#f8fafc] min-h-screen text-body font-sans"
        x-data="{ locationSearch: '', barikoiResults: [], barikoiSearching: false }">

        {{-- 1. HERO with prominent search --}}
        <section class="bg-linear-to-br from-primary/5 to-primary/10 py-4 md:py-5">
            <div class="max-w-6xl mx-auto px-4">
                <div class="grid lg:grid-cols-12 gap-5 lg:gap-8 items-center">
                    <div class="lg:col-span-7">
                        <div
                            class="inline-flex items-center gap-2 px-3 py-1 bg-primary-light text-primary-dark rounded-full text-[10px] font-bold mb-3">
                            <i class="material-icons text-[11px]">verified</i> 10,000+ Verified Listings
                        </div>
                        <h1 class="text-2xl md:text-3xl font-bold text-[#0f172a] leading-tight mb-3">
                            Find your next home<br>
                            <span class="text-primary">in Bangladesh</span>
                        </h1>
                        <p class="text-[#64748b] text-sm mb-4 leading-relaxed max-w-lg">
                            Bangladesh&rsquo;s most trusted rental marketplace. Apartments, houses, offices &amp; shops
                            &mdash;
                            verified, transparent, and brokerage-free.
                        </p>

                        {{-- Pill-shaped Search Bar --}}
                        <div
                            class="max-w-lg bg-white rounded-xl border border-border shadow-sm p-1 flex items-center gap-1">
                            <div class="flex-1 min-w-0 px-3 py-1.5 relative">
                                <input type="text" placeholder="Search by area, division or address"
                                    x-model="locationSearch" @input.debounce.400ms="
                                        barikoiSearching = true;
                                        barikoiResults = [];
                                        if (locationSearch.length >= 2) {
                                            fetch('/api/maps/autocomplete?q=' + encodeURIComponent(locationSearch))
                                                .then(r => r.json())
                                                .then(data => {
                                                    barikoiResults = (data.places || []).slice(0, 8);
                                                    barikoiSearching = false;
                                                })
                                                .catch(() => barikoiSearching = false);
                                        } else {
                                            barikoiSearching = false;
                                        }
                                        " aria-label="Search by area, division or address"
                                    class="w-full border-0 rounded-none bg-transparent text-sm text-[#0f172a] placeholder-[#94a3b8] shadow-none focus:outline-none focus:ring-0 focus:border-transparent">
                                {{-- Barikoi Autocomplete --}}
                                <template x-if="barikoiResults.length > 0">
                                    <div
                                        class="absolute top-full left-0 w-80 mt-2 bg-white border border-[#e2e8f0] rounded-xl shadow-lg max-h-60 overflow-y-auto z-50">
                                        <template x-for="(place, idx) in barikoiResults" :key="idx">
                                            <button @click="
                                                    locationSearch = place.address || place.address_bn || '';
                                                    barikoiResults = [];
                                                    window.location.href = '{{ route('search') }}?loc=' + encodeURIComponent(place.area || place.address || locationSearch);
                                                "
                                                class="w-full px-3.5 py-2.5 text-left hover:bg-[#f8fafc] flex items-center gap-2.5 border-b border-[#f1f5f9] last:border-0 transition-colors">
                                                <i class="material-icons text-[#94a3b8] text-[14px]">place</i>
                                                <div>
                                                    <div class="text-sm font-medium text-[#0f172a]"
                                                        x-text="place.address || place.address_bn || ''"></div>
                                                    <div class="text-[10px] text-[#94a3b8]"
                                                        x-text="[place.area, place.district, place.division].filter(Boolean).join(', ')">
                                                    </div>
                                                </div>
                                            </button>
                                        </template>
                                    </div>
                                </template>
                            </div>
                            <a href="{{ route('search') }}"
                                class="btn btn-primary btn-sm px-3 py-2 whitespace-nowrap shadow-sm shadow-primary/20 hover:shadow-lg hover:shadow-primary/30 transition-all">
                                <i class="material-icons text-sm" style="font-size: 1.45rem !important;">search</i> <span
                                    class="hidden sm:inline">Search</span>
                            </a>
                        </div>
                    </div>
                    <div class="lg:col-span-5 hidden lg:block">
                        <div class="relative h-48 xl:h-52 rounded-2xl overflow-hidden bg-[#f8fafc] border border-[#e2e8f0]">
                            <picture>
                                <source media="(min-width: 1024px)"
                                    srcset="https://images.unsplash.com/photo-1560518883-ce09059eeffa?auto=format&amp;fit=crop&amp;w=600&amp;q=72">
                                <img src="data:image/gif;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" alt="" width="600"
                                    height="400" class="w-full h-full object-cover" loading="eager" fetchpriority="high"
                                    decoding="async">
                            </picture>
                            <div
                                class="absolute -bottom-3 -left-3 bg-white rounded-xl shadow-lg p-2.5 flex items-center gap-2 border border-[#e2e8f0]">
                                <div class="w-8 h-8 bg-primary/10 rounded-full flex items-center justify-center">
                                    <i class="material-icons text-primary text-base"
                                        style="font-size: 1.45rem !important;">verified</i>
                                </div>
                                <div>
                                    <p class="text-xs font-bold text-[#0f172a]">Verified Listings</p>
                                    <p class="text-[10px] text-[#94a3b8]">100% Authentic</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>


        {{-- 2. OUR SERVICES --}}
        <section class="bg-white py-8 section-dense">
            <div class="max-w-6xl mx-auto px-4">
                <div class="section-head justify-center text-center">
                    <div>
                        <h2 class="section-title">Our Services</h2>
                        <p class="section-subtitle">FIND, LIST, REQUEST HOMES, OR EARN - ALL IN ONE PLACE.</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach ([
                            ['icon' => 'search', 'title' => 'Search Property', 'text' => 'Find family, bachelor, office, or sublet spaces by area tailored to your budget.', 'cta' => 'Search Now', 'href' => route('search'), 'badge' => null],
                            ['icon' => 'add_home', 'title' => 'Post Your Property', 'text' => 'Publish your first listing completely free and connect with thousands of verified tenants.', 'cta' => 'Post For Free', 'href' => route('dashboard.listings.create'), 'badge' => 'Free Trail'],
                            ['icon' => 'houseboat', 'title' => 'Order Home', 'text' => 'Looking for a specific rental? Tell us your requirements and let our experts find it for you.', 'cta' => 'Order Now', 'href' => route('dashboard.koifind.create'), 'badge' => 'Popular'],
                            ['icon' => 'payments', 'title' => 'Earn with Us', 'text' => 'Join our agent & referral network to generate extra income by listing or sharing properties.', 'cta' => 'Start Earning', 'href' => route('dashboard.invitations.index'), 'badge' => 'New'],
                        ] as $service)
                        <div
                            class="bg-white rounded-xl border border-[#e2e8f0] p-5 flex flex-col hover:shadow-sm transition-all">
                            <div class="flex items-start justify-between mb-4">
                                <span
                                    class="w-10 h-10 rounded-lg bg-primary/10 text-primary flex items-center justify-center"><i
                                        class="material-icons text-[18px]"
                                        style="font-size: 1.45rem !important;">{{ $service['icon'] }}</i></span>
                                @if ($service['badge'])<span
                                class="text-[10px] font-bold text-primary-dark bg-primary-light rounded-full px-2 py-0.5">{{ $service['badge'] }}</span>@endif
                            </div>
                            <h3 class="font-bold text-[#0f172a] mb-2">{{ $service['title'] }}</h3>
                            <p class="text-sm text-[#64748b] leading-relaxed flex-1">{{ $service['text'] }}</p>
                            <a href="{{ $service['href'] }}"
                                class="mt-5 inline-flex justify-center rounded-lg border border-primary text-primary font-bold text-sm py-2.5 hover:bg-primary hover:text-white transition-colors">{{ $service['cta'] }}
                                →</a>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- 3. FEATURED PROPERTIES --}}
        @if ($featuredListings->count())
            <section class="bg-white py-6 section-dense">
                <div class="max-w-6xl mx-auto px-4">
                    <div class="section-head">
                        <div>
                            <h2 class="section-title">Featured Properties</h2>
                            <p class="section-subtitle">Hand-picked verified homes ready to move in.</p>
                        </div>
                        <a href="{{ route('search') }}"
                            class="text-[11px] font-bold text-primary hover:text-primary-dark underline underline-offset-4">
                            View All Properties <i class="material-icons text-[12px] align-middle">chevron_right</i>
                        </a>
                    </div>
                    <div
                        class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5 gap-4 sm:gap-5 lg:gap-6">
                        @php $featured = $featuredListings->take(12); @endphp
                        @foreach ($featured as $listing)
                            <x-listings.card :listing="$listing" />
                        @endforeach
                    </div>
                </div>
            </section>
        @endif


        {{-- ORDER HOME BANNER --}}
        <section class="py-6 section-dense">
            <div class="max-w-6xl mx-auto px-4">
                <div
                    class="shadow-lg order-home-wrapper bg-gradient-to-br from-primary to-primary-dark rounded-2xl p-6 md:p-8 grid lg:grid-cols-2 gap-6 text-white">
                    <div>
                        <span
                            class="inline-flex items-center gap-2 rounded-full border border-white/40 px-3 py-1 text-[11px] font-bold"><span
                                class="w-2 h-2 rounded-full bg-green-400"></span> Order Home Service</span>
                        <h2 class="text-2xl md:text-3xl font-bold leading-tight mt-4 text-white">Can't Find Your Desired
                            Home?<br>We Find It for You in 7 Days!</h2>
                        <p class="text-white/80 text-sm leading-relaxed mt-3 max-w-md">Too busy to search or couldn't find a
                            match in our listings? Tell us your preferred location and budget. Our own dedicated agents will
                            physically scout the neighborhood, verify room quality, gas, and water, and connect you directly
                            with the property owner - completely broker-free!</p>
                        <div class="order-stats-box flex flex-wrap gap-6 mt-5 bg-white/10 rounded-xl px-4 py-3 w-fit">
                            <div>
                                <p class="font-bold text-white" style="font-size: 1.25rem; font-weight: 700;">7 Days</p>
                                <p class="text-[10px] tracking-wide text-white/70">FAST DELIVERY</p>
                            </div>
                            <div class="order-stat-divider"></div>
                            <div>
                                <p class="font-bold text-white" style="font-size: 1.25rem; font-weight: 700;">৳1,000</p>
                                <p class="text-[10px] tracking-wide text-white/70">SERVICE FEE</p>
                            </div>
                            <div class="order-stat-divider"></div>
                            <div>
                                <p class="font-bold text-white" style="font-size: 1.25rem; font-weight: 700;">Guaranteed</p>
                                <p class="text-[10px] tracking-wide text-white/70">REFUND POLICY</p>
                            </div>
                        </div>
                        <a href="{{ route('dashboard.koifind.create') }}"
                            class="inline-block mt-6 bg-white text-primary-dark font-bold text-sm rounded-full px-6 py-2.5">Order
                            Now →</a>
                    </div>
                    <div class="space-y-3 ">
                        @foreach ([
                                ['icon' => 'group', 'title' => 'In-House Agents & Physical Verification', 'text' => 'Our field agents scout your desired area on foot, personally checking room condition, ventilation, gas, and water supply before sharing.'],
                                ['icon' => 'verified', 'title' => 'Direct Landlord Contact - 0% Brokerage', 'text' => 'Get verified owner phone numbers and exact property locations. Deal directly with zero middleman commissions or hidden brokerage fees.'],
                                ['icon' => 'sms', 'title' => 'Instant SMS Delivery & Live Updates', 'text' => "The moment a verified house matches your criteria, you receive real-time SMS alerts with the landlord's direct phone number and details."],
                                ['icon' => 'shield', 'title' => 'Transparent Money-Back Refund Policy', 'text' => 'If our team cannot find a suitable property matching your criteria within 7 days, your service fee is promptly refunded under our transparent policy.'],
                            ] as $point)
                            <div class="bg-white text-[#0f172a] rounded-xl p-4 flex gap-3">
                                <span
                                    class="w-9 h-9 shrink-0 rounded-lg bg-primary/10 text-primary flex items-center justify-center"><i
                                        class="material-icons text-[18px]"
                                        style="font-size: 1.45rem !important;">{{ $point['icon'] }}</i></span>
                                <div>
                                    <h3 class="font-bold text-sm">{{ $point['title'] }}</h3>
                                    <p class="text-xs text-[#64748b] leading-relaxed mt-1">{{ $point['text'] }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>


        {{-- JOB FEED (KoiFind requests) --}}
        @if ($jobFeed->count())
            <section class="bg-white py-6 section-dense">
                <div class="max-w-6xl mx-auto px-4">
                    <div class="section-head justify-center text-center">
                        <div>
                            <h2 class="section-title">Job Feed</h2>
                            <p class="section-subtitle">FILL RENTAL REQUESTS &amp; GET PAID QUICKLY [EARN ৳600+ PER JOB]</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                        @foreach ($jobFeed as $job)
                            <x-jobs.card :job="$job" />
                        @endforeach
                    </div>
                    <div class="text-center">
                        <a href="{{ route('jobs.index') }}"
                            class="inline-block mt-4 text-[11px] font-bold text-primary hover:text-primary-dark underline underline-offset-4">See
                            More Jobs</a>
                    </div>
                </div>
            </section>
        @endif

        {{-- 5. RECENTLY PUBLISHED PROPERTIES BY CATEGORY --}}
        <section class="bg-white border-b border-border py-6 section-dense">
            <div class="max-w-6xl mx-auto px-4">
                <div class="section-head justify-center text-center">
                    <div>
                        <h2 class="section-title">Recently Published Properties</h2>
                        <p class="section-subtitle">Check out the latest property listings.</p>
                    </div>
                </div>
            </div>
        </section>

        @foreach ($recentByCategory as $section)
            @if ($section['listings']->count())
                <section class="bg-white border-b border-border py-6 section-dense">
                    <div class="max-w-6xl mx-auto px-4">
                        <div class="section-head">
                            <h2 class="section-title">{{ $section['title'] }}</h2>
                            <a href="{{ route('search', ['type' => $section['type']]) }}"
                                class="text-[11px] font-bold text-primary hover:text-primary-dark underline underline-offset-4">
                                See More <i class="material-icons text-[12px] align-middle">chevron_right</i>
                            </a>
                        </div>
                        <div
                            class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5 gap-4 sm:gap-5 lg:gap-6">
                            @foreach ($section['listings'] as $listing)
                                <x-listings.card :listing="$listing" />
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif
        @endforeach

        {{-- 4. MOST POPULAR PLACES + DECADE STATS --}}
        @if ($popularAreas->count())
            <section class="bg-[#f8fafc] py-8 section-dense">
                <div class="max-w-6xl mx-auto px-4">
                    <h2 class="section-title text-center mb-5">Most popular places</h2>
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                        @foreach ($popularAreas as $area)
                            @php $placeCount = $area->listings_count ?? $area->property_count ?? 0; @endphp
                            <a href="{{ route('area.show', ['division' => $area->district->division->slug ?? $area->district->division->id, 'district' => $area->district->slug ?? $area->district->id, 'area' => $area->slug ?? $area->id]) }}"
                                class="bg-white border border-[#e2e8f0] rounded-xl px-4 py-3 hover:border-primary hover:shadow-sm transition-all block">
                                <span
                                    class="block text-sm font-semibold text-primary leading-tight">{{ $area->name }}{{ $area->district ? ', ' . $area->district->name : '' }}</span>
                                <span
                                    class="block text-xs text-[#64748b] mt-1">{{ $placeCount >= 1000 ? rtrim(rtrim(number_format($placeCount / 1000, 1), '0'), '.') . 'K+' : number_format($placeCount) }}
                                    properties</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- DECADE STATS --}}
        <section class="bg-[#f8fafc] pb-8 section-dense">
            <div class="max-w-6xl mx-auto px-4">
                <div class="text-center mb-5">
                    <h2 class="text-xl font-bold text-[#0f172a]">A Decade of Excellence in Real Estate</h2>
                    <p class="text-[11px] tracking-wide text-[#64748b] mt-1">OVER THE PAST 10 YEARS, WE HAVE EVOLVED TO
                        PROVIDE THE MOST RELIABLE PROPERTY SOLUTIONS.</p>
                </div>
                @php
                    $compact = fn($n) => $n >= 1000 ? rtrim(rtrim(number_format($n / 1000, 1), '0'), '.') . 'K+' : number_format($n);
                    $statsItems = [
                        ['label' => 'Years of Market Experience', 'val' => ($stats['years_experience'] ?? 10) . '+', 'icon' => 'trending_up'],
                        ['label' => 'Registered & Verified Users', 'val' => $compact($stats['registered_users'] ?? 0) . '+', 'icon' => 'group'],
                        ['label' => 'Verified Property Listings', 'val' => $compact($stats['verified_listings'] ?? 0) . '+', 'icon' => 'home_work'],
                        ['label' => 'Dedicated Industry Experts', 'val' => $compact($stats['industry_experts'] ?? 0) . '+', 'icon' => 'how_to_reg'],
                    ];
                @endphp
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                    @foreach ($statsItems as $stat)
                        <div class="bg-white border border-[#e2e8f0] rounded-xl px-4 py-3 flex items-center gap-3">
                            <span
                                class="w-10 h-10 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
                                <i class="material-icons" style="font-size: 1.5rem !important;">{{ $stat['icon'] }}</i>
                            </span>
                            <div class="text-left leading-tight">
                                <p class="font-bold text-[#0f172a]">{{ $stat['val'] }}</p>
                                <p class="text-xs text-[#64748b]">{{ $stat['label'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- 7. RECENT ARTICLES --}}
        @if ($recentArticles->count())
            <section class="bg-[#f8fafc] py-6 section-dense">
                <div class="max-w-6xl mx-auto px-4">
                    <div class="section-head">
                        <div>
                            <h2 class="section-title">Recent Articles</h2>
                            <p class="section-subtitle">Tips, guides and market insights.</p>
                        </div>
                        <a href="{{ route('blog.index') }}"
                            class="text-[11px] font-bold text-primary hover:text-primary-dark underline underline-offset-4">
                            View All <i class="material-icons text-[12px] align-middle">chevron_right</i>
                        </a>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                        @foreach ($recentArticles as $article)
                            @include('components.blog-card', ['post' => $article])
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- 9. TESTIMONIALS (dynamic, admin-managed, auto-scroll carousel right-to-left) --}}
        @if ($testimonials->count())
            <section class="bg-[#f8fafc] py-10 section-dense overflow-hidden">
                <div class="max-w-6xl mx-auto px-4">
                    <div class="section-head justify-center text-center">
                        <div>
                            <h2 class="section-title">Customer Feedback</h2>
                            <p class="section-subtitle">What our users say about us.</p>
                        </div>
                    </div>
                </div>
                <div class="testimonial-viewport overflow-hidden">
                    <div class="testimonial-track flex gap-4 w-max px-4">
                        @foreach ($testimonials as $t)
                            @include('components.testimonial-card', ['t' => $t])
                        @endforeach
                        @if ($testimonials->count() > 1)
                            @foreach ($testimonials as $t)
                                @include('components.testimonial-card', ['t' => $t])
                            @endforeach
                        @endif
                    </div>
                </div>
            </section>
        @endif


        {{-- POPULAR PAGE --}}
        <section class="bg-white py-8 section-dense">
            <div class="max-w-6xl mx-auto px-4">
                <div class="section-head justify-center text-center">
                    <div>
                        <h2 class="section-title">Popular page</h2>
                        <p class="section-subtitle">THIS IS THE POPULAR PAGE OF THIS WEBSITE</p>
                    </div>
                </div>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-x-6 gap-y-2 text-sm">
                    @foreach ($popularAreas->take(16) as $area)
                        <a href="{{ route('area.show', ['division' => $area->district->division->slug ?? $area->district->division->id, 'district' => $area->district->slug ?? $area->district->id, 'area' => $area->slug ?? $area->id]) }}"
                            class="text-primary hover:underline leading-relaxed">{{ $area->name_bn ?? $area->name }}</a>
                    @endforeach
                    @foreach ($propertyTypes as $type)
                        <a href="{{ route('property-type.show', $type) }}"
                            class="text-primary hover:underline leading-relaxed">{{ $type->name }} rent</a>
                    @endforeach
                    @foreach ($recentArticles as $article)
                        <a href="{{ route('blog.show', $article->slug ?? $article->id) }}"
                            class="text-primary hover:underline leading-relaxed line-clamp-1">{{ $article->title }}</a>
                    @endforeach
                </div>
            </div>
        </section>


    </div>
@endsection
