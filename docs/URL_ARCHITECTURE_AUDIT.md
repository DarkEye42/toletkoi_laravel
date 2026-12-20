# ToLetKoi — URL Architecture Audit (Pre-Redesign)

Date: 2026-12-20
Scope: Public property listing URLs, slug generation, listing resource resolution, canonical SEO metadata, sitemap.

## 1. Existing implementation overview

Before this redesign, ToLetKoi had **no** centralized listing URL service. Listing URLs were produced in
three different places, each with its own logic:

1. `App\Models\Listing::getUrl()` (route helper call with a `getUrlParams()` array).
2. `ListingService::generateUniqueSlug()` (ASCII-only slug generation with a uniqueness loop).
3. Blade components calling `$listing->getUrl()` directly, the sitemap route calling
   `$listing->getUrl()`, notifications calling `$listing->getUrl()` and `SearchController::apiSearch()`
   returning `url => $listing->getUrl()`.

### 1.1 Existing route

`routes/web.php:86`

```php
Route::get('/listing/{district:slug}/{area:slug}/{propertyType:slug}/{propertySubtype:slug}/{listing:slug}',
    [ListingController::class, 'show'])->name('listings.show');
```

The final segment is bound to `listings.slug` via implicit model binding (`Listing $listing`), i.e.
the listing is resolved **by slug**, not by primary key.

### 1.2 Existing URL parameters (model)

`app/Models/Listing.php:259-285`

```php
public function getUrlParams(): ?array
{
    if (! $this->district || ! $this->area || ! $this->propertyType || ! $this->propertySubtype) {
        return null;
    }
    return [
        'district'         => $this->district->slug,
        'area'             => $this->area->slug,
        'propertyType'     => $this->propertyType->slug,
        'propertySubtype'  => $this->propertySubtype->slug,
        'listing'          => $this->slug,
    ];
}

public function getUrl(): string
{
    $params = $this->getUrlParams();
    return $params ? route('listings.show', $params) : route('listings.index');
}
```

### 1.3 Existing controller resolution

`app/Http/Controllers/ListingController.php:48-76` — `show(District $district, $area, $propertyType,
$propertySubtype, Listing $listing)`:

- Resolves `Listing` by `slug` (implicit binding).
- Rejects with 404 if the relation slugs do not match the URL segments.
- Does not redirect stale/incorrect URLs — simply aborts.

### 1.4 Existing slug generation

`app/Services/ListingService.php:507-519`

```php
protected function generateUniqueSlug(string $title): string
{
    $slug = Str::slug($title);
    $original = $slug;
    $count = 1;
    while (Listing::withoutGlobalScopes()->where('slug', $slug)->exists()) {
        $slug = $original.'-'.$count;
        $count++;
    }
    return $slug;
}
```

- Called only from `buildAttributes()` when `$isCreate === true` (`ListingService.php:152-156`).
- Slug is **never regenerated** when the title changes (`updateListing()` does not touch `slug`).
- `Str::slug()` uses ASCII transliteration (`voku/portable-ascii`), which strips Bengali
  characters entirely and collapses Bengali-only titles to an empty string.

### 1.5 Existing database constraint

`database/migrations/2026_09_15_000004_create_marketplace_tables.php:56`

```php
$table->string('slug')->unique();
```

MySQL index (verified with `SHOW INDEX FROM listings`):
`listings_slug_unique` on `listings.slug`, `non_unique = 0`.
Column: `varchar(255)` with `utf8mb4_unicode_ci`, table charset `utf8mb4` / `utf8mb4_general_ci`.

Because of this unique index, `ListingService::generateUniqueSlug()` is forced to add `-1`, `-2`, …
suffixes to duplicate titles.

### 1.6 Other URL call sites (all through `getUrl()` unless noted)

