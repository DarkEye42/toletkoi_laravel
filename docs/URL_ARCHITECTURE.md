# ToLetKoi — Public Listing URL Architecture

## 1. Canonical URL format

```
/listing/{district}/{area}/{category}/{slug}/{post_id}
```

Example:

```
https://toletkoi.com/listing/dhaka-district/badda/family/quiet-2-bedroom-family-home-in-badda/20
```

| Segment | Source | Example |
| --- | --- | --- |
| `district` | `districts.slug` | `dhaka-district` |
| `area` | `areas.slug` | `badda` |
| `category` | `property_types.slug` (the canonical category value; the existing hierarchy is PropertyType → PropertySubtype, subcategory is not part of the URL) | `family` |
| `slug` | Unicode slug generated from the listing title (not unique) | `quiet-2-bedroom-family-home-in-badda` |
| `post_id` | `listings.id` — the authoritative identifier | `20` |

Exactly five dynamic segments after `/listing/`. No subcategory segment.

## 2. Components

| File | Responsibility |
| --- | --- |
| `app/Services/Seo/UnicodeSlugger.php` | Unicode-aware slugger (English, Bengali, mixed, Bengali numerals, combining marks). NFC when `ext-intl` is present, no transliteration, invalid UTF-8 throws. |
| `app/Services/ListingUrlGenerator.php` | Single source of truth: `for()`, `pathFor()`, `isCanonical()`, `paramsFor()`, `slugFor()`, `legacyPathFor()`, `normalizePath()`, `rememberAlias()`. No DB writes during URL generation. |
| `app/Models/Listing.php` | `getUrl()` / `getUrlParams()` / `getUrlPath()` / `isCurrentUrl()` delegate to the generator. Captures the pre-save canonical path so the observer can store an alias. `urlAliases()` relation. |
| `app/Observers/ListingObserver.php` | Registered via `#[ObservedBy]` on `Listing`. Slug generation on create; auto-regeneration on title change (unless the slug is manually customised); alias creation when the canonical URL changes. |
| `app/Models/ListingUrlAlias.php` | Historical path record: `listing_id`, `path`, `path_hash` (SHA-256, unique), timestamps. |
| `app/Http/Controllers/ListingUrlResolverController.php` | Deterministic resolver for the one `listing.resolve` route. |
| `app/Http/Controllers/ListingController.php` | `show()` delegates to the resolver; `render()` renders the detail page for the resolved listing. |
| `app/Console/Commands/BackfillListingUrlAliases.php` | `php artisan listings:backfill-url-aliases [--dry-run]` — chunked, transactional, idempotent legacy backfill. |

## 3. Routing and resolution

```php
Route::get('/listing/{district}/{area}/{category}/{slug}/{post_id}',
    ListingUrlResolverController::class)->name('listing.resolve');
```

No numeric-only constraint on `{post_id}` — legacy URLs must reach the same route.
The controller resolves in this fixed order:

1. **Step A — exact alias match.** Normalized request path → `path_hash` lookup. Covers
   legacy URLs and every historical URL, including ones whose final segment is numeric.
   Missing/unpublished/deleted listings → 404.
2. **Step B — numeric final segment (new format).** Load listing by primary key with
   eager-loaded relations; 404 if missing or not `isPublished()`. Compare the normalized
   request path with `ListingUrlGenerator::pathFor()`:
   - equal → **200** (render);
   - different (wrong slug, district, area or category) → **301** to the canonical URL.
   A conservative heuristic (`looksLikeLegacyPath`) prevents an un-aliased legacy URL whose
   old slug happens to be numeric from being misread as a post ID.
3. **Step C — non-numeric final segment (legacy format).**
   `/listing/{district}/{area}/{propertyType}/{propertySubtype}/{old_slug}` — matches the
   complete legacy structure against published listings. Exactly one match → **301** to
   the canonical URL. Zero or multiple matches → **404** (ambiguity is logged, never
   redirected arbitrarily).

All redirects are HTTP **301**. Aliases never point at other aliases: the alias resolver
always derives the destination from the listing record, so redirect chains cannot form.

## 4. Slug lifecycle

- **Create**: slug is generated from the title (`UnicodeSlugger::slugify`). Empty /
  punctuation-only title → `listing-{id}` fallback (persisted after insert).
