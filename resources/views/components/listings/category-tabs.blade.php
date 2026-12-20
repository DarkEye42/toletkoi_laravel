@props([
    'active' => request('type'),
    'filters' => [],
    'allRoute' => 'search',
])

@php
    $categories = [
        ['name' => 'Family', 'slug' => 'family', 'icon' => 'family_restroom'],
        ['name' => 'Bachelor', 'slug' => 'bachelor', 'icon' => 'school'],
        ['name' => 'Office', 'slug' => 'office', 'icon' => 'business_center'],
        ['name' => 'Sublet', 'slug' => 'sublet', 'icon' => 'bedroom_parent'],
        ['name' => 'Hostel', 'slug' => 'hostel', 'icon' => 'hotel'],
        ['name' => 'Shop', 'slug' => 'shop', 'icon' => 'storefront'],
        ['name' => 'Land', 'slug' => 'land', 'icon' => 'landscape'],
    ];
    $activeCategory = strtolower((string) $active);
    $baseFilters = array_merge(request()->except(['page', 'type']), $filters);
@endphp

<nav class="cat-tabs mb-4" aria-label="Property categories">
    <a href="{{ route($allRoute, $baseFilters) }}"
        class="cat-tab {{ $activeCategory === '' ? 'active' : '' }}"
        @if ($activeCategory === '') aria-current="page" @endif>
        All properties
    </a>
    @foreach ($categories as $category)
        <a href="{{ route('search', array_merge($baseFilters, ['type' => $category['slug']])) }}"
            class="cat-tab {{ $activeCategory === $category['slug'] ? 'active' : '' }}"
            @if ($activeCategory === $category['slug']) aria-current="page" @endif>
            <i class="material-icons text-[14px] align-middle mr-1" aria-hidden="true">{{ $category['icon'] }}</i>{{ $category['name'] }}
        </a>
    @endforeach
    <a href="{{ auth()->check() ? route('search.map', $baseFilters) : route('login') }}" class="cat-tab">
        <i class="material-icons text-[14px] align-middle mr-1" aria-hidden="true">map</i>Map
    </a>
</nav>
