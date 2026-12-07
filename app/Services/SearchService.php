<?php

namespace App\Services;

use App\Models\Listing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class SearchService
{
    /**
     * Build search query from request filters.
     */
    public function search(Request $request): Builder
    {
        $query = Listing::with([
            'propertyType',
            'propertySubtype',
            'division',
            'district',
            'area',
            'user',
            'images',
            'primaryImage',
            'features',
        ])
        ->published();

        $this->applyTextFilter($query, $request);
        $this->applyCategoryFilters($query, $request);
        $this->applyGeographyFilters($query, $request);
        $this->applyBudgetFilter($query, $request);
        $this->applySizeFilters($query, $request);
        $this->applyFeatureFilters($query, $request);
        $this->applyRadiusFilter($query, $request);

        // Verified owners keep the KYC flag on user_profiles, not users.
        if ($request->boolean('verified_only')) {
            $query->whereHas(
                'user.profile',
                fn (Builder $q) => $q->whereNotNull('nid_verified_at')
            );
        }

        $hasCoordinates = $request->filled('lat') && $request->filled('lng');
        $sort = (string) $request->input('sort', $hasCoordinates ? 'distance' : 'newest');

        if ($sort === 'distance' && (!$hasCoordinates || $query->getConnection()->getDriverName() === 'sqlite')) {
            $sort = 'newest';
        }

        return $this->applySorting($query, $sort);
    }

    /**
     * Free-text, property ID, and location string search.
     */
    protected function applyTextFilter(Builder $query, Request $request): void
    {
        if ($request->filled('property_id')) {
            $rawId = trim((string) $request->input('property_id'));
            $query->where(function (Builder $q) use ($rawId) {
                if (ctype_digit($rawId)) {
                    $q->where('id', (int) $rawId);
                } else {
                    $q->where('slug', $rawId)
                        ->orWhere('title', 'LIKE', "%{$rawId}%");
                }
            });
        }

        if ($request->filled('q')) {
            $keyword = trim((string) $request->input('q'));

            $query->where(function (Builder $q) use ($keyword) {
                $q->where('title', 'LIKE', "%{$keyword}%")
                  ->orWhere('description', 'LIKE', "%{$keyword}%")
                  ->orWhere('address', 'LIKE', "%{$keyword}%");
            });
        }

        if ($request->filled('loc')) {
            $loc = trim((string) $request->input('loc'));

            $query->where(function (Builder $q) use ($loc) {
                $q->where('address', 'LIKE', "%{$loc}%")
                  ->orWhereHas('area', fn (Builder $aq) => $aq->where('name', 'LIKE', "%{$loc}%"))
                  ->orWhereHas('district', fn (Builder $dq) => $dq->where('name', 'LIKE', "%{$loc}%"))
                  ->orWhereHas('division', fn (Builder $dvq) => $dvq->where('name', 'LIKE', "%{$loc}%"));
            });
        }
    }

    /**
     * Listing type, category chip (`type`), property type, subtype, rooms and furnishing filters.
     */
    protected function applyCategoryFilters(Builder $query, Request $request): void
    {
        if ($request->filled('type')) {
            $typeSlug = strtolower((string) $request->input('type'));
            match ($typeSlug) {
                'family' => $query->whereHas('propertyType', fn (Builder $pt) => $pt->whereIn('slug', ['apartment', 'house'])),
                'bachelor', 'hostel' => $query->where(function (Builder $q) {
                    $q->where('listing_type', 'shared')
                      ->orWhereHas('propertyType', fn (Builder $pt) => $pt->where('slug', 'room'));
                }),
                'office' => $query->whereHas('propertyType', fn (Builder $pt) => $pt->where('slug', 'office-space')),
                'sublet' => $query->where('listing_type', 'sublet'),
                'shop' => $query->whereHas('propertyType', fn (Builder $pt) => $pt->where('slug', 'shop')),
                'land' => $query->whereHas('propertyType', fn (Builder $pt) => $pt->where('slug', 'land')),
                default => null,
            };
        }

        if ($request->filled('listing_type')) {
            $query->where('listing_type', $request->input('listing_type'));
        }

        $this->applyAliasedFilter($query, $request, 'property_type_id', ['property_type', 'property_type_id']);

        if ($request->filled('bedrooms')) {
            $query->where('bedrooms', $request->input('bedrooms'));
        }

        if ($request->filled('bathrooms')) {
            $query->where('bathrooms', $request->input('bathrooms'));
        }

        if ($request->filled('subtype_id')) {
            $query->where('property_subtype_id', $request->input('subtype_id'));
        }

        if ($request->filled('furnishing_status')) {
            $query->where('furnishing_status', $request->input('furnishing_status'));
        }
    }

    /**
     * Division, district and area filters.
     */
    protected function applyGeographyFilters(Builder $query, Request $request): void
    {
        $this->applyAliasedFilter($query, $request, 'division_id', ['division', 'division_id']);
        $this->applyAliasedFilter($query, $request, 'district_id', ['district', 'district_id']);
        $this->applyAliasedFilter($query, $request, 'area_id', ['area', 'area_id']);
    }

    /**
     * Apply the first input from $keys that has a filled value.
     *
     * Supports the legacy short query keys alongside the newer *_id keys.
     */
    protected function applyAliasedFilter(Builder $query, Request $request, string $column, array $keys): void
    {
        foreach ($keys as $key) {
            if ($request->filled($key)) {
                $query->where($column, $request->input($key));

                return;
            }
        }
    }

    /**
     * Budget range (supports budget_min/budget_max and min_price/max_price).
     *
     * Uses filled() rather than truthiness so an explicit 0 bound is honoured.
     */
    protected function applyBudgetFilter(Builder $query, Request $request): void
    {
        $this->applyAliasedRange($query, $request, 'price', '>=', ['budget_min', 'min_price']);
        $this->applyAliasedRange($query, $request, 'price', '<=', ['budget_max', 'max_price']);
    }

    /**
     * Floor area range (sqft).
     */
    protected function applySizeFilters(Builder $query, Request $request): void
    {
        if ($request->filled('min_area')) {
            $query->where('area_sqft', '>=', $request->input('min_area'));
        }

        if ($request->filled('max_area')) {
            $query->where('area_sqft', '<=', $request->input('max_area'));
        }

        if ($request->filled('available_from')) {
            $query->where('available_from', '<=', $request->input('available_from'));
        }
    }

    /**
     * Apply a lower/upper bound using the first filled key from $keys.
     */
    protected function applyAliasedRange(Builder $query, Request $request, string $column, string $operator, array $keys): void
    {
        foreach ($keys as $key) {
            if ($request->filled($key)) {
                $query->where($column, $operator, $request->input($key));

                return;
            }
        }
    }

    /**
     * Nearby search: bounding box pre-filter plus accurate haversine filtering
     * and distance ordering on MySQL. SQLite (test environment) falls back to
     * the bounding box because its bundled build may lack trig functions.
     */
    protected function applyRadiusFilter(Builder $query, Request $request): void
    {
        if (!$request->filled('lat') || !$request->filled('lng')) {
            return;
        }

        $lat = (float) $request->input('lat');
        $lng = (float) $request->input('lng');
        $radiusKm = min(100.0, max(0.5, (float) $request->input('radius', 5)));

        $latDelta = $radiusKm / 111.045;
        $lngDelta = $radiusKm / (111.045 * max(cos(deg2rad($lat)), 0.01));

        $query->whereNotNull('lat')
            ->whereNotNull('lng')
            ->whereBetween('lat', [$lat - $latDelta, $lat + $latDelta])
            ->whereBetween('lng', [$lng - $lngDelta, $lng + $lngDelta]);

        if ($query->getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        $haversine = '(6371 * acos(LEAST(1, GREATEST(-1, '
            . 'cos(radians(?)) * cos(radians(lat)) * cos(radians(lng) - radians(?)) '
            . '+ sin(radians(?)) * sin(radians(lat))))))';

        $query->whereRaw("{$haversine} <= ?", [$lat, $lng, $lat, $radiusKm])
            ->selectRaw("listings.*, {$haversine} AS distance", [$lat, $lng, $lat]);
    }

    /**
     * Boolean feature filters backed by the listing_features table.
     */
    protected function applyFeatureFilters(Builder $query, Request $request): void
    {
        $featureFilters = [
            'furnished'   => 'is_furnished',
            'parking'     => 'has_parking',
            'lift'        => 'has_lift',
            'cctv'        => 'has_cctv',
            'security'    => 'has_security',
            'gas'         => 'has_gas',
            'wifi'        => 'has_wifi',
            'ac'          => 'has_ac',
            'generator'   => 'has_generator',
        ];

        foreach ($featureFilters as $requestKey => $featureColumn) {
            if ($request->boolean($requestKey)) {
                $query->whereHas('features', function (Builder $fq) use ($featureColumn) {
                    $fq->where($featureColumn, true);
                });
            }
        }
    }

    /**
     * Apply sorting to the search query.
     */
    protected function applySorting(Builder $query, string $sort): Builder
    {
        return match ($sort) {
            'price_low'   => $query->orderBy('price', 'asc'),
            'price_high'  => $query->orderBy('price', 'desc'),
            'popular'     => $this->applyPopularSort($query),
            'oldest'      => $query->orderBy('listings.created_at'),
            'distance'    => $query->orderBy('distance')->orderByDesc('listings.created_at'),
            'newest'      => $query->orderByDesc('listings.created_at'),
            default       => $query->orderByDesc('listings.created_at'),
        };
    }

    /**
     * Order by most-viewed using a correlated subquery so the listings are not
     * duplicated when a listing has more than one stats row.
     */
    protected function applyPopularSort(Builder $query): Builder
    {
        return $query
            ->orderByDesc(
                \App\Models\ListingStat::select('view_count')
                    ->whereColumn('listing_stats.listing_id', 'listings.id')
                    ->orderByDesc('view_count')
                    ->limit(1)
            )
            ->orderByDesc('listings.created_at');
    }

    /**
     * Get featured listings for homepage.
     */
    public function getFeatured(int $limit = 6): \Illuminate\Database\Eloquent\Collection
    {
        return Listing::with(['propertyType', 'division', 'district', 'area', 'images', 'primaryImage'])
            ->published()
            ->where('is_featured', true)
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();
    }

    /**
     * Get recent listings for homepage.
     */
    public function getRecent(int $limit = 8): \Illuminate\Database\Eloquent\Collection
    {
        return Listing::with(['propertyType', 'division', 'district', 'area', 'images', 'primaryImage'])
            ->published()
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();
    }

    /**
     * Get related listings (same area, different listing).
     */
    public function getRelated(Listing $listing, int $limit = 4): \Illuminate\Database\Eloquent\Collection
    {
        return Listing::with(['propertyType', 'division', 'district', 'area', 'images', 'primaryImage'])
            ->published()
            ->where('id', '!=', $listing->id)
            ->where(function (Builder $q) use ($listing) {
                $q->where('area_id', $listing->area_id)
                  ->orWhere('district_id', $listing->district_id)
                  ->orWhere('property_type_id', $listing->property_type_id);
            })
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();
    }

    /**
     * Get listings by geographic region for SEO pages.
     */
    public function getByRegion(string $column, int $regionId, int $perPage = 12)
    {
        return Listing::with(['propertyType', 'division', 'district', 'area', 'images', 'primaryImage'])
            ->published()
            ->where($column, $regionId)
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    /**
     * Get listings by property type for SEO pages.
     */
    public function getByPropertyType(int $typeId, int $perPage = 12)
    {
        return $this->getByRegion('property_type_id', $typeId, $perPage);
    }
}
