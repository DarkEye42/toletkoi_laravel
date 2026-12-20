@extends('layouts.app')

@section('title', $listing->title . ' - ToLetKoi')
@section('description', \Illuminate\Support\Str::limit(strip_tags($listing->description), 160))
@section('og_type', 'article')
@section('og_title', $listing->title . ' - ToLetKoi')
@section('og_description', \Illuminate\Support\Str::limit(strip_tags($listing->description), 160))
@section('og_image', $listing->images->count() ? Storage::disk('public')->url($listing->images->first()->path) : asset('images/og-default.png'))

@php
    $canonicalUrl = $canonicalUrl ?? app(\App\Services\ListingUrlGenerator::class)->for($listing);
    // The base layout reads $canonicalUrl for <link rel="canonical"> and og:url; the
    // controller only passes $listing->division when the resolver loaded it, so
    // guard the breadcrumb section against a missing division.

    // Breadcrumb trail built from the listing's actual relationships and the
    // existing public SEO pages (no invented URLs).
    $breadcrumbs = [
        ['name' => 'Home', 'url' => route('home')],
        ['name' => 'Properties', 'url' => route('listings.index')],
    ];
    if ($listing->division && $listing->district) {
        $breadcrumbs[] = [
            'name' => $listing->district->name,
            'url' => route('district.show', [$listing->division->slug, $listing->district->slug]),
        ];
    }
    if ($listing->division && $listing->district && $listing->area) {
        $breadcrumbs[] = [
            'name' => $listing->area->name,
            'url' => route('area.show', [$listing->division->slug, $listing->district->slug, $listing->area->slug]),
        ];
    }
    if ($listing->propertyType) {
        $breadcrumbs[] = [
            'name' => $listing->propertyType->name,
            'url' => route('property-type.show', $listing->propertyType->slug),
        ];
    }
    $breadcrumbs[] = ['name' => $listing->title, 'url' => $canonicalUrl];

    $listingSchema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => collect($breadcrumbs)->values()->map(fn ($crumb, $index) => [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'name' => $crumb['name'],
                    'item' => $crumb['url'],
                ])->all(),
            ],
            [
                '@type' => 'Product',
                'name' => $listing->title,
                'description' => \Illuminate\Support\Str::limit(strip_tags($listing->description), 300),
                'url' => $canonicalUrl,
                'image' => $listing->images->count() ? Storage::disk('public')->url($listing->images->first()->path) : null,
                'offers' => [
                    '@type' => 'Offer',
                    'price' => (string) $listing->price,
                    'priceCurrency' => 'BDT',
                    'availability' => $listing->isPublished() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                    'url' => $canonicalUrl,
                ],
            ],
        ],
    ];
@endphp