| Call site | Usage |
| --- | --- |
| `resources/views/components/listings/card.blade.php:12` | `$url = $listing->getUrl()` |
| `resources/views/listings/show.blade.php:369` | KoiFind notice `getUrl()` (KoifindRequest, not Listing) |
| `resources/views/dashboard/index.blade.php:186` | listing link |
| `resources/views/dashboard/search-history/index.blade.php:28` | listing link |
| `resources/views/dashboard/messages/*.blade.php` | listing link |
| `resources/views/dashboard/compare/index.blade.php:53` | listing link |
| `resources/views/dashboard/inquiries/index.blade.php:45` | listing link |
| `resources/views/dashboard/rental/index.blade.php:19` | listing link |
| `resources/views/dashboard/listings/*.blade.php` | “View Public Page” |
| `resources/views/dashboard/koifind/show.blade.php:193` | listing link |
| `resources/views/jobs/show.blade.php:185` | listing link |
| `resources/views/admin/listings/show.blade.php:56` | “View public page” |
| `app/Notifications/ListingApprovedNotification.php` / `NewInquiryNotification.php` | action URL |
| `app/Http/Controllers/SearchController.php:83` | API `url` field |
| `routes/web.php:137-160` (sitemap) | `<loc>` for `Listing::published()` |

### 1.7 SEO metadata (before)

`resources/views/layouts/app.blade.php:20,25`

```blade
<meta property="og:url" content="{{ url()->current() }}">
<link rel="canonical" href="{{ url()->current() }}">
```

- Canonical/OG use the **current request URL** — so any non-canonical variant
  (wrong slug, tracking `?utm`, uppercase, etc.) self-canonicalises.
- `listings/show.blade.php` overrides `@section('structured_data')` with a `Product` JSON-LD block;
  the base layout also outputs an `Organization` + `WebSite` graph. No `BreadcrumbList`.
- Breadcrumb is `Home > Properties > Area > Title` (no district/category levels).

## 2. Defects discovered

1. **ASCII-only slugs / Bengali discarded.** `Str::slug('বাড্ডায় ২ বেডরুমের ফ্যামিলি বাসা')` returns
   an empty string (or only digits). Bengali listings shared an empty/numeric slug and collided.
2. **Duplicate slugs impossible.** `listings_slug_unique` + the `-1`/`-2` uniqueness loop force
   mutated slugs; two listings with the same title cannot share a slug.
3. **Resource identified by slug, not ID.** `ListingController::show()` binds `{listing:slug}`.
   Because of (1) and (2) a slug is not a reliable key.
4. **No canonical redirects.** Incorrect slug / location / category variants return 404 instead of
   redirecting to the canonical URL. No legacy URL history exists — URLs lost on title/location
   changes are simply 404.
5. **Slug not updated on title change.** `ListingService::updateListing()` never regenerates the
   slug, so the URL drifts from the listing title (or stays empty/`-1`).
6. **No centralized generator.** URL structure is duplicated between `Listing::getUrlParams()`,
   the route definition, tests, and the sitemap.
7. **N+1 risk in URL consumers.** `SearchService::getFeatured()` / `getRecent()` / `getRelated()` /
   `getByRegion()` eager-load `propertyType, division, district, area` but **not** `propertySubtype`.
   `Listing::getUrlParams()` falls back to lazy loads for `propertySubtype` → one query per card.
   (In practice `propertySubtype` is not in the new URL contract at all.)
8. **Canonical tag self-canonicalises every variant** (`url()->current()`), includes query strings
   and non-canonical paths.
9. **Sitemap loads all listings** with `Listing::published()->latest()->get()` without eager loading
   → N+1 for relationships, and no chunking.
10. **Sitemap URL built manually** inside the route closure (`$listing->getUrl()` → helper).
11. **No structured breadcrumb data** and a generic `Product` schema only.
12. **Fallback to `/listings`.** When a relation is missing `getUrl()` returns the browse page,
    creating duplicate "links" to the index instead of a safe canonical path.

## 3. Target architecture

Canonical URL: `/listing/{district}/{area}/{category}/{slug}/{post_id}`

- `{district}` = `districts.slug` (e.g. `dhaka-district`)
- `{area}` = `areas.slug` (e.g. `badda`)
- `{category}` = canonical category = `property_types.slug` — **inspection note:** the existing
  hierarchy is `PropertyType` (e.g. `apartment`, `house`, `room`) → `PropertySubtype`
  (e.g. `2-bhk-apartment`). The example category `family` is a *search chip*
  (`SearchService::applyCategoryFilters()` maps `family` → `property_type_id` in [apartment, house]),
  **not** a stored category. To avoid inventing data, the canonical `{category}` is the listing's
  actual `propertyType.slug`. The subcategory is intentionally dropped (five dynamic segments only).