- **Title change**: slug regenerated automatically only when the existing slug still
  equals `slugify(previous title)` — i.e. it is auto-managed. A manually customised slug
  (e.g. supplied explicitly) is preserved.
- **Unrelated saves**: slug untouched.
- **Duplicates**: allowed. No numeric/random suffix is ever appended; the DB ID
  identifies the resource.

## 5. Alias lifecycle

Whenever the canonical URL changes (slug, district, area or category):

1. `Listing::save()` captures the path built from the **original** attribute values
   before the update.
2. `ListingObserver::updated()` stores it via `ListingUrlGenerator::rememberAlias()`.
3. `rememberAlias()` normalizes the path (strips host/query, decodes percent-encoding,
   NFC-normalises, collapses slashes), skips the current canonical path, never reassigns
   an existing path to another listing, and stores `path` + SHA-256 `path_hash`.

The alias table stores only historical paths; each redirect goes directly to the listing's
current canonical URL.

## 6. Database

- `listings.slug`: global unique index `listings_slug_unique` dropped, replaced with a
  normal index `listings_slug_index` (migration `2026_12_20_000011_add_or_update_listing_slug_index`).
  Reversible; the unique index is recreated on `down()`.
- `listing_url_aliases` (migration `2026_12_20_000010_create_listing_url_aliases_table`):
  `id`, `listing_id` FK → `listings.id` (cascade), `path` (512), `path_hash` char(64)
  unique, `listing_id` index, timestamps.
- Charset: `utf8mb4` — Bengali Unicode stored and indexed natively.

## 7. SEO

- **Canonical tag**: `layouts/app.blade.php` renders exactly one
  `<link rel="canonical" href="{{ $resolvedCanonical }}">`; listing pages pass the
  generator's URL via `$canonicalUrl`. Query strings/tracking parameters are never part
  of the canonical or `og:url`.
- **Open Graph**: `og:url` = canonical URL; listing pages set `og:type=article`,
  `og:title`, `og:description`, `og:image`.
- **Breadcrumbs**: `Home > Properties > {Division? District} > Area > Property type > Title`
  using the existing `district.show`, `area.show`, `property-type.show` routes.
- **Structured data**: `BreadcrumbList` + `Product`/`Offer` JSON-LD in
  `listings/show.blade.php`, built only from verified listing fields.
- **Sitemap** (`/sitemap.xml`): only `published()` listings, chunked (500), eager-loaded
  `ListingUrlGenerator::RELATIONS`, emits only the current canonical URL
  (`ListingUrlGenerator::for()`), with `lastmod` from `updated_at`. Aliases and
  redirecting URLs are never emitted.

## 8. Performance

- `ListingUrlGenerator::RELATIONS` (`district`, `area`, `propertyType`) are eager-loaded
  by `SearchService` (featured/recent/related/by-region), the resolver and the sitemap.
- `segment()` trusts a loaded relation only when it matches the listing's current foreign
  key (avoids stale relations after an in-memory update) and otherwise queries only that
  one relation.
- URL generation performs no writes.

## 9. Backward compatibility

- `$listing->getUrl()` and `$listing->getUrlParams()` preserved (delegate to the generator).
- `route('listing.resolve', ...)` is the only public listing route name; the old
  `listings.show` route name was replaced (it shared the same URI and can coexist only
  by overwrite).
- Old `/listing/{district}/{area}/{type}/{subtype}/{slug}` URLs redirect 301 via legacy
  resolution or a backfilled alias.
- `/listings`, `/search`, `/user/*`, `/admin/*`, `/jobs/*`, auth and API endpoints are
  unchanged. The AJAX search API (`/api/search`) keeps its fields; `url` now comes from
  the generator.

## 10. Verification

- `php artisan migrate` — applies both new migrations.
- `php artisan listings:backfill-url-aliases` (optionally `--dry-run`).
- `php artisan test` — 516 tests pass, including the new
  `UnicodeSluggerTest`, `ListingUrlGeneratorTest`, `ListingCanonicalUrlTest`,
  `ListingLegacyRedirectTest`, `ListingDuplicateSlugTest`, `ListingUrlAliasTest`.