@section('structured_data')
<script type="application/ld+json">{!! json_encode($listingSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endsection

@section('content')
<div class="max-w-6xl mx-auto px-4 py-6"
     data-listing-id="{{ $listing->id }}"
     x-data="{
         activeImage: 0,
         showContact: false,
         favorited: @js($isFavorited),
         favoriteBusy: false,
         favoriteToast: '',
         toggleFavorite() {
             if (this.favoriteBusy) return;
             this.favoriteBusy = true;
             fetch('/api/favorites/{{ $listing->id }}', {
                 method: 'POST',
                 headers: {
                     'Content-Type': 'application/json',
                     'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content,
                     'X-Requested-With': 'XMLHttpRequest',
                     'Accept': 'application/json',
                 },
             })
             .then(response => response.json())
             .then(data => {
                 if (typeof data.favorited === 'boolean') {
                     this.favorited = data.favorited;
                     this.favoriteToast = data.message || '';
                     setTimeout(() => this.favoriteToast = '', 3000);
                 }
             })
             .catch(() => {})
             .finally(() => this.favoriteBusy = false);
         },
         unlockContact() {
             fetch(`/api/listings/{{ $listing->id }}/unlock-contact`, {
                 method: 'POST',
                 headers: {
                     'Content-Type': 'application/json',
                     'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content,
                     'X-Requested-With': 'XMLHttpRequest',
                     'Accept': 'application/json',
                 },
             })
             .then(response => response.json())
             .then(data => {
                 if (data.success) {
                     window.location.reload();
                 } else {
                     alert(data.message || 'Failed to unlock.');
                 }
             })
             .catch(() => alert('Error. Please try again.'));
         },
         shareListing() {
             if (navigator.share) {
                 navigator.share({
                     title: @js($listing->title),
                     url: @js($canonicalUrl),
                 });
             }
         }
     }">

    {{-- Breadcrumb --}}
    <nav class="mb-5 text-xs text-[#64748b] flex items-center gap-1 flex-wrap" aria-label="Breadcrumb">
        @foreach ($breadcrumbs as $index => $crumb)
            @if ($index > 0)
                <i class="material-icons text-[12px]">chevron_right</i>
            @endif
            @if ($loop->last)
                <span class="text-[#0f172a] font-medium">{{ \Illuminate\Support\Str::limit($crumb['name'], 40) }}</span>
            @else
                <a href="{{ $crumb['url'] }}" class="hover:text-primary transition-colors">{{ $crumb['name'] }}</a>
            @endif
        @endforeach
    </nav>

    <div class="flex flex-col lg:flex-row gap-6 items-start">

        {{-- Main column --}}
        <div class="flex-1 min-w-0 w-full">

            {{-- Gallery --}}
            <div class="rounded-2xl overflow-hidden bg-[#f1f5f9] border border-[#e2e8f0]">
                @if($listing->images->count())
                    <div class="relative aspect-[16/10]">
                        @foreach($listing->images as $index => $image)
                            <img
                                x-show="activeImage === {{ $index }}"
                                @if ($index > 0) x-cloak @endif
                                x-transition:enter="transition ease-out duration-300"
                                x-transition:enter-start="opacity-0"
                                x-transition:enter-end="opacity-100"
                                src="{{ Storage::disk('public')->url($image->path) }}"
                                alt="{{ $image->alt_text ?? $listing->title }}"
                                @if ($image->width && $image->height) width="{{ $image->width }}" height="{{ $image->height }}" @endif
                                @if ($index === 0) loading="eager" fetchpriority="high" @else loading="lazy" fetchpriority="low" @endif
                                decoding="async"
                                class="absolute inset-0 h-full w-full object-cover">
                        @endforeach
                        @if($listing->images->count() > 1)
                            <div class="absolute top-4 right-4 bg-[#0f172a]/60 text-white px-3 py-1.5 rounded-full text-xs font-medium backdrop-blur-sm">
                                <i class="material-icons text-[12px] mr-0.5 align-middle">photo_camera</i>
                                <span x-text="activeImage + 1">1</span> / {{ $listing->images->count() }}
                            </div>
                            <button @click="activeImage = activeImage > 0 ? activeImage - 1 : {{ $listing->images->count() - 1 }}"
                                    class="absolute left-3 top-1/2 -translate-y-1/2 w-10 h-10 bg-white/90 hover:bg-white rounded-full shadow-lg flex items-center justify-center transition-all"
                                    aria-label="Previous photo">
                                <i class="material-icons text-[#0f172a] text-lg">chevron_left</i>
                            </button>
                            <button @click="activeImage = activeImage < {{ $listing->images->count() - 1 }} ? activeImage + 1 : 0"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 w-10 h-10 bg-white/90 hover:bg-white rounded-full shadow-lg flex items-center justify-center transition-all"
                                    aria-label="Next photo">
                                <i class="material-icons text-[#0f172a] text-lg">chevron_right</i>
                            </button>
                        @endif
                    </div>
                    @if($listing->images->count() > 1)
                        <div class="flex gap-2 p-3 overflow-x-auto scrollbar-hide bg-white">
                            @foreach($listing->images as $index => $image)
                                <button
                                    @click="activeImage = {{ $index }}"
                                    :class="activeImage === {{ $index }} ? 'ring-2 ring-primary ring-offset-1 opacity-100' : 'opacity-50 hover:opacity-80'"
                                    class="h-16 w-20 shrink-0 overflow-hidden rounded-xl transition-all">
                                    <img src="{{ $image->getThumbnailUrl() }}" alt="" width="80" height="64"
                                        class="h-full w-full object-cover" loading="lazy" decoding="async">
                                </button>
                            @endforeach
                        </div>
                    @endif
                @else
                    <div class="flex aspect-[16/10] items-center justify-center bg-gradient-to-br from-[#e8f7ff] to-[#f8fafc]">
                        <div class="text-center">
                            <i class="material-icons text-primary/20 text-7xl">home</i>
                            <p class="text-xs text-[#64748b] mt-2">No photos available</p>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Title & price --}}
            <div class="mt-6">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap mb-2">
                            @if($listing->is_featured)
                                <span class="badge badge-warning badge-sm">
                                    <i class="material-icons text-[10px] mr-1">star</i> Featured
                                </span>
                            @endif
                            @if($listing->listing_type === 'rent')
                                <span class="badge badge-primary badge-sm">For Rent</span>
                            @else
                                <span class="badge badge-info badge-sm">For Sale</span>
                            @endif
                        </div>
                        <h1 class="text-2xl md:text-3xl font-extrabold text-[#0f172a] leading-tight">{{ $listing->title }}</h1>
                        <div class="flex items-center gap-1.5 mt-2 text-sm text-[#64748b]">
                            <i class="material-icons text-[14px] text-primary">location_on</i>
                            <span>{{ $listing->address }}{{ $listing->area ? ', ' . $listing->area->name : '' }}{{ $listing->area?->district ? ', ' . $listing->area->district->name : '' }}</span>
                        </div>
                    </div>
                    <div class="text-right shrink-0">
                        <div class="text-2xl md:text-3xl font-extrabold text-primary">&#2547;{{ number_format($listing->price) }}</div>
                        @if($listing->price_type)
                            <div class="text-[11px] text-[#64748b] mt-0.5">per {{ str_replace('_', ' ', $listing->price_type) }}</div>
                        @endif
                    </div>
                </div>

                <div class="mt-3 flex flex-wrap gap-1.5">
                    <span class="inline-flex items-center gap-1 px-3 py-1.5 bg-primary-light text-primary-dark rounded-lg text-[11px] font-semibold">
                        <i class="material-icons text-[12px]">apartment</i> {{ $listing->propertyType->name }}
                    </span>
                    @if($listing->propertySubtype)
                        <span class="inline-flex items-center gap-1 px-3 py-1.5 bg-[#f1f5f9] text-[#475569] rounded-lg text-[11px] font-semibold">
                            <i class="material-icons text-[12px]">category</i> {{ $listing->propertySubtype->name }}
                        </span>
                    @endif
                </div>
            </div>

            {{-- Key facts --}}
            @if($listing->bedrooms || $listing->bathrooms || $listing->area_sqft || $listing->floor_level)
                <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    @if($listing->bedrooms)
                        <div class="bg-white border border-[#e2e8f0] rounded-2xl p-4 text-center hover:border-primary transition-colors">
                            <div class="w-10 h-10 bg-primary-light rounded-xl flex items-center justify-center mx-auto mb-2">
                                <i class="material-icons text-primary text-lg">bed</i>
                            </div>
                            <div class="text-lg font-bold text-[#0f172a]">{{ $listing->bedrooms }}</div>
                            <div class="text-[10px] text-[#64748b]">Bedrooms</div>
                        </div>
                    @endif
                    @if($listing->bathrooms)
                        <div class="bg-white border border-[#e2e8f0] rounded-2xl p-4 text-center hover:border-primary transition-colors">
                            <div class="w-10 h-10 bg-primary-light rounded-xl flex items-center justify-center mx-auto mb-2">
                                <i class="material-icons text-primary text-lg">shower</i>
                            </div>
                            <div class="text-lg font-bold text-[#0f172a]">{{ $listing->bathrooms }}</div>
                            <div class="text-[10px] text-[#64748b]">Bathrooms</div>
                        </div>
                    @endif
                    @if($listing->area_sqft)
                        <div class="bg-white border border-[#e2e8f0] rounded-2xl p-4 text-center hover:border-primary transition-colors">
                            <div class="w-10 h-10 bg-primary-light rounded-xl flex items-center justify-center mx-auto mb-2">
                                <i class="material-icons text-primary text-lg">square_foot</i>
                            </div>
                            <div class="text-lg font-bold text-[#0f172a]">{{ number_format($listing->area_sqft) }}</div>
                            <div class="text-[10px] text-[#64748b]">Sq Ft</div>
                        </div>
                    @endif
                    @if($listing->floor_level)
                        <div class="bg-white border border-[#e2e8f0] rounded-2xl p-4 text-center hover:border-primary transition-colors">
                            <div class="w-10 h-10 bg-primary-light rounded-xl flex items-center justify-center mx-auto mb-2">
                                <i class="material-icons text-primary text-lg">layers</i>
                            </div>
                            <div class="text-sm font-bold text-[#0f172a] leading-tight">{{ $listing->floor_level }}<span class="text-[#64748b] font-normal"> @if($listing->total_floors)/ {{ $listing->total_floors }}@endif</span></div>
                            <div class="text-[10px] text-[#64748b]">Floor</div>
                        </div>
                    @endif
                </div>
            @endif

            {{-- Description --}}
            <div class="mt-8">
                <h2 class="text-lg font-bold text-[#0f172a] mb-3 flex items-center gap-2">
                    <i class="material-icons text-primary text-xl">description</i> Description
                </h2>
                <div class="text-sm text-[#334155] leading-relaxed bg-white rounded-2xl p-5 border border-[#e2e8f0]">
                    {!! nl2br(e($listing->description)) !!}
                </div>
            </div>

            {{-- Amenities --}}
            @if($listing->features)
                @php
                    $featureLabels = [
                        'has_parking' => ['Parking', 'local_parking'],
                        'has_lift' => ['Lift', 'elevator'],
                        'has_generator' => ['Generator', 'bolt'],
                        'has_gas' => ['Gas', 'local_fire_department'],
                        'electricity_included' => ['Electricity Included', 'electric_bolt'],
                        'water_included' => ['Water Included', 'water_drop'],
                        'has_security' => ['Security', 'shield'],
                        'has_cctv' => ['CCTV', 'videocam'],
                        'has_wifi' => ['Wi-Fi', 'wifi'],
                        'is_furnished' => ['Furnished', 'chair'],
                        'has_ac' => ['AC', 'ac_unit'],
                        'has_washing_machine' => ['Washing Machine', 'local_laundry_service'],
                        'shared_kitchen' => ['Shared Kitchen', 'kitchen'],
                        'attached_bathroom' => ['Attached Bath', 'bathroom'],
                    ];
                    $activeFeatures = collect($featureLabels)->filter(fn($v, $k) => $listing->features->$k ?? false);
                @endphp
                @if($activeFeatures->count())
                <div class="mt-8">
                    <h2 class="text-lg font-bold text-[#0f172a] mb-3 flex items-center gap-2">
                        <i class="material-icons text-primary text-xl">verified</i> Amenities &amp; Features
                    </h2>
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                        @foreach($activeFeatures as $key => $label)
                            <div class="flex items-center gap-2.5 bg-white border border-[#e2e8f0] rounded-xl px-3.5 py-2.5 text-sm text-[#334155] hover:border-primary transition-colors">
                                <i class="material-icons text-primary text-[16px]">{{ $label[1] }}</i>
                                <span class="font-medium text-xs">{{ $label[0] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif
            @endif

            {{-- Map --}}
            @if($listing->lat && $listing->lng)
                <div class="mt-8">
                    <h2 class="text-lg font-bold text-[#0f172a] mb-3 flex items-center gap-2">
                        <i class="material-icons text-primary text-xl">map</i> Location on Map
                    </h2>
                    <div class="rounded-2xl overflow-hidden border border-[#e2e8f0] shadow-sm">
                        <div id="listing-map" class="h-72 w-full bg-[#f1f5f9]"
                             data-lat="{{ $listing->lat }}" data-lng="{{ $listing->lng }}"
                             data-title="{{ $listing->title }}"
                             data-address="{{ $listing->address }}">
                        </div>
                    </div>
                    <p class="text-[10px] text-[#64748b] mt-1.5 flex items-center gap-1">
                        <i class="material-icons text-[11px]">info</i>
                        Map data powered by Barikoi
                    </p>
                </div>
            @endif

            {{-- Availability --}}
            @if($listing->available_from)
                <div class="mt-6 bg-primary-light border border-primary/10 rounded-2xl p-4 flex items-center gap-3">
                    <div class="w-9 h-9 bg-white rounded-xl flex items-center justify-center shrink-0">
                        <i class="material-icons text-primary text-lg">event</i>
                    </div>
                    <div>
                        <p class="text-xs text-[#64748b]">Available from</p>
                        <p class="text-sm font-bold text-[#0f172a]">{{ \Carbon\Carbon::parse($listing->available_from)->format('F j, Y') }}</p>
                    </div>
                </div>
            @endif
        </div>

        {{-- Sidebar: contact --}}
        <aside class="w-full lg:w-[340px] shrink-0 lg:sticky lg:top-24 space-y-5">
            <div class="bg-white rounded-2xl border border-[#e2e8f0] p-5 shadow-sm">
                @if($contactUnlocked)
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 bg-primary-light rounded-xl flex items-center justify-center">
                            <i class="material-icons text-primary text-lg">person</i>
                        </div>
                        <div>
                            <h3 class="font-bold text-sm text-[#0f172a]">Contact Information</h3>
                            <p class="text-[10px] text-[#64748b]">Property owner details</p>
                        </div>
                    </div>
                    <div class="space-y-3">
                        <div class="flex items-center gap-3 p-3 bg-[#f8fafc] rounded-xl">
                            <i class="material-icons text-[#64748b] text-lg">badge</i>
                            <span class="font-medium text-sm text-[#0f172a]">{{ $listing->contact_name ?? 'Property Owner' }}</span>
                        </div>
                        @if($listing->contact_phone)
                            <a href="tel:{{ $listing->contact_phone }}" class="flex items-center gap-3 p-3 bg-primary-light border border-primary/10 rounded-xl hover:bg-primary-light/70 transition-colors">
                                <i class="material-icons text-primary text-lg">phone</i>
                                <span class="font-semibold text-sm text-primary-dark">{{ $listing->contact_phone }}</span>
                            </a>
                        @endif
                        @if($listing->contact_email)
                            <a href="mailto:{{ $listing->contact_email }}" class="flex items-center gap-3 p-3 bg-[#f8fafc] rounded-xl hover:bg-[#f1f5f9] transition-colors">
                                <i class="material-icons text-[#64748b] text-lg">email</i>
                                <span class="text-sm text-primary font-medium">{{ $listing->contact_email }}</span>
                            </a>
                        @endif
                    </div>
                @elseif(! empty($koifindRestriction))
                    <div class="flex items-center gap-3 mb-3">
                        <div class="w-10 h-10 bg-amber-50 rounded-xl flex items-center justify-center">
                            <i class="material-icons text-amber-600 text-lg">lock</i>
                        </div>
                        <div>
                            <h3 class="font-bold text-sm text-[#0f172a]">KoiFind Job Property</h3>
                            <p class="text-[10px] text-[#64748b]">Contact locked until bounty is paid</p>
                        </div>
                    </div>
                    <p class="text-xs text-[#64748b] mb-3">{{ \App\Services\KoifindWorkflowService::CONTACT_RESTRICTION_MESSAGE }}</p>
                    <a href="{{ $koifindRestriction->getUrl() }}" class="btn btn-primary btn-block py-3 shadow-md shadow-primary/20">
                        <i class="material-icons text-[16px]">work</i>
                        View KoiFind Job
                    </a>
                @else
                    <div class="flex items-center gap-3 mb-3">
                        <div class="w-10 h-10 bg-[#f1f5f9] rounded-xl flex items-center justify-center">
                            <i class="material-icons text-[#64748b] text-lg">lock</i>
                        </div>
                        <div>
                            <h3 class="font-bold text-sm text-[#0f172a]">Contact Owner</h3>
                            <p class="text-[10px] text-[#64748b]">Unlock to view details</p>
                        </div>
                    </div>

                    @auth
                        <button
                            @click="unlockContact()"
                            class="btn btn-primary btn-block py-3 shadow-md shadow-primary/20 hover:shadow-lg hover:shadow-primary/30">
                            <i class="material-icons text-[16px]">lock_open</i>
                            Unlock Contact ({{ $unlockCost }} credits)
                        </button>
                        @if($walletBalance !== null)
                            <p class="mt-2 text-center text-[11px] text-[#64748b]">Your balance: {{ $walletBalance }} credits</p>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="btn btn-primary btn-block py-3 shadow-md shadow-primary/20">
                            Login to Unlock
                        </a>
                    @endauth
                @endif

                <div class="mt-4 space-y-2">
                    @auth
                        <button type="button" @click="toggleFavorite()"
                            class="w-full border transition-all px-5 py-2.5 rounded-xl text-sm font-semibold flex items-center justify-center gap-2"
                            :class="favorited ? 'border-primary/30 bg-primary-light text-primary-dark' : 'border-[#e2e8f0] hover:border-primary hover:bg-primary-light text-[#334155]'">
                            <i class="material-icons text-[16px]" x-text="favorited ? 'favorite' : 'favorite_border'">{{ $isFavorited ? 'favorite' : 'favorite_border' }}</i>
                            <span x-text="favorited ? 'Saved to Favorites' : 'Save to Favorites'">{{ $isFavorited ? 'Saved to Favorites' : 'Save to Favorites' }}</span>
                        </button>
                    @endauth
                    @auth
                        @if(auth()->id() !== $listing->user_id && empty($koifindRestriction))
                            <form method="POST" action="{{ route('dashboard.messages.start', $listing) }}" class="space-y-2 pt-1">
                                @csrf
                                <textarea name="body" rows="2" required maxlength="2000" placeholder="Ask the owner about this property..."
                                          class="input text-xs"></textarea>
                                @error('message')
                                    <p class="text-[11px] text-danger mb-0">{{ $message }}</p>
                                @enderror
                                @error('body')
                                    <p class="text-[11px] text-danger mb-0">{{ $message }}</p>
                                @enderror
                                <button type="submit" class="w-full border border-[#e2e8f0] hover:border-primary hover:bg-primary-light text-[#334155] px-5 py-2.5 rounded-xl text-sm font-semibold flex items-center justify-center gap-2 transition-all">
                                    <i class="material-icons text-[16px]">chat</i> Message Owner
                                </button>
                            </form>
                        @endif
                    @endauth
                    @auth
                        <form method="POST" action="{{ route('dashboard.compare.add', $listing) }}">
                            @csrf
                            <button type="submit" class="w-full border border-[#e2e8f0] hover:border-primary hover:bg-primary-light text-[#334155] px-5 py-2.5 rounded-xl text-sm font-semibold flex items-center justify-center gap-2 transition-all">
                                <i class="material-icons text-[16px]">compare_arrows</i> Add to Compare
                            </button>
                        </form>
                    @endauth
                    <button
                        @click="shareListing()"
                        class="w-full border border-[#e2e8f0] hover:border-primary hover:bg-primary-light text-[#334155] px-5 py-2.5 rounded-xl text-sm font-semibold flex items-center justify-center gap-2 transition-all">
                        <i class="material-icons text-[16px]">share</i> Share Listing
                    </button>

                    <div x-show="favoriteToast" x-transition x-cloak
                         class="rounded-lg bg-success-light p-3 text-xs font-medium text-[#065f46] border border-success/20 flex items-center gap-2">
                        <i class="material-icons text-[14px] text-success">check_circle</i>
                        <span x-text="favoriteToast"></span>
                    </div>
                </div>

                <div class="mt-4 pt-4 border-t border-[#f1f5f9] space-y-2">
                    <div class="flex items-center gap-2 text-xs text-[#64748b]">
                        <i class="material-icons text-[13px]">visibility</i>
                        {{ number_format($listing->stats->view_count ?? 0) }} views
                    </div>
                    <div class="flex items-center gap-2 text-xs text-[#64748b]">
                        <i class="material-icons text-[13px]">schedule</i>
                        Listed {{ $listing->created_at->diffForHumans() }}
                    </div>
                    @if($listing->user?->profile && $listing->user->isVerified())
                        <div class="flex items-center gap-2 text-xs text-primary-dark font-medium">
                            <i class="material-icons text-[13px]">verified</i>
                            Verified Owner
                        </div>
                    @endif
                </div>
            </div>
        </aside>
    </div>

    {{-- Related --}}
    @if($relatedListings->count())
        <div class="mt-12">
            <h2 class="text-lg font-bold text-[#0f172a] mb-5 flex items-center gap-2">
                <i class="material-icons text-primary text-xl">home_work</i> Similar Properties
            </h2>
            <div class="grid gap-4 grid-cols-2 lg:grid-cols-4">
                @foreach($relatedListings as $related)
                    <x-listings.card :listing="$related" />
                @endforeach
            </div>
        </div>
    @endif
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const mapEl = document.getElementById('listing-map');
        if (!mapEl) return;
        waitForLeaflet(function() { initListingMap(mapEl); });
    });

    function waitForLeaflet(callback) {
        let attempts = 0;
        const timer = setInterval(function() {
            if (window.L) {
                clearInterval(timer);
                callback();
            } else if (++attempts >= 25) {
                clearInterval(timer);
                const el = document.getElementById('listing-map');
                if (el) {
                    el.innerHTML = '<div style="padding:24px;text-align:center;color:#64748b;font-size:12px;">Map unavailable - the map library could not be loaded.</div>';
                }
            }
        }, 200);
    }

    function initListingMap(mapEl) {
        const lat = parseFloat(mapEl.dataset.lat);
        const lng = parseFloat(mapEl.dataset.lng);
        const title = mapEl.dataset.title;
        const address = mapEl.dataset.address;

        if (isNaN(lat) || isNaN(lng)) return;

        const map = L.map('listing-map', {
            scrollWheelZoom: false,
        }).setView([lat, lng], 16);

        const OSM_URL = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
        const OSM_ATTRIBUTION = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>';
        const BARIKOI_ATTRIBUTION = '&copy; <a href="https://barikoi.com">Barikoi</a>';

        function loadMapTiles() {
            const config = window.BARIKOI_CONFIG;
            if (config && config.tile_url) {
                L.tileLayer(config.tile_url, { maxZoom: 19, attribution: BARIKOI_ATTRIBUTION }).addTo(map);
            } else {
                L.tileLayer(OSM_URL, { maxZoom: 19, attribution: OSM_ATTRIBUTION }).addTo(map);
            }
        }

        loadMapTiles();

        const primaryIcon = L.divIcon({
            className: 'custom-barikoi-marker',
            html: '<div style="width:36px;height:36px;background:#00a1ff;border-radius:50% 50% 50% 0;transform:rotate(-45deg);border:3px solid #fff;box-shadow:0 2px 8px rgba(0,0,0,0.3);display:flex;align-items:center;justify-content:center;"><i class="material-icons" style="transform:rotate(45deg);color:#fff;font-size:16px;">home</i></div>',
            iconSize: [36, 36],
            iconAnchor: [18, 36],
            popupAnchor: [0, -36],
        });

        const popupEl = document.createElement('div');
        popupEl.style.minWidth = '150px';
        const popupTitle = document.createElement('strong');
        popupTitle.style.fontSize = '13px';
        popupTitle.textContent = title || '';
        const popupBr = document.createElement('br');
        const popupAddr = document.createElement('span');
        popupAddr.style.fontSize = '11px';
        popupAddr.style.color = '#64748b';
        popupAddr.textContent = address || '';
        popupEl.appendChild(popupTitle);
        popupEl.appendChild(popupBr);
        popupEl.appendChild(popupAddr);

        L.marker([lat, lng], { icon: primaryIcon })
            .addTo(map)
            .bindPopup(popupEl)
            .openPopup();

        setTimeout(() => map.invalidateSize(), 200);
    }
</script>
<style>
    .custom-barikoi-marker {
        background: none !important;
        border: none !important;
    }
</style>
@endpush
@endsection