- `{slug}` = `UnicodeSlugger` slug of the listing title (duplicates allowed).
- `{post_id}` = `listings.id` — authoritative.

`{base}` → `route('listing.resolve', [...])` → `ListingUrlResolverController`.

### 3.1 Resolver pipeline

1. **Exact alias lookup** by normalized path / SHA-256 `path_hash` (covers legacy URLs and any
   historical URL, **including** ones ending in digits) → 301 to current canonical.
2. **Numeric final segment** → load by primary key (`findOrFail`), enforce `isPublished()` (404),
   compare normalized request path with canonical path → 301 if different, 200 otherwise.
3. **Non-numeric final segment** → legacy reconstruction: match district/area/category(+subtype)/slug
   with the old structure; redirect only on a unique match, log & 404 on ambiguity, 404 on miss.

### 3.2 Alias system

New table `listing_url_aliases` (`listing_id`, `path`, `path_hash` unique, timestamps, FK).
Created on title / district / area / category / slug changes (observer), and backfilled from the
pre-redesign URL structure via `php artisan listings:backfill-url-aliases`.

### 3.3 Slug lifecycle

- Created with `UnicodeSlugger::slugify($title, fallback: 'listing-{id}')`.
- Regenerated automatically when the title changes (unless the slug was manually customised:
  slug set explicitly via `Listing::create(['slug' => ...])` or changed outside the title sync is
  treated as custom and preserved).
- On any canonical-URL change, the previous canonical **path** is stored as an alias (never the
  current one; a path is never moved to another listing).

### 3.4 Database changes

- Drop `listings_slug_unique` only; keep the column; add a non-unique `listings_slug_index`
  (reversible migration `add_or_update_listing_slug_index`).
- Create `listing_url_aliases` (reversible `create_listing_url_aliases_table`).
- No destructive operations; `utf8mb4` already in place.

## 4. Backward compatibility strategy

| Surface | Strategy |
| --- | --- |
| `$listing->getUrl()` | Preserved; delegates to `ListingUrlGenerator::for()` |
| `$listing->getUrlParams()` | Preserved; returns new-format params (or null) |
| Route name `listings.show` | Kept as an alias pointing to the resolver route |
| `ListingController::show()` | Kept but now delegates to the resolver logic (id-based) |
| Old `/listing/{district}/{area}/{type}/{subtype}/{slug}` URLs | 301 to canonical via legacy resolver + backfilled aliases |
| `/listings` index, `/user/*`, `/admin/*`, `/jobs/*`, auth | Untouched |
| API `SearchController::apiSearch` | `url` now comes from the generator; fields unchanged (mobile compatible) |
| Sitemap | Same `/sitemap.xml` route, now emits canonical URLs via the generator, chunked |
| Existing tests calling old-style URLs | Now assert 301 → canonical (updated); new tests cover canonical 200 |

## 5. Migration risks

- **Legacy slug ambiguity**: pre-redesign slugs came from `Str::slug()` (ASCII transliterated) which
  could collide after `-1`/`-2` suffixing; legacy paths are unique per `(district, area, type, subtype, slug)`.
  The backfill resolves duplicates explicitly and reports them.
- **Listing created without location/category** (legacy rows with null district/area/type): the
  generator falls back to `/listing/{id}` style `listing-fallback`? → No: `pathFor()` returns
  `/listings` fallback only when a listing has no resolvable key path; such rows are logged and
  skipped in sitemap. (Verified none exist in the dev dataset.)
- **URL encoding**: Bengali slugs are emitted as UTF-8 in `<loc>` canonical and route params
  (Laravel `route()` percent-encodes them); alias paths normalise percent-encoding before hashing.
- **Production HTTPS**: canonical URLs use `route()` so they follow `APP_URL` / trusted-proxy
  scheme forcing (`AppServiceProvider`), emitting `https://toletkoi.com` in production.
