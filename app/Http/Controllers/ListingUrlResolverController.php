<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\ListingUrlAlias;
use App\Services\ListingUrlGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Single, deterministic resolver for every public listing URL.
 *
 * Route: GET /listing/{district}/{area}/{category}/{slug}/{post_id}
 *        name: listing.resolve
 *
 * The old pattern
 *   /listing/{district}/{area}/{category}/{subcategory}/{old_slug}
 * has the same number of dynamic segments as the new pattern
 *   /listing/{district}/{area}/{category}/{slug}/{post_id}
 * so the route itself has no numeric constraint; resolution happens here in a
 * fixed order:
 *
 *   A. Exact alias match (legacy / historical URLs, even numeric ones)
 *   B. Numeric final segment → listing by primary key (authoritative)
 *   C. Non-numeric final segment → legacy structure lookup (unique match only)
 */
class ListingUrlResolverController extends Controller
{
    public function __construct(
        protected ListingUrlGenerator $generator,
    ) {}

    public function __invoke(
        Request $request,
        string $district,
        string $area,
        string $category,
        string $slug,
        string $postId,
    ) {
        $requestedPath = $this->generator->normalizePath($request->getPathInfo());

        // Step A — exact stored alias (covers legacy URLs of any shape).
        $alias = ListingUrlAlias::query()->forPath($requestedPath)->first();

        if ($alias instanceof ListingUrlAlias) {
            $listing = $this->findPublishedListing($alias->listing_id);

            if ($listing === null) {
                abort(404);
            }

            return $this->respond($request, $listing, $requestedPath);
        }

        // Step B — new canonical shape: the trailing segment is the listing ID.
        // Alongside the listing, verify the other segments actually look like
        // the new format (category = property type, preceding segment = title
        // slug) so a legacy URL whose old slug happens to be numeric is not
        // misread as a post ID.
        if (ctype_digit($postId) && ! $this->looksLikeLegacyPath($slug, $category)) {
            $listing = $this->findPublishedListing((int) $postId);

            if ($listing === null) {
                abort(404);
            }

            return $this->respond($request, $listing, $requestedPath);
        }

        // Step C — legacy URL that has not been backfilled as an alias.
        // Route segments: {category}=legacy propertyType, {slug}=legacy
        // propertySubtype, {post_id}=legacy listing slug (numeric or not).
        $listing = $this->resolveLegacyPath($district, $area, $category, $slug, $postId, $requestedPath);

        if ($listing === null) {
            abort(404);
        }

        return redirect()->to($this->generator->for($listing), 301);
    }

    /**
     * Heuristic for un-aliased legacy URLs whose final segment is numeric.
     *
     * Legacy URLs have a property *subtype* slug in the 4th segment (e.g.
     * `2-bhk-apartment`) and no listing-title slug in the 5th. New canonical
     * URLs never have a property type slug as their 4th segment (for the same
     * district/area/type) and always have a title slug in the 4th segment.
     *
     * The check is deliberately conservative: it only reports "legacy" when a
     * property subtype with that slug exists for the category, or when the
     * 4th segment is a known property type slug in that place.
     */
    protected function looksLikeLegacyPath(string $slug, string $category): bool
    {
        $decodedSlug = rawurldecode($slug);
        $decodedCategory = rawurldecode($category);

        $type = \App\Models\PropertyType::query()->where('slug', $decodedCategory)->first();

        if ($type === null) {
            return false;
        }

        return \App\Models\PropertySubtype::query()
            ->where('property_type_id', $type->id)
            ->where('slug', $decodedSlug)
            ->exists();
    }

    /**
     * Render the listing page when the requested path is canonical, otherwise
     * issue a permanent 301 redirect to the current canonical URL.
     */
    protected function respond(Request $request, Listing $listing, string $requestedPath)
    {
        if (! $this->generator->isCanonical($listing, $requestedPath)) {
            return redirect()->to($this->generator->for($listing), 301);
        }

        return app(ListingController::class)->render($request, $listing);
    }

    /**
     * Load a listing by primary key, eager-loading everything the detail page
     * needs, and enforce the public visibility rules.
     */
    protected function findPublishedListing(int $id): ?Listing
    {
        $listing = Listing::query()
            ->with([
                'propertyType',
                'propertySubtype',
                'district.division',
                'area.district.division',
                'division',
                'images',
                'features',
                'stats',
                'user.profile',
            ])
            ->find($id);

        if (! $listing instanceof Listing || ! $listing->isPublished()) {
            return null;
        }

        return $listing;
    }

    /**
     * Resolve a non-numeric trailing segment using the legacy structure:
     *   {district} / {area} / {propertyType} / {propertySubtype} / {old_slug}
     *
     * On this route the fourth segment is the legacy subcategory and the fifth
     * is the legacy slug (both are non-numeric here; numeric trailing segments
     * were handled by step B). Returns the listing only when exactly one
     * published listing matches. Ambiguity is logged and resolves to 404;
     * slugs are never used alone.
     */
    protected function resolveLegacyPath(
        string $district,
        string $area,
        string $category,
        string $legacySubtype,
        string $legacySlug,
        string $requestedPath,
    ): ?Listing {
        $decodedDistrict = rawurldecode($district);
        $decodedArea = rawurldecode($area);
        $decodedType = rawurldecode($category);
        $decodedSlug = rawurldecode($legacySlug);
        $decodedSubtype = rawurldecode($legacySubtype);

        $matches = Listing::query()
            ->with([
                'propertyType',
                'propertySubtype',
                'district.division',
                'area.district.division',
                'division',
                'images',
                'features',
                'stats',
                'user.profile',
            ])
            ->published()
            ->where('slug', $decodedSlug)
            ->whereHas('district', fn ($q) => $q->where('slug', $decodedDistrict))
            ->whereHas('area', fn ($q) => $q->where('slug', $decodedArea))
            ->whereHas('propertyType', fn ($q) => $q->where('slug', $decodedType))
            ->whereHas('propertySubtype', fn ($q) => $q->where('slug', $decodedSubtype))
            ->limit(2)
            ->get();

        if ($matches->count() === 1) {
            return $matches->first();
        }

        if ($matches->count() > 1) {
            Log::warning('Ambiguous legacy listing URL; refusing to redirect.', [
                'path' => $requestedPath,
                'matched_ids' => $matches->pluck('id')->all(),
            ]);
        }

        return null;
    }
}
