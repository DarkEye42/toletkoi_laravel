@extends('layouts.app')

@section('title', 'Search Properties - ToLetKoi')
@section('description', 'Search and filter rental properties across Bangladesh')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-5" x-data="{ showFilters: false }">

    {{-- Header --}}
    <div class="page-head mb-3">
        <h1 class="text-2xl font-extrabold text-[#0f172a]">Search Properties</h1>
        <p class="text-sm text-[#64748b]">Find your perfect property from thousands of listings</p>
    </div>

    <x-listings.category-tabs />

    {{-- Mobile Filter Toggle --}}
    <button @click="showFilters = !showFilters" class="lg:hidden w-full mb-4 bg-white border border-[#e2e8f0] rounded-xl px-4 py-3 text-sm font-semibold text-[#0f172a] flex items-center justify-between hover:border-primary transition-colors">
        <span class="flex items-center gap-2">
            <i class="material-icons text-primary text-lg">tune</i> Filters
            @php
                $activeCount = collect(['listing_type','division_id','district_id','area_id','property_type_id','bedrooms','min_price','max_price'])->filter(fn($k) => request($k))->count();
            @endphp
            @if($activeCount)
                <span class="w-5 h-5 bg-primary text-white rounded-full text-[10px] flex items-center justify-center font-bold">{{ $activeCount }}</span>
            @endif
        </span>
        <i class="material-icons text-[#94a3b8]" :class="showFilters ? 'rotate-180' : ''" x-cloak>expand_more</i>
    </button>

    <div class="flex gap-5 items-start">

        {{-- Filters Sidebar --}}
        <aside class="w-64 shrink-0" :class="showFilters ? 'block' : 'hidden lg:block'">
            <form id="searchFiltersForm" action="{{ route('search') }}" method="GET" class="lg:sticky lg:top-24 bg-white border border-[#e2e8f0] rounded-xl p-4 space-y-3">
                <div class="flex items-center justify-between mb-1">
                    <h3 class="font-bold text-sm text-[#0f172a] flex items-center gap-1.5">
                        <i class="material-icons text-primary text-lg">tune</i> Filters
                    </h3>
                    <a href="{{ route('search') }}" class="text-[10px] text-[#64748b] hover:text-primary transition-colors">Clear all</a>
                </div>

                <div>
                    <label class="label" for="f-listing-type">Listing Type</label>
                    <select id="f-listing-type" name="listing_type" class="input text-xs font-medium">
                        <option value="">All Types</option>
                        <option value="rent" {{ request('listing_type') === 'rent' ? 'selected' : '' }}>For Rent</option>
                        <option value="sale" {{ request('listing_type') === 'sale' ? 'selected' : '' }}>For Sale</option>
                        <option value="sublet" {{ request('listing_type') === 'sublet' ? 'selected' : '' }}>Sublet</option>
                        <option value="shared" {{ request('listing_type') === 'shared' ? 'selected' : '' }}>Shared</option>
                    </select>
                </div>

                <div>
                    <label class="label" for="f-division">Division</label>
                    <select id="f-division" name="division_id" class="input text-xs font-medium">
                        <option value="">All Divisions</option>
                        @foreach($divisions as $div)
                            <option value="{{ $div->id }}" {{ request('division_id') == $div->id ? 'selected' : '' }}>{{ $div->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="label" for="f-district">District</label>
                    <select id="f-district" name="district_id" class="input text-xs font-medium">
                        <option value="">All Districts</option>
                        @foreach($districts as $dist)
                            <option value="{{ $dist->id }}" {{ request('district_id') == $dist->id ? 'selected' : '' }}>{{ $dist->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="label" for="f-area">Area</label>
                    <select id="f-area" name="area_id" class="input text-xs font-medium">
                        <option value="">All Areas</option>
                        @foreach($areas as $area)
                            <option value="{{ $area->id }}" {{ request('area_id') == $area->id ? 'selected' : '' }}>{{ $area->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="label" for="f-type">Property Type</label>
                    <select id="f-type" name="property_type_id" class="input text-xs font-medium">
                        <option value="">All Types</option>
                        @foreach($propertyTypes as $type)
                            <option value="{{ $type->id }}" {{ request('property_type_id') == $type->id ? 'selected' : '' }}>{{ $type->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="label" for="f-beds">Bedrooms</label>
                        <select id="f-beds" name="bedrooms" class="input text-xs font-medium">
                            <option value="">Any</option>
                            @for($i = 1; $i <= 10; $i++)
                                <option value="{{ $i }}" {{ request('bedrooms') == $i ? 'selected' : '' }}>{{ $i }}</option>
                            @endfor
                        </select>
                    </div>
                    <div>
                        <label class="label" for="f-baths">Bathrooms</label>
                        <select id="f-baths" name="bathrooms" class="input text-xs font-medium">
                            <option value="">Any</option>
                            @for($i = 1; $i <= 6; $i++)
                                <option value="{{ $i }}" {{ request('bathrooms') == $i ? 'selected' : '' }}>{{ $i }}</option>
                            @endfor
                        </select>
                    </div>
                </div>

                <div>
                    <label class="label">Price Range (&#2547;)</label>
                    <div class="flex gap-2">
                        <input type="number" name="min_price" value="{{ request('min_price') }}" placeholder="Min" class="input w-1/2 text-xs font-medium">
                        <input type="number" name="max_price" value="{{ request('max_price') }}" placeholder="Max" class="input w-1/2 text-xs font-medium">
                    </div>
                </div>

                <div>
                    <label class="label">Area (sqft)</label>
                    <div class="flex gap-2">
                        <input type="number" name="min_area" value="{{ request('min_area') }}" placeholder="Min" class="input w-1/2 text-xs font-medium">
                        <input type="number" name="max_area" value="{{ request('max_area') }}" placeholder="Max" class="input w-1/2 text-xs font-medium">
                    </div>
                </div>

                <div>
                    <label class="label" for="f-furnish">Furnishing</label>
                    <select id="f-furnish" name="furnishing_status" class="input text-xs font-medium">
                        <option value="">Any</option>
                        <option value="unfurnished" {{ request('furnishing_status') === 'unfurnished' ? 'selected' : '' }}>Unfurnished</option>
                        <option value="semi_furnished" {{ request('furnishing_status') === 'semi_furnished' ? 'selected' : '' }}>Semi Furnished</option>
                        <option value="furnished" {{ request('furnishing_status') === 'furnished' ? 'selected' : '' }}>Fully Furnished</option>
                    </select>
                </div>

                <div>
                    <label class="label" for="f-avail">Available From</label>
                    <input id="f-avail" type="date" name="available_from" value="{{ request('available_from') }}" class="input text-xs font-medium">
                </div>

                <div>
                    <label class="label">Distance</label>
                    <input type="hidden" name="lat" id="nearbyLat" value="{{ request('lat') }}">
                    <input type="hidden" name="lng" id="nearbyLng" value="{{ request('lng') }}">
                    @if (request()->filled('lat') && request()->filled('lng'))
                        <select name="radius" class="input text-xs font-medium">
                            @foreach ([1, 2, 5, 10, 25, 50, 100] as $km)
                                <option value="{{ $km }}" {{ (int) request('radius', 5) === $km ? 'selected' : '' }}>Within {{ $km }} km</option>
                            @endforeach
                        </select>
                        <p class="field-helper">Sorted by distance from your location.</p>
                    @else
                        <button type="button" onclick="findPropertiesNearMe()"
                            class="w-full bg-[#f8fafc] border border-[#e2e8f0] rounded-xl px-3 py-2.5 text-xs font-semibold text-[#334155] hover:border-primary hover:text-primary transition-all flex items-center justify-center gap-1.5">
                            <i class="material-icons text-[14px]">my_location</i> Use my location
                        </button>
                        <input type="hidden" name="radius" value="5">
                    @endif
                </div>

                <div class="pt-1 border-t border-[#f1f5f9] space-y-2">
                    <label class="label">Amenities</label>
                    <div class="grid grid-cols-2 gap-1.5">
                        @foreach ([
                            'parking' => 'Parking',
                            'lift' => 'Lift',
                            'gas' => 'Gas',
                            'wifi' => 'Wi-Fi',
                            'ac' => 'AC',
                            'generator' => 'Generator',
                            'security' => 'Security',
                            'furnished' => 'Furnished',
                        ] as $param => $label)
                            <label class="flex items-center gap-1.5 cursor-pointer text-xs text-[#334155]">
                                <input type="checkbox" name="{{ $param }}" value="1" {{ request()->boolean($param) ? 'checked' : '' }} class="w-3.5 h-3.5 rounded border-[#cbd5e1] accent-[#00a1ff]">
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                @if(request()->filled('q'))
                    <input type="hidden" name="q" value="{{ request('q') }}">
                @endif
                @if(request()->filled('loc'))
                    <input type="hidden" name="loc" value="{{ request('loc') }}">
                @endif
                @if(request()->filled('type'))
                    <input type="hidden" name="type" value="{{ request('type') }}">
                @endif

                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="verified_only" value="1" {{ request('verified_only') ? 'checked' : '' }} class="w-4 h-4 rounded border-[#cbd5e1] accent-[#00a1ff]">
                    <span class="text-xs font-medium text-[#334155]">Verified Only</span>
                </label>

                <button type="submit" class="btn btn-primary btn-block py-3 shadow-md shadow-primary/20 hover:shadow-lg hover:shadow-primary/30">
                    <i class="material-icons text-[16px]">search</i> Search Properties
                </button>
            </form>
        </aside>

        {{-- Results --}}
        <div class="flex-1 min-w-0">
            <div class="flex items-center justify-between mb-4 bg-white border border-[#e2e8f0] rounded-2xl px-5 py-3">
                <p class="text-xs text-[#64748b]">
                    <span class="font-bold text-[#0f172a] text-sm">{{ $listings->total() }}</span> properties found
                </p>
                <div class="flex items-center gap-3">
                    <a href="{{ route('search.map') }}" class="hidden sm:flex items-center gap-1 text-[11px] font-semibold text-primary hover:text-primary-dark transition-colors px-3 py-1.5 bg-primary-light rounded-lg">
                        <i class="material-icons text-[13px]">map</i> Map View
                    </a>
                    <div class="flex items-center gap-1.5">
                        <i class="material-icons text-[#94a3b8] text-[14px]">sort</i>
                        @php $currentSort = request('sort', request()->filled('lat') && request()->filled('lng') ? 'distance' : 'newest'); @endphp
                        <select onchange="window.location.href=this.value" class="bg-transparent border-none text-[11px] font-semibold text-[#334155] focus:outline-none cursor-pointer" aria-label="Sort results">
                            <option value="{{ request()->fullUrlWithQuery(['sort' => 'newest']) }}" {{ $currentSort === 'newest' ? 'selected' : '' }}>Newest</option>
                            <option value="{{ request()->fullUrlWithQuery(['sort' => 'oldest']) }}" {{ $currentSort === 'oldest' ? 'selected' : '' }}>Oldest</option>
                            <option value="{{ request()->fullUrlWithQuery(['sort' => 'price_low']) }}" {{ $currentSort === 'price_low' ? 'selected' : '' }}>Price: Low to High</option>
                            <option value="{{ request()->fullUrlWithQuery(['sort' => 'price_high']) }}" {{ $currentSort === 'price_high' ? 'selected' : '' }}>Price: High to Low</option>
                            <option value="{{ request()->fullUrlWithQuery(['sort' => 'popular']) }}" {{ $currentSort === 'popular' ? 'selected' : '' }}>Most Viewed</option>
                            @if(request()->filled('lat') && request()->filled('lng'))
                                <option value="{{ request()->fullUrlWithQuery(['sort' => 'distance']) }}" {{ $currentSort === 'distance' ? 'selected' : '' }}>Nearest</option>
                            @endif
                        </select>
                    </div>
                </div>
            </div>

            @if($listings->count())
                <div class="grid-listing xl:grid-cols-3 2xl:grid-cols-4">
                    @foreach($listings as $listing)
                        <x-listings.card :listing="$listing" />
                    @endforeach
                </div>

                <div class="mt-6">
                    {{ $listings->withQueryString()->links() }}
                </div>
            @else
                <div class="bg-white border border-[#e2e8f0] rounded-2xl p-12 text-center">
                    <div class="w-16 h-16 bg-primary-light rounded-2xl flex items-center justify-center mx-auto mb-4">
                        <i class="material-icons text-primary/40 text-3xl">search_off</i>
                    </div>
                    <h3 class="text-lg font-bold text-[#0f172a]">No properties found</h3>
                    <p class="text-sm text-[#64748b] mt-1.5 max-w-sm mx-auto">Try adjusting your filters or search criteria to find more results.</p>
                    <a href="{{ route('search') }}" class="btn btn-primary mt-5 shadow-md shadow-primary/20">
                        <i class="material-icons text-[16px]">refresh</i> Clear All Filters
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script>
        function findPropertiesNearMe() {
            const form = document.getElementById('searchFiltersForm');
            const latInput = document.getElementById('nearbyLat');
            const lngInput = document.getElementById('nearbyLng');

            if (!form || !latInput || !lngInput) {
                return;
            }

            if (!navigator.geolocation) {
                return;
            }

            navigator.geolocation.getCurrentPosition(function (position) {
                latInput.value = position.coords.latitude.toFixed(6);
                lngInput.value = position.coords.longitude.toFixed(6);
                form.submit();
            });
        }

        (() => {
            const form = document.getElementById('searchFiltersForm');
            if (!form) return;
            const divSelect = form.querySelector('select[name="division_id"]');
            const distSelect = form.querySelector('select[name="district_id"]');
            const areaSelect = form.querySelector('select[name="area_id"]');

            divSelect?.addEventListener('change', async () => {
                distSelect.innerHTML = '<option value="">All Districts</option>';
                areaSelect.innerHTML = '<option value="">All Areas</option>';
                if (!divSelect.value) return;
                const res = await fetch(`/api/districts/${divSelect.value}`);
                if (!res.ok) return;
                const districts = await res.json();
                districts.forEach((d) => {
                    const opt = document.createElement('option');
                    opt.value = d.id;
                    opt.textContent = d.name;
                    distSelect.appendChild(opt);
                });
            });

            distSelect?.addEventListener('change', async () => {
                areaSelect.innerHTML = '<option value="">All Areas</option>';
                if (!distSelect.value) return;
                const res = await fetch(`/api/areas/${distSelect.value}`);
                if (!res.ok) return;
                const areas = await res.json();
                areas.forEach((a) => {
                    const opt = document.createElement('option');
                    opt.value = a.id;
                    opt.textContent = a.name;
                    areaSelect.appendChild(opt);
                });
            });
        })();
    </script>
@endpush
