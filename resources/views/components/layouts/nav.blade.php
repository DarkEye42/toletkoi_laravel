{{-- resources/views/components/layouts/nav.blade.php --}}
@php
    $categories = [
        ['name' => 'Family', 'slug' => 'family', 'icon' => 'fa-people-group'],
        ['name' => 'Bachelor', 'slug' => 'bachelor', 'icon' => 'fa-user-graduate'],
        ['name' => 'Office', 'slug' => 'office', 'icon' => 'fa-briefcase'],
        ['name' => 'Sublet', 'slug' => 'sublet', 'icon' => 'fa-bed'],
        ['name' => 'Hostel', 'slug' => 'hostel', 'icon' => 'fa-hotel'],
        ['name' => 'Shop', 'slug' => 'shop', 'icon' => 'fa-store'],
    ];

    $navLinks = [
        ['name' => 'Home', 'href' => route('home'), 'icon' => 'fa-house'],
        [
            'name' => 'Property List',
            'href' => route('search'),
            'icon' => 'fa-building',
            'hasDropdown' => true,
            'dropdownItems' => collect($navDivisions ?? [])->map(fn($d) => [
                'name' => $d->name,
                'href' => route('division.show', $d->slug),
            ])->prepend(['name' => 'All Properties', 'href' => route('listings.index')])->values()->toArray(),
        ],
        ['name' => 'Article', 'href' => route('blog.index'), 'icon' => 'fa-newspaper'],
        ['name' => 'Earn Money', 'href' => route('jobs.index'), 'icon' => 'fa-money-bill-wave'],
        ['name' => 'Add Property', 'href' => auth()->check() ? route('dashboard.listings.create') : route('login'), 'icon' => 'fa-house-chimney'],
        ['name' => 'Career', 'href' => route('careers.index'), 'icon' => 'fa-suitcase'],
    ];

    $divisionsData = $navDivisions ?? collect();
@endphp

