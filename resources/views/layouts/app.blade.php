<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="h-full scroll-pt-10">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="color-scheme" content="light dark">
    @include('components.theme-init')
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- SEO Meta --}}
    <title>@yield('title', setting('seo.meta_title', 'ToLetKoi - Bangladesh\'s #1 Rental Platform'))</title>
    <meta name="description" content="@yield('description', setting('seo.meta_description', 'Find your perfect rental property in Bangladesh. Apartments, houses, offices for rent in Dhaka, Chattogram, and all divisions.'))">
    <meta name="keywords" content="@yield('keywords', 'rent apartment Bangladesh, property rental Dhaka, flat rent, house rent, office space')">

    {{-- Open Graph --}}
    <meta property="og:title" content="@yield('og_title', 'ToLetKoi - Bangladesh\'s #1 Rental Platform')">
    <meta property="og:description" content="@yield('og_description', 'Find your perfect rental property in Bangladesh')">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="@yield('og_image', asset('images/og-default.png'))">
    <meta property="og:locale" content="bn_BD">

    {{-- Canonical --}}
    <link rel="canonical" href="{{ url()->current() }}">

    {{-- Structured data (SEO/GEO): organization + sitelinks search --}}
    @php
        $structuredData = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'Organization',
                    'name' => 'ToLetKoi',
                    'url' => url('/'),
                    'logo' => asset('images/logo.png'),
                    'description' => 'Bangladesh rental platform for apartments, houses and offices.',
                ],
                [
                    '@type' => 'WebSite',
                    'name' => 'ToLetKoi',
                    'url' => url('/'),
                    'potentialAction' => [
                        '@type' => 'SearchAction',
                        'target' => url('/search').'?q={search_term_string}',
                        'query-input' => 'required name=search_term_string',
                    ],
                ],
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($structuredData, JSON_UNESCAPED_SLASHES) !!}</script>

    {{-- Favicon --}}
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">

    {{-- Google Fonts: Material Icons + Plus Jakarta Sans + Noto Sans Bengali --}}
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Outlined|Material+Icons|Material+Symbols+Outlined" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Noto+Sans+Bengali:wght@400;500;600;700&display=swap" rel="stylesheet" />

    {{-- Tailwind CSS via Vite (includes all styles: Tailwind, components, map CSS) --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @if (request()->routeIs('search.map') || (request()->routeIs('listings.show') && isset($listing) && $listing->lat && $listing->lng))
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
        <style>
            .barikoi-map .leaflet-control-attribution a { color: #00a1ff; }
        </style>
    @endif

    {{-- Additional Styles --}}
    @stack('styles')

    {{-- Structured Data --}}
    @yield('structured_data')
</head>
<body class="min-h-screen bg-[#f8fafc] antialiased font-sans text-body text-bn">

    <x-layouts.nav />

    <nav class="sticky top-0 z-50 border-b border-gray-100 bg-white shadow-sm" aria-label="Property categories">
        <div class="max-w-6xl mx-auto px-4 min-h-10 flex items-center justify-center gap-2 overflow-x-auto scrollbar-hide">
            @foreach ([
                ['name' => 'Family', 'slug' => 'family', 'icon' => 'fa-people-group'],
                ['name' => 'Bachelor', 'slug' => 'bachelor', 'icon' => 'fa-user-graduate'],
                ['name' => 'Office', 'slug' => 'office', 'icon' => 'fa-briefcase'],
                ['name' => 'Sublet', 'slug' => 'sublet', 'icon' => 'fa-bed'],
                ['name' => 'Hostel', 'slug' => 'hostel', 'icon' => 'fa-hotel'],
                ['name' => 'Shop', 'slug' => 'shop', 'icon' => 'fa-store'],
            ] as $category)
                <a href="{{ route('search', ['type' => $category['slug']]) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-gray-200 text-xs font-medium text-gray-600 hover:border-primary hover:text-primary hover:bg-primary/5 transition-colors whitespace-nowrap">
                    <i class="fa-solid {{ $category['icon'] }} text-[14px] opacity-70" aria-hidden="true"></i>
                    {{ $category['name'] }}
                </a>
            @endforeach
            <a href="{{ route('search.map') }}"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-gray-200 text-xs font-medium text-gray-600 hover:border-primary hover:text-primary hover:bg-primary/5 transition-colors whitespace-nowrap">
                <i class="fa-solid fa-map text-[14px] opacity-70" aria-hidden="true"></i>
                Map View
            </a>
        </div>
    </nav>

    {{-- Flash messages stay above the sticky navigation header. --}}
    @if (session('success'))
        <div class="fixed top-4 right-4 z-70 max-w-sm" x-data="{ show: true }" x-init="setTimeout(() => show = false, 5000)" x-show="show" x-transition>
            <div class="rounded-xl bg-success-light border border-success/20 p-4 shadow-lg">
                <div class="flex items-center gap-3">
                    <svg class="h-5 w-5 text-green-500" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    <p class="text-sm font-medium text-green-800">{{ session('success') }}</p>
                    <button @click="show = false" class="ml-auto text-green-500 hover:text-green-700">&times;</button>
                </div>
            </div>
        </div>
    @endif

    @if (session('error'))
        <div class="fixed top-4 right-4 z-70 max-w-sm" x-data="{ show: true }" x-init="setTimeout(() => show = false, 5000)" x-show="show" x-transition>
            <div class="rounded-xl bg-danger-light border border-danger/20 p-4 shadow-lg">
                <div class="flex items-center gap-3">
                    <svg class="h-5 w-5 text-red-500" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126z" /></svg>
                    <p class="text-sm font-medium text-red-800">{{ session('error') }}</p>
                    <button @click="show = false" class="ml-auto text-red-500 hover:text-red-700">&times;</button>
                </div>
            </div>
        </div>
    @endif
    {{-- Main Content --}}
    <main>
        @yield('content')
    </main>

    {{-- Footer --}}
    <x-layouts.footer />

    @if (request()->routeIs('search.map') || (request()->routeIs('listings.show') && isset($listing) && $listing->lat && $listing->lng))
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
        @php
            // Build the default config from JSON instead of a nested PHP array literal,
            // because some Blade/PHP language servers choke on the `=>` syntax here.
            $defaultMapConfig = json_decode('{
                "configured": false,
                "tile_url": null,
                "center": {"lat": 23.8103, "lng": 90.4125},
                "zoom": 12,
                "minZoom": 5,
                "maxZoom": 18,
                "marker_icon_url": "' . e(asset('images/map_marker.png')) . '",
                "marker_icon_size": [36, 46],
                "marker_icon_anchor": [18, 46],
                "marker_popup_anchor": [0, -40]
            }', true);
            $mapConfig = is_array($barikoiConfig) ? $barikoiConfig : $defaultMapConfig;
        @endphp
        <script>
            window.BARIKOI_CONFIG = @json($mapConfig);
        </script>
    @endif

    {{-- Alpine.js Collapse Plugin (must load BEFORE Alpine core) --}}
    <script defer src="https://cdn.jsdelivr.net/npm/@alpinejs/collapse@3.x.x/dist/cdn.min.js"></script>
    {{-- Alpine.js for Interactive Components --}}
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    {{-- Scripts --}}
    @stack('scripts')
</body>
</html>
