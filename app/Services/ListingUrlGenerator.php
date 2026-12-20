<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\ListingUrlAlias;
use App\Services\Seo\UnicodeSlugger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * The single source of truth for public property listing URLs.
 *
 * Canonical format:
 *   /listing/{district}/{area}/{category}/{slug}/{post_id}
 *
 *   district  districts.slug
 *   area      areas.slug
 *   category  property_types.slug (the canonical category value)
 *   slug      UnicodeSlugger slug of the listing title (not unique)
 *   post_id   listings.id (authoritative identifier)
 */
class ListingUrlGenerator
{
    public const ROUTE = 'listing.resolve';

    /** Relationships needed to build a canonical URL. */
    public const RELATIONS = ['district', 'area', 'propertyType'];

    public function __construct(
        protected UnicodeSlugger $slugger,
    ) {}

    /**
     * Absolute canonical URL for a listing.
     */
    public function for(Listing $listing): string
    {
        $params = $this->paramsFor($listing);

        if ($params === null) {
            return $this->fallbackUrl($listing);
        }

        return route(self::ROUTE, $params);
    }

    /**
     * Canonical URL path (always starts with a single "/", no host/scheme).
     */
    public function pathFor(Listing $listing): string
    {
        $params = $this->paramsFor($listing);

        if ($params === null) {
            return $this->fallbackPath($listing);
        }

        $path = route(self::ROUTE, $params, false);

        // route(..., absolute: false) returns "/listing/..." with percent-encoding
        // preserved; decoding gives a stable path for comparison and storage.
        return $this->normalizePath(rawurldecode($path));
    }

    /**
     * Whether the requested URL path is the listing's current canonical path.
     */
    public function isCanonical(Listing $listing, string $requestedPath): bool
    {
        return $this->normalizePath($requestedPath) === $this->pathFor($listing);
    }

    /**
     * Route parameters for the canonical URL, or null when a required
     * relationship (district / area / property type) is missing.
     *
     * @return array{district: string, area: string, category: string, slug: string, post_id: int}|null
     */
    public function paramsFor(Listing $listing): ?array
    {
        $district = $this->segment($listing, 'district');
        $area = $this->segment($listing, 'area');
        $category = $this->segment($listing, 'propertyType');

        if ($district === null || $area === null || $category === null) {
            return null;
        }

        return [
            'district' => $district,
            'area' => $area,
            'category' => $category,
            'slug' => $this->slugFor($listing),
            'post_id' => (int) $listing->getKey(),
        ];
    }

    /**
     * The descriptive slug for a listing. Falls back to `listing-{id}` for
     * empty, punctuation-only or missing slugs; never mutates the model.
     */
    public function slugFor(Listing $listing): string
    {
        $slug = trim((string) ($listing->slug ?? ''));

        if ($slug !== '') {
            return $slug;
        }

        $fallback = 'listing-'.$listing->getKey();
        $title = trim((string) ($listing->title ?? ''));

        return $title !== ''
            ? $this->slugger->slugify($title, $fallback)
            : $fallback;
    }

    /**
     * The legacy (pre-redesign) path structure for a listing:
     *   /listing/{district}/{area}/{propertyType}/{propertySubtype}/{slug}
     *
     * Used to backfill legacy URL aliases. Returns null when any of the
     * legacy segments cannot be resolved (e.g. missing subtype).
     */
    public function legacyPathFor(Listing $listing): ?string
    {
        $district = $this->segment($listing, 'district');
        $area = $this->segment($listing, 'area');
        $type = $this->segment($listing, 'propertyType');
        $subtype = $this->segment($listing, 'propertySubtype');
        $slug = trim((string) ($listing->slug ?? ''));

        if ($district === null || $area === null || $type === null || $subtype === null || $slug === '') {
            return null;
        }

        return $this->normalizePath('/listing/'.$district.'/'.$area.'/'.$type.'/'.$subtype.'/'.$slug);
    }

