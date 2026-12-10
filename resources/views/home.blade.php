@extends('layouts.app')

@section('content')
    <div class="bg-[#f8fafc] min-h-screen text-[#334155] font-sans" x-data="{ locationSearch: '', barikoiResults: [], barikoiSearching: false }">

        {{-- 1. HERO with prominent search --}}
        <section class="bg-[#00a1ff]/04 border-b border-[#e2e8f0] py-4 md:py-5">
            <div class="max-w-6xl mx-auto px-4">
                <div class="grid lg:grid-cols-12 gap-5 lg:gap-8 items-center">
                    <div class="lg:col-span-7">
                        <div class="inline-flex items-center gap-2 px-3 py-1 bg-primary-light text-primary-dark rounded-full text-[10px] font-bold mb-3">
                            <i class="material-icons text-[11px]">verified</i> 10,000+ Verified Listings
                        </div>
                        <h1 class="text-2xl md:text-3xl font-bold text-[#0f172a] leading-tight mb-3">
                            Find your next home<br>
                            <span class="text-primary">in Bangladesh</span>
                        </h1>
                        <p class="text-[#64748b] text-sm mb-4 leading-relaxed max-w-lg">
                            Bangladesh&rsquo;s most trusted rental marketplace. Apartments, houses, offices &amp; shops &mdash;
                            verified, transparent, and brokerage-free.
                        </p>

                        {{-- Pill-shaped Search Bar --}}
                        <div class="max-w-lg bg-white rounded-xl border border-[#e2e8f0] shadow-sm p-1 flex items-center gap-1">
                            <div class="flex-1 min-w-0 px-3 py-1.5 relative">
                                <input type="text" placeholder="Search by area, division or address" x-model="locationSearch"
                                    @input.debounce.400ms="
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
                                    "
                                    aria-label="Search by area, division or address"
                                    class="w-full border-0 rounded-none bg-transparent text-sm text-[#0f172a] placeholder-[#94a3b8] shadow-none focus:outline-none focus:ring-0 focus:border-transparent">
                                {{-- Barikoi Autocomplete --}}
                                <template x-if="barikoiResults.length > 0">
                                    <div
                                        class="absolute top-full left-0 w-80 mt-2 bg-white border border-[#e2e8f0] rounded-xl shadow-lg max-h-60 overflow-y-auto z-50">
                                        <template x-for="(place, idx) in barikoiResults" :key="idx">
                                            <button
                                                @click="
                                                locationSearch = place.address || place.address_bn || '';
                                                barikoiResults = [];
                                                window.location.href = '{{ route('search') }}?loc=' + encodeURIComponent(place.area || place.address || locationSearch);
                                            "
                                                class="w-full px-3.5 py-2.5 text-left hover:bg-[#f8fafc] flex items-center gap-2.5 border-b border-[#f1f5f9] last:border-0 transition-colors">
                                                <i class="material-icons text-[#94a3b8] text-[14px]">place</i>
                                                <div>
                                                    <div class="text-sm font-medium text-[#0f172a]" x-text="place.address || place.address_bn || ''"></div>
                                                    <div class="text-[10px] text-[#94a3b8]" x-text="[place.area, place.district, place.division].filter(Boolean).join(', ')"></div>
                                                </div>
                                            </button>
                                        </template>
                                    </div>
                                </template>
                            </div>
                            <a href="{{ route('search') }}"
                                class="btn btn-primary btn-sm px-3 py-2 whitespace-nowrap shadow-sm shadow-primary/20 hover:shadow-lg hover:shadow-primary/30 transition-all">
                                <i class="material-icons text-sm">search</i> <span class="hidden sm:inline">Search</span>
                            </a>
                        </div>
                    </div>
                    <div class="lg:col-span-5 hidden lg:block">
                        <div class="relative h-48 xl:h-52 rounded-2xl overflow-hidden bg-[#f8fafc] border border-[#e2e8f0]">
                            <picture>
                                <source media="(min-width: 1024px)" srcset="https://images.unsplash.com/photo-1560518883-ce09059eeffa?auto=format&amp;fit=crop&amp;w=600&amp;q=72">
                                <img src="data:image/gif;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs="
                                    alt="" width="600" height="400" class="w-full h-full object-cover"
                                    loading="eager" fetchpriority="high" decoding="async">
                            </picture>
                            <div class="absolute -bottom-3 -left-3 bg-white rounded-xl shadow-lg p-2.5 flex items-center gap-2 border border-[#e2e8f0]">
                                <div class="w-8 h-8 bg-primary/10 rounded-full flex items-center justify-center">
                                    <i class="material-icons text-primary text-base">verified</i>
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
                    <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5 gap-4 sm:gap-5 lg:gap-6">
                        @php $featured = $featuredListings->take(16); @endphp
                        @foreach ($featured as $listing)
                            <x-listings.card :listing="$listing" />
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- 4. POPULAR AREAS --}}
        @if ($popularAreas->count())
            <section class="bg-[#f8fafc] py-6 section-dense">
                <div class="max-w-6xl mx-auto px-4">
                    <div class="section-head">
                        <div>
                            <h2 class="section-title">Popular Areas</h2>
                            <p class="section-subtitle">Most searched locations across Bangladesh.</p>
                        </div>
                        <a href="{{ route('search') }}"
                            class="text-[11px] font-bold text-primary hover:text-primary-dark underline underline-offset-4">
                            Browse All Areas <i class="material-icons text-[12px] align-middle">chevron_right</i>
                        </a>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3">
                        @foreach ($popularAreas as $area)
                            <a href="{{ route('area.show', ['division' => $area->district->division->slug ?? $area->district->division->id, 'district' => $area->district->slug ?? $area->district->id, 'area' => $area->slug ?? $area->id]) }}"
                                class="bg-white border border-border rounded-xl p-3 flex flex-col items-center text-center hover:border-primary hover:shadow-sm transition-all group">
                                <div class="w-10 h-10 bg-primary/8 rounded-lg flex items-center justify-center text-primary mb-2 group-hover:bg-primary group-hover:text-white transition-colors">
                                    <i class="material-icons text-[16px]">location_on</i>
                                </div>
                                <span class="text-xs font-semibold text-[#0f172a] leading-tight line-clamp-2">{{ $area->name_bn ?? $area->name }}</span>
                                <span class="text-[10px] text-[#64748b] mt-0.5">{{ number_format($area->property_count ?? 0) }} properties</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- 5. RECENTLY PUBLISHED BY CATEGORY --}}
        @php
            $categorySections = [
                ['title' => 'Family Homes', 'type' => 'family', 'slugs' => ['house', 'apartment']],
                ['title' => 'Bachelor Rooms', 'type' => 'bachelor', 'slugs' => ['room']],
                ['title' => 'Office Space', 'type' => 'office', 'slugs' => ['office-space']],
                ['title' => 'Shop Spaces', 'type' => 'shop', 'slugs' => ['shop']],
                ['title' => 'Land & Plots', 'type' => 'land', 'slugs' => ['land']],
            ];

            foreach ($categorySections as $i => $section) {
                $categorySections[$i]['listings'] = $recentListings
                    ->filter(fn($l) => in_array(strtolower($l->propertyType?->slug ?? ''), $section['slugs'], true))
                    ->take(6);
            }
        @endphp

        @foreach ($categorySections as $section)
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
                        <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5 gap-4 sm:gap-5 lg:gap-6">
                            @foreach ($section['listings'] as $listing)
                                <x-listings.card :listing="$listing" />
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif
        @endforeach

        {{-- 6. STATS / TRUST --}}
        <section class="bg-white border-t border-border py-8 text-center">
            <div class="max-w-6xl mx-auto px-4">
                <h2 class="text-xl font-bold text-[#0f172a] mb-2">A Decade of Excellence in Real Estate</h2>
                <p class="text-[#64748b] text-sm mb-8 max-w-lg mx-auto">Trusted by thousands for transparent and reliable service.</p>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
                    @php
                        $statsItems = [
                            ['label' => 'Happy Clients', 'val' => $stats['total_listings'] ?? 0, 'icon' => 'emoji_events', 'color' => 'bg-primary/10 text-primary'],
                            ['label' => 'Locations', 'val' => $stats['total_areas'] ?? 0, 'icon' => 'location_city', 'color' => 'bg-success/10 text-success'],
                            ['label' => 'Total Listings', 'val' => $stats['total_listings'] ?? 0, 'icon' => 'apartment', 'color' => 'bg-info/10 text-info'],
                            ['label' => 'Divisions', 'val' => $stats['total_divisions'] ?? 0, 'icon' => 'workspace_premium', 'color' => 'bg-warning/10 text-warning'],
                        ];
                    @endphp
                    @foreach ($statsItems as $stat)
                        <div class="flex items-center justify-center gap-3">
                            <div class="w-10 h-10 {{ $stat['color'] }} rounded-lg flex items-center justify-center shrink-0">
                                <i class="material-icons text-[16px]">{{ $stat['icon'] }}</i>
                            </div>
                            <div class="text-left">
                                <div class="text-lg font-bold text-[#0f172a] leading-tight">{{ $stat['val'] }}+</div>
                                <div class="text-[10px] text-[#64748b]">{{ $stat['label'] }}</div>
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
                    <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach ($recentArticles as $article)
                            <a href="{{ route('blog.show', $article->slug ?? $article->id) }}"
                                class="bg-white rounded-xl overflow-hidden border border-[#e2e8f0] hover:shadow-sm transition-all group flex flex-col h-full">
                                <div class="h-36 bg-[#f8fafc] overflow-hidden">
                                    @if ($article->featured_image)
                                        <img src="{{ Storage::disk('public')->url($article->featured_image) }}"
                                            alt="{{ $article->title }}"
                                            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                            loading="lazy">
                                    @else
                                        <div class="w-full h-full flex items-center justify-center bg-gradient-to-br from-primary/5 to-primary/10">
                                            <i class="material-icons text-primary/20 text-4xl">article</i>
                                        </div>
                                    @endif
                                </div>
                                <div class="p-3">
                                    <h3 class="font-bold text-sm text-[#0f172a] group-hover:text-primary transition-colors line-clamp-2 mb-1">
                                        {{ $article->title }}</h3>
                                    <p class="text-[11px] text-[#64748b] line-clamp-2">
                                        {{ \Illuminate\Support\Str::limit(strip_tags($article->content ?? ''), 90) }}</p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- 8. APP DOWNLOAD CTA --}}
        <section class="bg-primary overflow-hidden relative py-12">
            <div class="max-w-6xl mx-auto px-4 relative z-10 flex flex-col md:flex-row items-center gap-8 text-center md:text-left">
                <div class="flex-1 order-2 md:order-1">
                    <h2 class="text-2xl font-bold text-white mb-3">Get the ToLetKoi app</h2>
                    <p class="text-primary/90 text-sm mb-6 leading-relaxed max-w-md">
                        Property Listings &bull; Rent &bull; Buy &bull; Sell &bull; Verified &bull; Easy &amp; Safe Filters &bull; Fast Support
                    </p>
                    <div class="flex flex-wrap justify-center md:justify-start gap-3">
                        <button class="bg-[#0f172a] text-white px-5 py-3 rounded-lg flex items-center gap-2.5 hover:bg-[#1e293b] transition-colors text-sm font-semibold">
                            <i class="material-icons text-base">apple</i>
                            <div class="text-left leading-none">
                                <div class="text-[10px] opacity-90">Download on the</div>
                                <div class="text-xs font-bold">App Store</div>
                            </div>
                        </button>
                        <button class="bg-[#0f172a] text-white px-5 py-3 rounded-lg flex items-center gap-2.5 hover:bg-[#1e293b] transition-colors text-sm font-semibold">
                            <i class="material-icons text-base">android</i>
                            <div class="text-left leading-none">
                                <div class="text-[10px] opacity-90">Get it on</div>
                                <div class="text-xs font-bold">Google Play</div>
                            </div>
                        </button>
                    </div>
                </div>
                <div class="flex-1 order-1 md:order-2 hidden md:block justify-center">
                    <div class="w-44 h-[260px] rounded-[2.5rem] border-4 border-white/20 relative overflow-hidden shadow-2xl bg-[#0f172a]">
                        <img src="https://images.unsplash.com/photo-1512917774080-9991f1c4c750?auto=format&fit=crop&w=400&q=80"
                            class="w-full h-full object-cover opacity-80" loading="lazy" alt="ToLetKoi App">
                        <div class="absolute inset-0 flex items-center justify-center">
                            <div class="w-14 h-14 bg-white rounded-xl flex items-center justify-center shadow-lg">
                                <span class="text-primary font-bold text-2xl">T</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- 9. TESTIMONIALS --}}
        @php
            $testimonials = [
                ['name' => '???? ??????', 'role' => 'Landlord', 'rating' => 5, 'text' => '???????? ????? ???? ?????? ???????? ???? ????????? ????? ????? ???? ????? ???????'],
                ['name' => '?????? ??????', 'role' => 'Tenant', 'rating' => 5, 'text' => '??????? ?????? ???? ????? ???????? ???? ??????? ???????? ??????'],
                ['name' => '?????? ?????', 'role' => 'User', 'rating' => 5, 'text' => '???? ??? ??? ???????? ???????????? ?????? ??????? ????'],
            ];
        @endphp
        <section class="bg-[#f8fafc] py-10 section-dense">
            <div class="max-w-6xl mx-auto px-4">
                <div class="section-head justify-center">
                    <div>
                        <h2 class="section-title">Customer Feedback</h2>
                        <p class="section-subtitle">What our users say about us.</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach ($testimonials as $t)
                        <div class="bg-white rounded-xl border border-[#e2e8f0] p-5 hover:shadow-sm transition-all">
                            <div class="flex items-center gap-1.5 mb-3">
                                @for ($i = 1; $i <= 5; $i++)
                                    <i class="material-icons text-[14px] {{ $i <= $t['rating'] ? 'text-primary' : 'text-[#e2e8f0]' }}">star</i>
                                @endfor
                            </div>
                            <p class="text-[12px] text-[#334155] mb-4 leading-relaxed line-clamp-3">{{ $t['text'] }}</p>
                            <div class="flex items-center gap-2.5">
                                <div class="w-7 h-7 bg-gradient-to-br from-primary to-primary-dark rounded-full flex items-center justify-center text-white text-[10px] font-bold">
                                    {{ mb_substr($t['name'], 0, 1) }}
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-[#0f172a] leading-none">{{ $t['name'] }}</p>
                                    <p class="text-[10px] text-[#64748b]">{{ $t['role'] }}</p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

    </div>
@endsection