<div x-data="{
    mobileOpen: false,
    isSearchOpen: false,
    searchQuery: '',
    searchCategory: '',
    propertyId: '',
    locationSearch: '',
    barikoiResults: [],
    barikoiSearching: false,
    selectedDivision: '',
    selectedDistrict: '',
    selectedArea: '',
    districts: [],
    areas: [],
    divisionDistrictMap: @js($divisionDistrictMap ?? []),
    districtAreaMap: @js($districtAreaMap ?? []),

    submitSearch() {
        const params = new URLSearchParams();
        if (this.propertyId) params.set('property_id', this.propertyId);
        if (this.searchQuery) params.set('q', this.searchQuery);
        if (this.searchCategory) params.set('type', this.searchCategory);
        if (this.selectedDivision) params.set('division_id', this.selectedDivision);
        if (this.selectedDistrict) params.set('district_id', this.selectedDistrict);
        if (this.selectedArea) params.set('area_id', this.selectedArea);
        if (this.locationSearch) params.set('loc', this.locationSearch);
        this.isSearchOpen = false;
        window.location.href = '{{ route('search') }}?' + params.toString();
    },

    resetSearch() {
        this.propertyId = '';
        this.searchQuery = '';
        this.searchCategory = '';
        this.locationSearch = '';
        this.barikoiResults = [];
        this.selectedDivision = '';
        this.selectedDistrict = '';
        this.selectedArea = '';
        this.districts = [];
        this.areas = [];
        this.isSearchOpen = false;
    }
}" @keydown.escape.window="isSearchOpen = false; mobileOpen = false">

    <header class="relative bg-white w-full">

        {{-- ROW 1: Top Bar - Branding & Actions --}}
        <div class="border-b border-[#e2e8f0]">
            <div class="max-w-6xl mx-auto px-4 h-[52px] flex items-center justify-between">
                <div class="flex min-w-0 items-center gap-3">
                    <a href="{{ route('home') }}" class="flex items-center shrink-0">
                        <img src="{{ asset('images/logo.png') }}" alt="ToLetKoi" class="h-7 w-auto">
                    </a>
                </div>

                <div class="flex shrink-0 items-center gap-2">
                    <x-theme-toggle />


                    <button type="button" @click="mobileOpen = !mobileOpen" :aria-expanded="mobileOpen"
                        aria-controls="mobile-navigation"
                        :aria-label="mobileOpen ? 'Close navigation menu' : 'Open navigation menu'"
                        class="md:hidden w-10 h-10 flex items-center justify-center rounded-lg text-[#0f172a] hover:bg-[#f1f5f9]">
                        <i class="fa-solid text-xl" :class="mobileOpen ? 'fa-xmark' : 'fa-bars'" aria-hidden="true"></i>
                    </button>

                    <div class="hidden md:flex items-center gap-2">
                        @auth
                            <a href="{{ route('dashboard.listings.create') }}" class="btn btn-primary btn-sm">
                                <i class="fa-solid fa-plus text-[14px]" aria-hidden="true"></i> Add Property
                            </a>
                            <div class="relative" x-data="{ profileOpen: false }">
                                <button type="button" @click="profileOpen = !profileOpen" @click.away="profileOpen = false"
                                    :aria-expanded="profileOpen" aria-controls="profile-menu" aria-label="Account options"
                                    class="w-9 h-9 rounded-full flex items-center justify-center text-[#64748b] hover:text-[#0f172a] hover:bg-[#f8fafc] transition-all">
                                    <i class="fa-solid fa-user text-lg" aria-hidden="true"></i>
                                </button>
                                <div id="profile-menu" x-show="profileOpen" x-transition x-cloak
                                    class="absolute top-full left-0 mt-2 w-56 bg-white border border-[#e2e8f0] rounded-xl shadow-lg z-[999] py-2">
                                    <div class="px-4 py-2 border-b border-[#f1f5f9]">
                                        <p class="text-[11px] font-bold text-[#0f172a]">
                                            {{ auth()->user()->name ?? 'Account' }}
                                        </p>
                                    </div>
                                    <a href="{{ route('dashboard.index') }}"
                                        class="flex items-center gap-2 px-4 py-2.5 text-xs text-[#64748b] hover:bg-[#f8fafc] hover:text-primary transition-colors">
                                        <i class="fa-solid fa-gauge-high text-[14px]" aria-hidden="true"></i> Dashboard
                                    </a>
                                    <a href="{{ route('dashboard.listings.create') }}"
                                        class="flex items-center gap-2 px-4 py-2.5 text-xs text-[#64748b] hover:bg-[#f8fafc] hover:text-primary transition-colors">
                                        <i class="fa-solid fa-house-chimney text-[14px]" aria-hidden="true"></i> Post Property
                                    </a>
                                    <a href="{{ route('dashboard.favorites.index') }}"
                                        class="flex items-center gap-2 px-4 py-2.5 text-xs text-[#64748b] hover:bg-[#f8fafc] hover:text-primary transition-colors">
                                        <i class="fa-solid fa-heart text-[14px]" aria-hidden="true"></i> Saved
                                    </a>
                                    <a href="{{ route('dashboard.profile.edit') }}"
                                        class="flex items-center gap-2 px-4 py-2.5 text-xs text-[#64748b] hover:bg-[#f8fafc] hover:text-primary transition-colors">
                                        <i class="fa-solid fa-gear text-[14px]" aria-hidden="true"></i> Profile
                                    </a>
                                    <hr class="my-1.5 border-[#f1f5f9]">
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit"
                                            class="w-full flex items-center gap-2 px-4 py-2.5 text-xs text-[#ef4444] hover:bg-[#fef2f2] transition-colors">
                                            <i class="fa-solid fa-right-from-bracket text-[14px]" aria-hidden="true"></i> Logout
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @else
                            <div class="hidden md:flex items-center gap-1 text-xs rounded py-2.5 px-3 font-medium text-gray-600 hover:border-primary hover:text-primary hover:bg-primary/5 transition-colors whitespace-nowrap">
                                <a class="text-gray-600 transition-colors text-sm" href="/register">Login / Register</a>
                            </div>
                        @endauth
                    </div>
                </div>
            </div>
        </div>

        {{-- ROW 2: Main Navigation --}}
        <div class="border-b border-[#e2e8f0] hidden md:block">
            <div class="max-w-6xl mx-auto px-4 h-[40px] flex items-center justify-between">
                <nav class="flex items-center gap-4 h-full">
                    @foreach($navLinks as $link)
                        <div class="relative h-full flex items-center" @if($link['hasDropdown'] ?? false)
                        x-data="{ subDropdown: false }" @endif>
                            @if($link['hasDropdown'] ?? false)
                                <button @click="subDropdown = !subDropdown"
                                    class="flex items-center gap-1.5 text-xs font-semibold h-full border-b-2 transition-all px-1 cursor-pointer
                                                            {{ request()->is('search*') || request()->is('listing*') ? 'text-primary border-primary' : 'text-[#64748b] border-transparent hover:text-primary hover:border-[#e2e8f0]' }}">
                                    <i class="fa-solid {{ $link['icon'] }} text-[15px] opacity-80" aria-hidden="true"></i>
                                    {{ $link['name'] }}
                                    <i class="fa-solid fa-chevron-down text-[13px]" aria-hidden="true"></i>
                                </button>
                                <div x-show="subDropdown" @click.away="subDropdown = false" x-cloak x-transition
                                    class="absolute top-full left-0 w-52 bg-white border border-[#e2e8f0] rounded-b-xl shadow-lg z-[999] py-2.5">
                                    @foreach($link['dropdownItems'] as $item)
                                        <a href="{{ $item['href'] }}"
                                            class="block px-4 py-2 text-xs text-[#64748b] hover:bg-[#f8fafc] hover:text-primary transition-colors">
                                            {{ $item['name'] }}
                                        </a>
                                    @endforeach
                                </div>
                            @else
                                <a href="{{ $link['href'] }}"
                                    class="flex items-center gap-1.5 text-xs font-semibold h-full border-b-2 transition-all px-1
                                                            {{ request()->is(trim(parse_url($link['href'], PHP_URL_PATH), '/')) && parse_url($link['href'], PHP_URL_PATH) !== '/' ? 'text-primary border-primary' : (request()->is('/') && $link['href'] === route('home') ? 'text-primary border-primary' : 'text-[#64748b] border-transparent hover:text-primary hover:border-[#e2e8f0]') }}">
                                    <i class="fa-solid {{ $link['icon'] }} text-[15px] opacity-80" aria-hidden="true"></i>
                                    {{ $link['name'] }}
                                </a>
                            @endif
                        </div>
                    @endforeach
                </nav>

                <button @click="isSearchOpen = true"
                    class="flex items-center gap-1.5 text-[#64748b] hover:text-primary transition-colors pr-1">
                    <i class="fa-solid fa-magnifying-glass text-[16px]" aria-hidden="true"></i>
                    <span class="text-xs font-semibold">Search</span>
                </button>
            </div>
        </div>

        {{-- Mobile Menu --}}
        <div id="mobile-navigation" x-show="mobileOpen" x-transition x-cloak @click.away="mobileOpen = false"
            class="md:hidden absolute left-0 right-0 top-full max-h-[calc(100dvh-3.25rem)] overflow-y-auto bg-white border-b border-[#e2e8f0] shadow-lg z-[70]">
            <div class="p-4 space-y-3">
                @foreach($navLinks as $link)
                    @if($link['hasDropdown'] ?? false)
                        <div x-data="{ subOpen: false }">
                            <button @click="subOpen = !subOpen"
                                class="w-full flex items-center justify-between py-2 text-sm font-medium text-[#334155] hover:text-primary">
                                <span class="flex items-center gap-2">
                                    {{ $link['name'] }}
                                </span>
                                <i class="fa-solid fa-chevron-right text-sm transition-transform" aria-hidden="true"
                                    :class="subOpen ? 'rotate-90' : ''"></i>
                            </button>
                            <div x-show="subOpen" x-transition:enter="transition ease-out duration-200"
                                x-transition:enter-start="opacity-0 -translate-y-1"
                                x-transition:enter-end="opacity-100 translate-y-0"
                                x-transition:leave="transition ease-in duration-150"
                                x-transition:leave-start="opacity-100 translate-y-0"
                                x-transition:leave-end="opacity-0 -translate-y-1" x-cloak class="pl-6 space-y-0.5">
                                @foreach($link['dropdownItems'] as $item)
                                    <a href="{{ $item['href'] }}"
                                        class="block py-1.5 text-sm text-[#64748b] hover:text-primary">{{ $item['name'] }}</a>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <a href="{{ $link['href'] }}" class="block py-2 text-sm font-medium text-[#334155] hover:text-primary">
                            {{ $link['name'] }}
                        </a>
                    @endif
                @endforeach
                <hr class="border-[#f1f5f9] my-3">
                @auth
                    <a href="{{ route('dashboard.index') }}"
                        class="block py-2 text-sm font-medium text-primary">Dashboard</a>
                    <a href="{{ route('dashboard.listings.create') }}"
                        class="block py-2 text-sm font-medium text-primary">Post Property</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="block py-2 text-sm font-medium text-[#ef4444]">Logout</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="block py-2 text-sm font-medium text-primary">Login / Register</a>
                @endauth
            </div>
        </div>
    </header>

    {{-- SEARCH MODAL --}}
    <div x-show="isSearchOpen" x-cloak x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0" @keydown.escape.window="isSearchOpen = false"
        class="fixed inset-0 z-[100] bg-[#0f172a]/60 backdrop-blur-md flex items-start justify-center pt-16 animate-fade-in overflow-y-auto scrollbar-hide">
        <div class="absolute inset-0" @click="isSearchOpen = false"></div>

        <div class="bg-white w-full max-w-2xl rounded-2xl shadow-2xl relative z-10 mx-4 overflow-hidden mb-12 mt-4">
            {{-- Header --}}
            <div class="flex justify-between items-center p-5 border-b border-[#f1f5f9]">
                <h2 class="text-sm font-bold text-[#0f172a]">Property Search</h2>
                <button type="button" @click="isSearchOpen = false"
                    class="w-7 h-7 rounded-full bg-[#f8fafc] hover:bg-[#e2e8f0] flex items-center justify-center text-[#64748b] hover:text-[#0f172a] transition-colors"
                    aria-label="Close search">
                    <i class="fa-solid fa-xmark text-[18px] leading-none" aria-hidden="true"></i>
                </button>
            </div>

            <div class="p-5">
                {{-- Search by keyword --}}
                <div class="mb-5">
                    <label
                        class="block text-[11px] font-bold text-[#0f172a] mb-1.5 uppercase tracking-wider">Search</label>
                    <div class="relative flex-center">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 text-[#94a3b8] text-[18px]" aria-hidden="true"></i>
                        <input type="text" x-model="propertyId" @keydown.enter="submitSearch()"
                            placeholder="Search by keyword or Property ID..."
                            class="input w-full pl-10 pr-4 py-2.5 text-sm font-medium">
                    </div>
                </div>

                {{-- Category --}}
                <div class="mb-5">
                    <label
                        class="block text-[11px] font-bold text-[#0f172a] mb-2 uppercase tracking-wider">Category</label>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($categories as $cat)
                            <button type="button"
                                @click="searchCategory = searchCategory === '{{ $cat['slug'] }}' ? '' : '{{ $cat['slug'] }}'"
                                :class="searchCategory === '{{ $cat['slug'] }}'
                                            ? 'tag tag-outline active'
                                            : 'tag tag-outline'"
                                class="px-3 py-1.5 text-[12px] font-medium transition-all">
                                <i
                                    class="fa-solid {{ $cat['icon'] }} text-[16px] mr-1 align-middle" aria-hidden="true"></i>{{ $cat['name'] }}
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Location (Barikoi autocomplete) --}}
                <div class="mb-5">
                    <label
                        class="block text-[11px] font-bold text-[#0f172a] mb-1.5 uppercase tracking-wider">Location</label>
                    <div class="relative flex-center">
                        <i class="fa-solid fa-location-dot absolute left-3 text-[#94a3b8] text-[18px]" aria-hidden="true"></i>
                        <input type="text" x-model="locationSearch" @keydown.enter="submitSearch()"
                            @input.debounce.400ms="
                            barikoiSearching = true;
                            barikoiResults = [];
                            if (locationSearch.length >= 2) {
                                fetch('/api/maps/autocomplete?q=' + encodeURIComponent(locationSearch))
                                    .then(r => r.json())
                                    .then(data => {
                                        barikoiResults = (data.places || []).slice(0, 6);
                                        barikoiSearching = false;
                                    })
                                    .catch(() => barikoiSearching = false);
                            } else {
                                barikoiSearching = false;
                            }
                        " placeholder="Search by location..."
                            class="input w-full pl-10 pr-4 py-2.5 text-sm font-medium">
                        {{-- Barikoi Autocomplete Dropdown --}}
                        <template x-if="barikoiResults.length > 0">
                            <div
                                class="absolute top-full left-0 w-full mt-1.5 bg-white border border-[#e2e8f0] rounded-xl shadow-lg max-h-48 overflow-y-auto z-50">
                                <template x-for="(place, idx) in barikoiResults" :key="idx">
                                    <button @click="
                                    locationSearch = place.address || place.address_bn || '';
                                    barikoiResults = [];
                                " class="w-full px-3.5 py-2.5 text-left hover:bg-[#f8fafc] flex items-center gap-2.5 border-b border-[#f1f5f9] last:border-0 transition-colors">
                                        <i class="fa-solid fa-location-dot text-[#94a3b8] text-[14px]" aria-hidden="true"></i>
                                        <div>
                                            <div class="text-[12px] font-medium text-[#0f172a]"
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
                </div>

                {{-- Division / District --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-3">
                    <div>
                        <label
                            class="block text-[11px] font-bold text-[#0f172a] mb-1.5 uppercase tracking-wider">Division</label>
                        <div class="relative">
                            <select x-model="selectedDivision"
                                @change="selectedDistrict = ''; selectedArea = ''; districts = divisionDistrictMap[$event.target.value] || []; areas = [];"
                                class="input w-full text-sm font-medium text-[#64748b] cursor-pointer">
                                <option value="">All Divisions</option>
                                @foreach($divisionsData as $div)
                                    <option value="{{ $div->id }}">{{ $div->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label
                            class="block text-[11px] font-bold text-[#0f172a] mb-1.5 uppercase tracking-wider">District</label>
                        <div class="relative">
                            <select x-model="selectedDistrict" :disabled="!selectedDivision"
                                @change="selectedArea = ''; areas = districtAreaMap[$event.target.value] || [];"
                                :class="!selectedDivision ? 'bg-[#f8fafc] cursor-not-allowed opacity-70' : 'cursor-pointer'"
                                class="input w-full text-sm font-medium text-[#64748b] disabled:bg-[#f8fafc] disabled:cursor-not-allowed disabled:opacity-70 transition">
                                <option value=""
                                    x-text="!selectedDivision ? 'Select division first' : 'Select district'"></option>
                                <template x-for="d in districts" :key="d.id">
                                    <option :value="d.id" x-text="d.name"></option>
                                </template>
                            </select>
                        </div>
                    </div>
                </div>

                {{-- Area --}}
                <div class="mb-5">
                    <label
                        class="block text-[11px] font-bold text-[#0f172a] mb-1.5 uppercase tracking-wider">Area</label>
                    <div class="relative">
                        <select x-model="selectedArea" :disabled="!selectedDistrict"
                            :class="!selectedDistrict ? 'bg-[#f8fafc] cursor-not-allowed opacity-70' : 'cursor-pointer'"
                            class="input w-full text-sm font-medium text-[#64748b] disabled:bg-[#f8fafc] disabled:cursor-not-allowed disabled:opacity-70 transition">
                            <option value="" x-text="!selectedDistrict ? 'Select district first' : 'Select area'">
                            </option>
                            <template x-for="a in areas" :key="a.id">
                                <option :value="a.id" x-text="a.name"></option>
                            </template>
                        </select>
                    </div>
                </div>

                {{-- Keyword --}}
                <div class="mb-5">
                    <label
                        class="block text-[11px] font-bold text-[#0f172a] mb-1.5 uppercase tracking-wider">Keyword</label>
                    <div class="relative flex-center">
                        <i class="fa-solid fa-font absolute left-3 text-[#94a3b8] text-[18px]" aria-hidden="true"></i>
                        <input type="text" x-model="searchQuery" @keydown.enter="submitSearch()"
                            placeholder="e.g. 3 bedroom flat..."
                            class="input w-full pl-10 pr-4 py-2.5 text-sm font-medium">
                    </div>
                </div>
            </div>

            {{-- Footer --}}
            <div class="p-5 bg-[#f8fafc] border-t border-[#f1f5f9] flex justify-between items-center">
                <button type="button" @click="resetSearch()"
                    class="text-xs font-semibold text-[#64748b] hover:text-[#0f172a] px-2 transition-colors">
                    Clear All
                </button>
                <button type="button" @click="submitSearch()"
                    class="btn btn-primary btn-sm shadow-sm shadow-primary/20 flex items-center gap-1.5 hover:shadow-lg hover:shadow-primary/30 transition-all">
                    <i class="fa-solid fa-magnifying-glass text-sm" aria-hidden="true"></i> Search
                </button>
            </div>
        </div>
    </div>
</div>