    /**
     * Normalize a path for comparisons, alias lookup and alias storage.
     *
     * - strips scheme/host if a full URL is supplied
     * - strips query string and fragment
     * - percent-decodes (so Bengali slugs compare equal whether encoded or not)
     * - collapses duplicate slashes and removes a trailing slash (except root)
     * - NFC-normalises when ext-intl is available
     */
    public function normalizePath(string $path): string
    {
        $path = trim($path);

        if ($path === '') {
            return '/';
        }

        if (preg_match('#^https?://#i', $path)) {
            $parsed = parse_url($path, PHP_URL_PATH);
            $path = is_string($parsed) ? $parsed : '/';
        }

        $hashPos = strpos($path, '#');
        if ($hashPos !== false) {
            $path = substr($path, 0, $hashPos);
        }

        $queryPos = strpos($path, '?');
        if ($queryPos !== false) {
            $path = substr($path, 0, $queryPos);
        }

        $path = rawurldecode($path);

        // Collapse repeated slashes, ensure a single leading slash.
        $path = '/'.ltrim((string) preg_replace('#/+#', '/', $path), '/');

        if (strlen($path) > 1) {
            $path = rtrim($path, '/');
        }

        if (class_exists(\Normalizer::class)) {
            $normalized = \Normalizer::normalize($path, \Normalizer::FORM_C);
            if ($normalized !== false) {
                $path = $normalized;
            }
        }

        return $path;
    }

    /**
     * Extract the trailing numeric listing ID from a path, if present.
     */
    public function extractPostId(string $path): ?int
    {
        $segments = $this->segments($path);
        $last = end($segments);

        if ($last === false || ! ctype_digit($last)) {
            return null;
        }

        $id = (int) $last;

        return $id > 0 ? $id : null;
    }

    /**
     * Normalised path segments (decoded), without the leading empty element.
     *
     * @return array<int, string>
     */
    public function segments(string $path): array
    {
        $normalized = $this->normalizePath($path);

        return array_values(array_filter(explode('/', $normalized), fn ($s) => $s !== ''));
    }

    /**
     * Resolve a relationship slug for a listing without triggering a query for
     * every listing in a collection: uses a loaded relation when available and
     * only falls back to a targeted lookup when the relation was never loaded.
     */
    protected function segment(Listing $listing, string $relation): ?string
    {
        $foreignKey = Str::snake($relation).'_id';
        $foreignKeyValue = $listing->getAttribute($foreignKey);

        if ($foreignKeyValue === null) {
            return null;
        }

        $related = $listing->relationLoaded($relation) ? $listing->getRelation($relation) : null;

        // A cached relation may be stale after the foreign key changed (the
        // listing was updated in memory without refreshing). Only trust a loaded
        // relation when it matches the current foreign key.
        if ($related instanceof Model && (string) $related->getKey() !== (string) $foreignKeyValue) {
            $related = null;
        }

        if ($related === null) {
            $related = $listing->{$relation}()->first();
        }

        $slug = $related?->slug;

        return is_string($slug) && trim($slug) !== '' ? trim($slug) : null;
    }

    /**
     * Fallback path when location/category data is missing: the listing can
     * still be identified by its ID.
     */
    protected function fallbackPath(Listing $listing): string
    {
        return '/listing/'.(int) $listing->getKey();
    }

    /**
     * Fallback absolute URL when location/category data is missing.
     */
    protected function fallbackUrl(Listing $listing): string
    {
        return url($this->fallbackPath($listing));
    }

    /**
     * Persist a historical path for a listing (used by the lifecycle handler
     * and the backfill command). The current canonical path is never stored;
     * an existing alias for the path is never silently re-pointed.
     */
    public function rememberAlias(Listing $listing, string $path): ?ListingUrlAlias
    {
        $normalized = $this->normalizePath($path);

        if ($normalized === '/' || $this->isCanonical($listing, $normalized)) {
            return null;
        }

        $existing = ListingUrlAlias::query()->forPath($normalized)->first();

        if ($existing instanceof ListingUrlAlias) {
            if ((int) $existing->listing_id === (int) $listing->getKey()) {
                return $existing;
            }

            // A historical path must never point to two listings. The legacy
            // URL that was first stored keeps ownership; the caller reports it.
            return null;
        }

        return ListingUrlAlias::create(array_merge(
            ListingUrlAlias::makePayload($normalized),
            ['listing_id' => $listing->getKey()],
        ));
    }

    /**
     * Human readable label for a segment (used in breadcrumbs and tests).
     */
    public function titleize(string $slug): string
    {
        return Str::title(str_replace('-', ' ', $slug));
    }
}
