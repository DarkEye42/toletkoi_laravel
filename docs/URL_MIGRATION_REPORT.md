# ToLetKoi — URL System Migration Report

Date: 2026-12-20
Environment: local development (MySQL, `utf8mb4` / `utf8mb4_general_ci`)

## 1. Migrations executed

| Migration | Batch | Result |
| --- | --- | --- |
| `2026_12_20_000010_create_listing_url_aliases_table` | 6 | Ran |
| `2026_12_20_000011_add_or_update_listing_slug_index` | 6 | Ran |

No destructive operation was run (`migrate:fresh`, `db:wipe` etc. were not used).

### 1.1 Slug index change

Before:

```
listings_slug_unique | column=slug | non_unique=0
```

After:

```
listings_slug_index  | column=slug | non_unique=1
```

Only the single-column unique index on `listings.slug` was dropped; the column and every
other index (including unrelated unique indexes on other tables/columns) are untouched.
`down()` restores the normal index removal and recreates `listings_slug_unique` (rollback
is strict: it fails if duplicate slugs exist and must be resolved manually first).

### 1.2 New table

`listing_url_aliases`:

- `id` bigint PK
- `listing_id` FK → `listings.id` (cascade on delete), indexed
- `path` varchar(512)
- `path_hash` char(64) UNIQUE (SHA-256 of the normalized path)
- `created_at`, `updated_at`

## 2. Legacy URL backfill

Command: `php artisan listings:backfill-url-aliases`

Actual run result:

```
Backfilled aliases: 30 created, 0 already present, 0 skipped (current canonical), 0 ambiguous, 0 unresolvable.
```

Re-run (idempotency check, dry-run):

```
[dry-run] aliases: 0 created, 30 already present, 0 skipped (current canonical), 0 ambiguous, 0 unresolvable.
```

- 30 published/seed listings → 30 legacy `/listing/{district}/{area}/{propertyType}/{propertySubtype}/{slug}`
  paths stored in `listing_url_aliases`, all distinct `path_hash`.
- Backfill is two-pass: pass 1 collects legacy paths and flags paths shared by more than
  one listing; pass 2 stores only unambiguous paths in chunks of 200 inside transactions.
  Ambiguous paths are reported and never stored.
- `--dry-run` reports without writing.

## 3. Verified behaviour on the dev database

Using the real HTTP kernel against the dev DB:

| Request | Result |
| --- | --- |
| `GET /listing/dhaka-district/badda/apartment/<slug>/<id>` (canonical) | **200** |
| `GET /listing/dhaka-district/badda/x/wrong-title/<id>` (wrong slug) | **301** → canonical URL |
| `GET /listing/dhaka-district/badda/apartment/2-bhk-apartment/demo-family-badda-2br` (legacy) | **301** → canonical URL |
| `GET /sitemap.xml` | **200**, only canonical listing URLs, no alias paths |

## 4. Automated tests

`php artisan test` (full suite): **516 passed, 0 failed**.

New test files:

- `tests/Unit/UnicodeSluggerTest.php`
- `tests/Unit/ListingUrlGeneratorTest.php`
- `tests/Feature/ListingCanonicalUrlTest.php`
- `tests/Feature/ListingLegacyRedirectTest.php`
- `tests/Feature/ListingDuplicateSlugTest.php`
- `tests/Feature/ListingUrlAliasTest.php`
- `tests/Concerns/CreatesListingUrlFixtures.php` (shared fixtures)

Updated existing tests to the new URL contract:

- `tests/Feature/PublicPagesTest.php` (listing detail URL now uses `{slug}/{id}`)
- `tests/Feature/FunnelEventTest.php` (uses `$listing->getUrl()`)

Coverage highlights (mapped to the acceptance criteria):

| Criterion | Test(s) |
| --- | --- |
| English / Bengali / mixed slugs, combining marks, numerals | `UnicodeSluggerTest` |
| Duplicate slugs (same title, same/different district, Bengali, explicit) | `ListingDuplicateSlugTest` |
| ID-based identification, wrong slug/location/category → 301 | `ListingCanonicalUrlTest` |
| Legacy URL, backfilled alias, percent-encoded Bengali, numeric legacy slug, ambiguity, unpublished | `ListingLegacyRedirectTest` |
| Title/location/category/slug change → alias + 301, custom slug preserved, no chains, no reassignment | `ListingUrlAliasTest` |
| Canonical tag / OG URL single & correct, query params ignored | `ListingCanonicalUrlTest` |
| Breadcrumbs & BreadcrumbList | `ListingCanonicalUrlTest` |
| Sitemap canonical only, excludes unpublished/aliases | `ListingCanonicalUrlTest` |
| 404 for invalid ID / unpublished / expired / deleted | `ListingCanonicalUrlTest` |
| No redirect loop | `ListingCanonicalUrlTest::test_canonical_url_never_redirects_to_itself` |

## 5. Rollback

- `php artisan migrate:rollback --step=2` drops `listing_url_aliases` and restores
  `listings_slug_unique` (requires no duplicate slugs in the table).
- Code rollback is independent of data: aliases are additive data and can be dropped
  without touching listings.

## 6. Notes / limitations

- `{category}` is the listing's `property_types.slug` (the real stored category). The
  design example used `family`, which is a search-chip filter in
  `SearchService::applyCategoryFilters()`, not a stored category; no data was invented.
- The legacy route name `listings.show` could not coexist with `listing.resolve` on the
  same URI (Laravel keys routes by method+URI), so the canonical route name is
  `listing.resolve` and all callers use it. No application code still referenced
  `listings.show`.
- Production canonical host/scheme follow `APP_URL` and the existing trusted-proxy
  handling (`AppServiceProvider` / `ForceTunnelRoot`); local verification used
  `http://127.0.0.1:8000`.
- Frontend asset build (`npm run build`) was not re-run because no CSS/JS source was
  changed (only Blade/views and PHP).
