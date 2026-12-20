@props(['listing', 'compact' => false])

@php
    // ── Original logic (unchanged) ───────────────────────────────────────
    $listingImage = $listing->images?->first();
    $image = $listingImage?->getThumbnailUrl()
        ?? $listing->image_url
        ?? 'https://images.unsplash.com/photo-1560518883-ce09059eeffa?auto=format&fit=crop&w=500&q=80';
    $location = $listing->area?->name ?? $listing->address ?? 'Dhaka';
    $districtName = $listing->relationLoaded('district') ? $listing->district?->name : $listing->area?->district?->name;
    $location = $listing->area && $districtName ? $location . ', ' . $districtName : $location;
    $price = number_format($listing->price);
    $url = $listing->getUrl();

    // ── Added for the new design (display only) ──────────────────────────
    $imageCount = $listing->images?->count() ?? 0;

    // Safe helpers: never throw if a column does not exist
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

    // >>> Change the column names here if yours are different <<<
    $size = $pick(['size', 'sqft', 'square_feet', 'area_sqft', 'size_sqft']);
    $floor = $pick(['floor', 'floor_no', 'floor_number', 'floor_level', 'floor_num', 'level']);

    $floorLabel = null;
    if ($floor !== null) {
        if (is_numeric($floor)) {
            $n = (int) $floor;
            $suffix = ($n % 100 >= 11 && $n % 100 <= 13) ? 'th' : ([1 => 'st', 2 => 'nd', 3 => 'rd'][$n % 10] ?? 'th');
            $floorLabel = $n === 0 ? 'Ground Floor' : $n . $suffix . ' Floor';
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

@once
    <style>
        .order-home-wrapper {
            background: linear-gradient(135deg, #0284c7 0%, #0369a1 55%, #075985 100%);
            border-radius: 20px;
        }

        /* Card width drives the layout */
        .lc {
            container-type: inline-size;
        }

        .order-stats-box {
            display: inline-flex;
            align-items: center;
            background: rgba(255, 255, 255, .12);
            border: 1px solid rgba(255, 255, 255, .22);
            border-radius: 12px;
            padding: 10px 16px;
            backdrop-filter: blur(8px);
        }

        .order-stat-divider {
            width: 1px;
            height: 28px;
            background: rgba(255, 255, 255, .25);
            margin: 0 14px;
        }

        .material-icons {
            font-family: 'Material Icons', 'Material Icons Outlined', 'Material Symbols Outlined';
            font-weight: normal;
            font-style: normal;
            font-size: 1rem !important;
            line-height: 1;
            letter-spacing: normal;
            text-transform: none;
            display: inline-block;
            white-space: nowrap;
            word-wrap: normal;
            direction: ltr;
            -webkit-font-feature-settings: 'liga';
            -webkit-font-smoothing: antialiased;
        }

        /* Badges – slightly smaller & tighter */
        .lc-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .10rem;
            height: 1.25rem;
            min-width: 1.55rem;
            padding: 0 .65rem 0 .4rem;
            border-radius: 9999px;
            font-size: .6rem;
            font-weight: 600;
            line-height: 1;
            white-space: nowrap;
            box-shadow: 0 2px 5px rgba(15, 23, 42, .18);
        }

        .lc-badge .material-icons {
            font-size: 1rem;
            line-height: 1;
        }

        .lc-badge--featured {
            background: #fbbf24;
            color: #111827;
        }

        .lc-badge--boosted {
            background: #4f5bef;
            color: #fff;
        }

        .lc-badge--recommended {
            background: #0e7c66;
            color: #fff;
        }

        /* Specs – compact by default */
        .lc-specs {
            display: grid;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.35rem 0.55rem;
            justify-content: space-between;
            align-content: space-between;
            flex-direction: row;
        }

        .lc-spec {
            display: inline-flex;
            align-items: center;
            gap: .28rem;
            font-size: .72rem;
            font-weight: 500;
            color: #1e293b;
            white-space: nowrap;
        }

        .lc-spec .material-icons {
            flex: none;
            font-size: .95rem;
            line-height: 1;
            color: #3b6fd8;
        }

        /* Narrow cards: secondary badges become icon-only */
        @@container (max-width: 339px) {
            .lc-badge--secondary {
                padding: 0;
            }

            .lc-badge--secondary .lc-badge-text {
                position: absolute;
                width: 1px;
                height: 1px;
                overflow: hidden;
                clip: rect(0, 0, 0, 0);
                white-space: nowrap;
            }
        }

        .heart-icon {
            color: #E33D3D;
            font-size: 1.25rem;
            transition: color 300ms ease-in-out, transform 300ms ease-in-out;
        }

        .heart-icon:hover {
            color: #FF6B6B;
            transform: scale(1.2);
            font-weight: bold;
        }

        /* Very narrow cards: every badge is icon-only */
        @@container (max-width: 189px) {
            .lc-badge {
                padding: 0;
            }

            .lc-badge .lc-badge-text {
                position: absolute;
                width: 1px;
                height: 1px;
                overflow: hidden;
                clip: rect(0, 0, 0, 0);
                white-space: nowrap;
            }
        }
    </style>
@endonce

<a href="{{ $url }}" class="lc group flex h-full w-full flex-col overflow-hidden rounded-[18px] border border-[#e3ebf7]
          bg-[linear-gradient(160deg,#ffffff_50%,#e8f1fb_100%)]
          shadow-[0_8px_22px_-10px_rgba(30,64,175,0.20)]
          transition duration-300 hover:-translate-y-0.5
          hover:shadow-[0_14px_30px_-12px_rgba(30,64,175,0.28)]
          focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#3b7ae0]
          motion-reduce:transition-none motion-reduce:hover:translate-y-0">

    {{-- Photo – still dominant --}}
    <div class="relative aspect-5/4 shrink-0 overflow-hidden rounded-b-[18px] bg-slate-200">
        <img src="{{ $image }}" alt="{{ $listing->title }}" @if ($listingImage?->width && $listingImage?->height)
        width="{{ $listingImage->width }}" height="{{ $listingImage->height }}" @endif class="h-full w-full object-cover transition-transform duration-500 ease-out
                    group-hover:scale-105 motion-reduce:transition-none motion-reduce:group-hover:scale-100"
            loading="lazy" decoding="async">

        {{-- Badges --}}
        @if ($isFeatured || $isBoosted || $isRecommended)
            <div class="absolute left-2.5 top-2.5 flex max-w-[calc(100%-3.25rem)] flex-wrap gap-1">
                @if ($isFeatured)
                    <span class="lc-badge lc-badge--featured" title="Featured">
                        <i class="material-icons" aria-hidden="true">star</i>
                        <span class="lc-badge-text">Featured</span>
                    </span>
                @endif
                @if ($isBoosted)
                    <span class="lc-badge lc-badge--boosted lc-badge--secondary" title="Boosted">
                        <i class="material-icons" aria-hidden="true">trending_up</i>
                        <span class="lc-badge-text">Boosted</span>
                    </span>
                @endif
                @if ($isRecommended)
                    <span class="lc-badge lc-badge--recommended lc-badge--secondary" title="Recommended">
                        <i class="material-icons" aria-hidden="true">check_circle</i>
                        <span class="lc-badge-text">Recommended</span>
                    </span>
                @endif
            </div>
        @endif

        {{-- Save heart --}}
        <span class="absolute right-2.5 top-2.5 flex h-7.5 w-7.5
                      items-center justify-center rounded-full bg-white shadow-md" aria-hidden="true">
            <i class="material-icons heart-icon leading-none">favorite_border</i>
        </span>

        {{-- Photo counter --}}
        @if ($imageCount > 1)
            <span class="absolute bottom-2.5 left-2.5 flex items-center gap-1
                                          rounded-full bg-black/55 px-2 py-1 text-[11px] font-bold
                                          leading-none text-white backdrop-blur-sm">
                <i class="material-icons text-[14px] leading-none" aria-hidden="true">image</i>
                1 / {{ $imageCount }}
            </span>
        @endif

        {{-- Price --}}
        <span class="absolute bottom-2.5 right-2.5 rounded-full
                      bg-[linear-gradient(135deg,rgba(37,99,235,0.95),rgba(59,150,246,0.85))]
                      px-3 py-1.5 text-[13.5px] font-extrabold leading-none text-white
                      shadow-lg shadow-blue-900/25 ring-1 ring-white/30 backdrop-blur-md">
            &#2547; {{ $price }}
        </span>
    </div>

    {{-- Details – compact --}}
    <div class="flex flex-1 flex-col px-3.5 pb-3 pt-2.5">
        {{-- Title stays prominent --}}
        <h3 class="mb-1 min-h-[2.35rem] text-[14.5px] font-bold leading-snug text-[#0f1b3d]
                   line-clamp-2 transition-colors group-hover:text-primary">
            {{ $listing->title }}
        </h3>

        {{-- Location – tighter --}}
        <p class="mb-2 flex items-center gap-1 text-[11.5px] text-[#6b7280]">
            <i class="material-icons shrink-0 text-[15px] leading-none text-[#3b7ae0]"
                aria-hidden="true">location_on</i>
            <span class="min-w-0 line-clamp-1">{{ $location }}</span>
        </p>

        {{-- Specs – compact single row --}}
        @if (count($specs))
            <ul class="grid-cols-2 lc-specs mt-auto border-t border-[#e3ebf7] pt-2">
                @foreach ($specs as $spec)
                    <li class="lc-spec">
                        <i class="material-icons" aria-hidden="true">{{ $spec['icon'] }}</i>
                        <span>{{ $spec['text'] }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</a>