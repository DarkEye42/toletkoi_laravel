@props(['listing', 'compact' => false])

@php
    $listingImage = $listing->images?->first();
    $image = $listingImage?->getThumbnailUrl()
        ?? $listing->image_url
        ?? 'https://images.unsplash.com/photo-1560518883-ce09059eeffa?auto=format&fit=crop&w=500&q=80';
    $location = $listing->area?->name ?? $listing->address ?? 'Dhaka';
    $districtName = $listing->relationLoaded('district') ? $listing->district?->name : $listing->area?->district?->name;
    $location = $listing->area && $districtName ? $location . ', ' . $districtName : $location;
    $price = number_format($listing->price);
    $url = $listing->getUrl();

    $imageCount = $listing->images?->count() ?? 0;
    $raw = $listing->getAttributes();
    $flag = fn(string $key) => array_key_exists($key, $raw) && (bool) $listing->getAttribute($key);
    $pick = function (array $keys) use ($raw, $listing) {
        foreach ($keys as $key) {
            if (array_key_exists($key, $raw) && filled($raw[$key])) {
                return $listing->getAttribute($key);
            }
        }

        return null;
    };

    $isFeatured = (bool) $listing->is_featured;
    $isBoosted = $flag('is_boosted');
    $isRecommended = $flag('is_recommended');
    $size = $pick(['size', 'sqft', 'square_feet', 'area_sqft', 'size_sqft']);
    $floor = $pick(['floor', 'floor_no', 'floor_number', 'floor_level', 'floor_num', 'level']);

    $floorLabel = null;
    if ($floor !== null) {
        if (is_numeric($floor)) {
            $number = (int) $floor;
            $suffix = ($number % 100 >= 11 && $number % 100 <= 13)
                ? 'th'
                : ([1 => 'st', 2 => 'nd', 3 => 'rd'][$number % 10] ?? 'th');
            $floorLabel = $number === 0 ? 'Ground Floor' : $number . $suffix . ' Floor';
        } else {
            $floorLabel = (string) $floor;
        }
    }

    $specs = [];
    if ($listing->bedrooms) {
        $specs[] = ['icon' => 'king_bed', 'text' => $listing->bedrooms . ' Bed'];
    }
    if ($listing->bathrooms) {
        $specs[] = ['icon' => 'bathtub', 'text' => $listing->bathrooms . ' Bath'];
    }
    if ($size) {
        $specs[] = ['icon' => 'aspect_ratio', 'text' => (is_numeric($size) ? number_format((float) $size) : $size) . ' ft²'];
    }
    if ($floorLabel) {
        $specs[] = ['icon' => 'apartment', 'text' => $floorLabel];
    }
@endphp

<a href="{{ $url }}" class="listing-card card-listing group">
    <div class="card-img listing-card-image">
        <img src="{{ $image }}" alt="{{ $listing->title }}"
            @if ($listingImage?->width && $listingImage?->height)
                width="{{ $listingImage->width }}" height="{{ $listingImage->height }}"
            @endif
            loading="lazy" decoding="async">

        @if ($isFeatured || $isBoosted || $isRecommended)
            <div class="listing-card-badges">
                @if ($isFeatured)
                    <span class="listing-card-badge listing-card-badge--featured" title="Featured">
                        <i class="material-icons" aria-hidden="true">star</i>
                        <span class="listing-card-badge-text">Featured</span>
                    </span>
                @endif
                @if ($isBoosted)
                    <span class="listing-card-badge listing-card-badge--boosted listing-card-badge--secondary" title="Boosted">
                        <i class="material-icons" aria-hidden="true">trending_up</i>
                        <span class="listing-card-badge-text">Boosted</span>
                    </span>
                @endif
                @if ($isRecommended)
                    <span class="listing-card-badge listing-card-badge--recommended listing-card-badge--secondary" title="Recommended">
                        <i class="material-icons" aria-hidden="true">check_circle</i>
                        <span class="listing-card-badge-text">Recommended</span>
                    </span>
                @endif
            </div>
        @endif

        <span class="listing-card-favorite" aria-hidden="true">
            <i class="material-icons listing-card-favorite-icon">favorite_border</i>
        </span>

        @if ($imageCount > 1)
            <span class="listing-card-counter">
                <i class="material-icons" aria-hidden="true">image</i>
                1 / {{ $imageCount }}
            </span>
        @endif

        <span class="listing-card-price">&#2547; {{ $price }}</span>
    </div>

    <div class="card-body listing-card-body">
        <h3 class="listing-card-title">{{ $listing->title }}</h3>

        <p class="listing-card-location">
            <i class="material-icons" aria-hidden="true">location_on</i>
            <span>{{ $location }}</span>
        </p>

        @if (count($specs))
            <ul class="listing-card-specs">
                @foreach ($specs as $spec)
                    <li class="listing-card-spec">
                        <i class="material-icons" aria-hidden="true">{{ $spec['icon'] }}</i>
                        <span>{{ $spec['text'] }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</a>
