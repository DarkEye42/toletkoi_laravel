# MASTER ENGINEERING TASK
# ToLetKoi — Complete SEO URL Architecture, Unicode Slug Engine, Listing URL Generator Refactoring & Canonical Redirect System

## ROLE

Act as a Principal Laravel Software Architect, Senior PHP Engineer, Database Architect, and Technical SEO Specialist.

You are responsible for auditing and redesigning the existing ToLetKoi Laravel application's entire URL architecture.

This is an implementation task, not a tutorial or code-generation exercise.

You must inspect the real codebase, analyze existing implementations, rewrite the required source code, update dependent modules, execute migrations safely, and verify the complete solution.

Do not simply provide proposed code. Implement the changes directly in the existing project.

---

# 1. PROJECT ENVIRONMENT

Project directory:

`C:\Antigravity_New_Apps\toletkoi_laravel`

Framework:
- Laravel 12
- PHP 8.2+
- MySQL
- Blade
- Tailwind CSS
- Vite

Production domain:

`https://toletkoi.com`

Local development:

`http://127.0.0.1:8000`

Platform:

ToLetKoi is a Bangladesh-focused property rental and real estate platform.

The platform supports property listings, districts, areas, categories, subcategories, landlords, tenants, property searches, saved listings, recommendations, and administrative listing management.

Inspect the actual implementation before assuming model names, relationship names, database columns, or route names.

---

# 2. PRIMARY OBJECTIVE

Redesign the complete public property listing URL system.

The new system must provide:

1. SEO-friendly descriptive URLs.
2. Automatic English and Bengali slug generation.
3. Unicode-aware PHP slug handling.
4. Duplicate slug support.
5. Database-ID-based resource identification.
6. One centralized Listing URL Generator.
7. Automatic canonical URL generation.
8. Permanent HTTP 301 redirects.
9. Legacy URL compatibility.
10. URL history and alias management where required.
11. Correct canonical SEO metadata.
12. Consistent URL generation throughout the project.
13. Flutter/API compatibility.
14. Production-ready automated testing.

The complete implementation must use existing Laravel and PHP capabilities without introducing unnecessary Composer or NPM dependencies.

---

# 3. TARGET CANONICAL URL ARCHITECTURE

The new canonical property listing URL must follow exactly:

`/listing/{district}/{area}/{category}/{slug}/{post_id}`

Example:

`https://toletkoi.com/listing/dhaka-district/badda/family/quiet-2-bedroom-family-home-in-badda/20`

Breakdown:

| Segment | Purpose | Example |
|---|---|---|
| listing | Public module | listing |
| district | District SEO slug | dhaka-district |
| area | Area SEO slug | badda |
| category | Canonical category slug | family |
| slug | Automatically generated title slug | quiet-2-bedroom-family-home-in-badda |
| post_id | Actual database primary key | 20 |

The new structure must contain exactly five dynamic segments after `/listing/`.

Do not include an extra subcategory segment.

Inspect the existing category hierarchy and determine which existing category relationship should provide the canonical `{category}` value.

Do not modify business relationships to artificially match the example.

## Existing URL Example

`/listing/dhaka-district/badda/apartment/2-bhk-apartment/demo-family-badda-2br`

## Target URL Example

`/listing/dhaka-district/badda/family/quiet-2-bedroom-family-home-in-badda/20`

The database ID must be the authoritative identifier.

The human-readable slug is descriptive metadata, not the unique resource key.

---

# 4. PHASE ONE — COMPLETE EXISTING CODEBASE AUDIT

Before changing anything, inspect the entire current URL implementation.

## 4.1 Locate the Existing Listing URL Generator

Search the complete project for:

- `ListingUrlGenerator`
- `getUrl()`
- `getListingUrl()`
- `canonicalUrl()`
- `getCanonicalUrl()`
- `Str::slug()`
- `slug`
- Listing route names.
- Listing detail controllers.
- Listing URL helpers.
- Any custom URL service or trait.

Inspect files under:

- `app/Services/`
- `app/Models/`
- `app/Http/Controllers/`
- `app/Observers/`
- `app/Providers/`
- `routes/`
- `resources/views/`
- `database/migrations/`
- `database/seeders/`
- `tests/`

Also inspect all usages of listing URLs in Blade templates, APIs, notifications, jobs, and JavaScript.

## 4.2 Existing ListingUrlGenerator Code Analysis

Locate the actual existing implementation and analyze it line by line.

Do not assume that its filename, namespace, or architecture matches any suggested structure.

Produce a code audit covering:

1. Existing public methods.
2. Existing constructor dependencies.
3. Existing database queries.
4. Current route generation logic.
5. Current slug generation algorithm.
6. Existing duplicate slug behaviour.
7. Existing Unicode/Bengali handling.
8. Existing district and area relationship resolution.
9. Existing category and subcategory handling.
10. Existing URL caching.
11. Existing N+1 query risks.
12. Existing `getUrl()` integration.
13. Existing canonical URL logic.
14. Existing backward compatibility behaviour.
15. Existing security and visibility validation.

Identify every architectural or implementation defect.

Pay special attention to:

- Slugs generated using ASCII-only transliteration.
- Bengali characters being discarded.
- Duplicate slugs causing incorrect Listing resolution.
- URLs generated differently across components.
- Controllers identifying listings by slug instead of ID.
- Missing or incorrect relationship segments.
- Dynamic URLs being manually concatenated.
- Incorrect absolute URL or HTTPS generation.
- Missing canonical redirects.
- Old URLs losing their original Listing references.

Create:

`docs/URL_ARCHITECTURE_AUDIT.md`

Include:

- Existing implementation overview.
- Relevant file paths.
- Existing method signatures.
- Problems discovered.
- Proposed replacements.
- Migration risks.
- Backward compatibility strategy.

Do not stop after writing this document. Continue implementing the solution.

---

# 5. PHASE TWO — UNICODE-AWARE SLUG GENERATION ENGINE

Create a dedicated reusable service.

Suggested file:

`app/Services/Seo/UnicodeSlugger.php`

The service must support:

- English.
- Bengali.
- Mixed Bengali and English.
- Bengali numerals.
- English numerals.
- Unicode letters.
- Unicode combining marks.
- Punctuation normalization.
- Whitespace normalization.

Do not use Laravel's default `Str::slug()` as the only Bengali slugging implementation.

Do not transliterate Bengali text into English.

Preserve the original language in the URL.

## 5.1 Reference Implementation

Use the following code as the baseline implementation contract. Refine it if necessary, but preserve its Unicode behaviour.

```php
<?php

declare(strict_types=1);

namespace App\Services\Seo;

use InvalidArgumentException;
use RuntimeException;
use Normalizer;

final class UnicodeSlugger
{
    public function slugify(
        string $value,
        string $fallback = 'listing'
    ): string {
        if (!mb_check_encoding($value, 'UTF-8')) {
            throw new InvalidArgumentException(
                'The supplied value is not valid UTF-8.'
            );
        }

        $value = trim($value);

        if (class_exists(Normalizer::class)) {
            $normalized = Normalizer::normalize(
                $value,
                Normalizer::FORM_C
            );

            if ($normalized === false) {
                throw new RuntimeException(
                    'Unicode normalization failed.'
                );
            }

            $value = $normalized;
        }

        $value = mb_strtolower($value, 'UTF-8');

        $slug = preg_replace(
            '/[^\p{L}\p{N}\p{M}]+/u',
            '-',
            $value
        );

        if ($slug === null) {
            throw new RuntimeException(
                'Unicode slug generation failed.'
            );
        }

        $slug = preg_replace('/-+/u', '-', $slug);

        if ($slug === null) {
            throw new RuntimeException(
                'Slug separator normalization failed.'
            );
        }

        $slug = trim($slug, '-');

        if ($slug === '') {
            return $fallback;
        }

        return $slug;
    }
}
```

IMPORTANT:

The reference code must be integrated with the actual project architecture.

Inspect PHP extensions and production configuration.

- `mbstring` must be available.
- Prefer PHP `intl` for NFC normalization.
- If `intl` is unavailable, preserve Unicode without destroying Bengali glyphs.
- Do not introduce a Composer dependency solely to normalize text.
- Do not silently convert invalid UTF-8 into corrupted strings.

## 5.2 Expected Slug Output

| Input Title | Expected Slug |
|---|---|
| Quiet 2 Bedroom Family Home in Badda | `quiet-2-bedroom-family-home-in-badda` |
| বাড্ডায় ২ বেডরুমের ফ্যামিলি বাসা | `বাড্ডায়-২-বেডরুমের-ফ্যামিলি-বাসা` |
| 2 Bedroom Apartment - মিরপুর | `2-bedroom-apartment-মিরপুর` |
| Apartment for Rent in Dhaka | `apartment-for-rent-in-dhaka` |
| মিরপুরে সুন্দর একটি ফ্ল্যাট ভাড়া হবে | `মিরপুরে-সুন্দর-একটি-ফ্ল্যাট-ভাড়া-হবে` |

Additional rules:

1. Generate the slug automatically from the listing title.
2. Generate it when a new Listing is created.
3. Do not regenerate the slug on unrelated saves.
4. When an automatically managed title changes, generate the new slug and preserve the previous canonical URL as an alias.
5. Support manually customized slugs if the existing application already supports them.
6. Do not overwrite custom slugs unexpectedly.
7. Never return an empty slug.
8. For empty or punctuation-only titles, use an ID-based fallback, such as `listing-20`.
9. Preserve the exact language of the source title.
10. Do not add random numbers merely to achieve slug uniqueness.

---

# 6. PHASE THREE — DUPLICATE SLUG ARCHITECTURE

This is a critical architectural requirement.

## 6.1 Duplicate Slugs Must Be Allowed

Two different listings can have identical titles.

Example:

Listing ID 20:

Title:

`2 Bedroom Family Home in Badda`

Slug:

`2-bedroom-family-home-in-badda`

Listing ID 35:

Title:

`2 Bedroom Family Home in Badda`

Slug:

`2-bedroom-family-home-in-badda`

Both records must be allowed.

Their URLs will be:

`/listing/dhaka-district/badda/family/2-bedroom-family-home-in-badda/20`

`/listing/dhaka-district/badda/family/2-bedroom-family-home-in-badda/35`

These must open two different records.

## 6.2 Database Requirements

Inspect the listing slug column and all associated indexes.

If an existing global UNIQUE constraint prevents duplicate slugs:

1. Identify its exact index name.
2. Confirm its actual scope.
3. Create a reversible migration.
4. Remove only the inappropriate slug uniqueness constraint.
5. Preserve the slug column.
6. Add a normal non-unique index if necessary.

Do not remove unrelated unique indexes.

Do not create an unnecessary unique constraint on:

- Title.
- Slug.
- District + Area + Slug.
- Category + Slug.

The primary database ID remains unique.

If a composite unique index exists, determine whether it is genuinely required by another business rule before changing it.

## 6.3 Slug Generation Must Not Depend on Database Uniqueness

Remove any existing logic that automatically produces:

- `listing-name-2`
- `listing-name-3`
- Random UUID suffixes.
- Random numeric suffixes.

Do not implement slug uniqueness loops.

Duplicate titles and duplicate slugs are legitimate.

The Listing ID solves resource identification.

## 6.4 Required Tests

Verify:

- Same title, different IDs.
- Same slug, different listings.
- Same slug, same district.
- Same slug, different districts.
- Bengali duplicate slugs.
- Creating a new listing with an existing slug.
- Updating one listing without modifying the other listing.

---

# 7. PHASE FOUR — REWRITE THE CENTRALIZED LISTING URL GENERATOR

This is the most important refactoring task.

Locate the current Listing URL Generator and rewrite it based on the actual code audit.

Suggested architecture:

`app/Services/ListingUrlGenerator.php`

Do not create a duplicate generator if one already exists. Refactor the original implementation and preserve existing public interfaces.

## 7.1 Required Responsibilities

The centralized service must:

1. Generate the canonical listing URL.
2. Resolve the correct district slug.
3. Resolve the correct area slug.
4. Resolve the canonical category slug.
5. Use the automatically generated listing slug.
6. Append the actual Listing primary key.
7. Generate a valid absolute URL.
8. Handle missing relationships safely.
9. Avoid manual URL concatenation.
10. Support Bengali Unicode route parameters.
11. Work in Blade templates.
12. Work in controllers.
13. Work in API Resources.
14. Work in background jobs and notifications.
15. Work in XML sitemaps.
16. Preserve legacy public methods.

## 7.2 Required Public Method Contract

Adapt the existing service to provide equivalent methods:

```php
public function for(Listing $listing): string;

public function pathFor(Listing $listing): string;

public function isCanonical(
    Listing $listing,
    string $requestedPath
): bool;
```

These method signatures are the required interface contract.

Use the actual project Listing model namespace and relationship names.

Do not assume the model is named `Listing` without verifying it.

## 7.3 URL Generation Logic

The generated canonical URL must conceptually follow:

```php
route('listing.resolve', [
    'district' => $districtSlug,
    'area' => $areaSlug,
    'category' => $categorySlug,
    'slug' => $listingSlug,
    'post_id' => $listing->getKey(),
]);
```

Use the actual route name after implementing the new route.

The URL Generator must not:

- Query the listing using only its slug.
- Require globally unique slugs.
- Generate random suffixes.
- Hardcode local or production domains.
- Use manually concatenated URL strings.
- Introduce external URL-generation dependencies.

## 7.4 Backward Compatibility

If the existing Listing Model exposes:

```php
$listing->getUrl()
```

Preserve that method.

Refactor it to delegate to the centralized service.

Conceptually:

```php
public function getUrl(): string
{
    return app(\App\Services\ListingUrlGenerator::class)
        ->for($this);
}
```

Adapt this method to the actual model and namespace.

Do not break existing components that call `getUrl()`.

Audit all existing methods that generate listing URLs and make them use the same centralized implementation.

## 7.5 Performance Requirements

Avoid N+1 queries.

Inspect how listing collections are retrieved.

Eager-load all required relationships in list queries where appropriate.

`loadMissing()` may be used carefully, but do not hide an N+1 problem by loading relationships individually for every listing.

The URL Generator should ideally perform no unnecessary database writes.

Keep slug persistence in the appropriate listing creation/update lifecycle.

---

# 8. PHASE FIVE — DATABASE-ID-BASED LISTING IDENTIFICATION

The final URL segment must be the actual database primary key.

Example:

`/listing/dhaka-district/badda/family/quiet-2-bedroom-family-home-in-badda/20`

Listing ID 20 must resolve to Listing ID 20 regardless of the title slug.

## 8.1 Resource Resolution Rules

When a new-format URL is requested:

1. Validate the final segment as a numeric ID.
2. Retrieve the Listing by its actual primary key.
3. Eager-load required relationships.
4. Apply existing publication and visibility rules.
5. Generate the current canonical URL.
6. Compare the requested URL with the canonical URL.
7. Redirect if the URL is not canonical.
8. Render the listing only when the requested URL is canonical.

Conceptual lookup:

```php
$listing = Listing::query()
    ->with([
        // Use the actual required project relationships.
    ])
    ->findOrFail($postId);
```

Replace the example relationships with the actual model relationship names.

Do not resolve new canonical URLs by querying only the slug.

Do not assume that a slug identifies a single record.

## 8.2 Incorrect Slug Example

Requested:

`/listing/dhaka-district/badda/family/wrong-title/20`

Database Listing ID:

`20`

Actual canonical URL:

`/listing/dhaka-district/badda/family/quiet-2-bedroom-family-home-in-badda/20`

Expected response:

`301 Moved Permanently`

Location:

`https://toletkoi.com/listing/dhaka-district/badda/family/quiet-2-bedroom-family-home-in-badda/20`

## 8.3 Incorrect Location or Category Example

Requested:

`/listing/chattogram/agrabad/apartment/wrong-title/20`

If Listing ID 20 actually belongs to Dhaka/Badda/Family, redirect directly to Listing ID 20's current canonical URL.

Do not trust user-supplied district, area, category, or slug when identifying the record.

The database ID is authoritative.

Apply authorization and public-visibility rules before redirecting or rendering.

Never expose private, moderated, deleted, or unauthorized listings.

---

# 9. PHASE SIX — LEGACY URL RESOLVER AND PERMANENT 301 REDIRECT

This requires special attention because the old and new URL patterns have the same number of path segments.

Old pattern:

`/listing/{district}/{area}/{category}/{subcategory}/{old_slug}`

New pattern:

`/listing/{district}/{area}/{category}/{slug}/{post_id}`

Example old path:

`/listing/dhaka-district/badda/apartment/2-bhk-apartment/demo-family-badda-2br`

Example new path:

`/listing/dhaka-district/badda/family/quiet-2-bedroom-family-home-in-badda/20`

Both patterns contain five dynamic segments after `/listing/`.

Therefore, do not register two competing Laravel routes with identical URI patterns and expect deterministic matching.

## 9.1 Implement One Deterministic Resolver

Inspect existing routing and implement one route/resolver that handles both formats.

Suggested route contract:

```php
Route::get(
    '/listing/{district}/{area}/{category}/{slug}/{post_id}',
    ListingUrlResolverController::class
)
    ->name('listing.resolve');
```

Adapt namespaces and controller naming to the existing project.

The final parameter must remain capable of receiving a non-numeric legacy slug.

Do not apply a numeric-only route constraint that prevents legacy URL resolution.

Use the same route for generating new canonical URLs.

## 9.2 Resolver Decision Process

Implement a deterministic resolution strategy.

Recommended processing order:

### Step A: Resolve Known Legacy URL Aliases

Normalize the requested path consistently.

Look up an exact matching stored legacy URL alias.

If an alias exists:

- Retrieve its associated Listing by ID.
- Verify publication and visibility.
- Generate the latest canonical URL.
- Return a permanent 301 redirect.

This process must also support historical URLs whose final segment happens to be numeric.

### Step B: Resolve New Numeric-ID URLs

If the final route segment is a numeric ID:

- Retrieve the Listing by primary key.
- Return 404 if the record does not exist or cannot be publicly accessed.
- Generate its current canonical URL.
- Compare the full requested path with the canonical path.
- Return 301 for incorrect slug, district, area, or category segments.
- Return 200 for the correct canonical URL.

### Step C: Resolve Other Legacy URLs

If the last segment is not numeric:

- Try an exact legacy alias match.
- If necessary, use the complete legacy URL structure and the existing relationship data to resolve the old Listing.
- Never search using only a duplicated slug.
- Redirect only when exactly one valid Listing is identified.

If multiple listings match:

- Do not redirect arbitrarily.
- Log the ambiguity.
- Return an appropriate 404 unless an exact alias mapping resolves it.

If no Listing matches:

Return 404.

## 9.3 Prevent Redirect Loops and Chains

Ensure:

- Canonical URLs return 200.
- Incorrect historical URLs redirect directly to the current canonical URL.
- A historical URL does not redirect through another historical URL.
- An alias never points to another alias.
- Old URLs redirect directly to the actual current resource URL.
- Redirects do not change between 301 and 302 unnecessarily.

Use an explicit path-normalization comparison to prevent unnecessary self-redirects.

## 9.4 Implement Dynamic HTTP 301 Correctly

For dynamic listing redirects, use a Laravel redirect response equivalent to:

```php
return redirect()->to($canonicalUrl, 301);
```

Use the actual Laravel response API appropriate to the project.

Do not return a 302 for permanent listing URL replacements.

Do not create static redirect entries for every individual listing.

The resolver must derive the destination dynamically from the Listing record.

---

# 10. PHASE SEVEN — LISTING URL ALIAS AND HISTORY SYSTEM

Inspect the existing database and routing architecture first.

If reliable existing URL history is unavailable, implement a persistent alias system.

Suggested table:

`listing_url_aliases`

Recommended columns:

| Column | Purpose |
|---|---|
| id | Primary key |
| listing_id | Associated Listing primary key |
| path | Historical URL path |
| path_hash | SHA-256 hash of normalized path |
| created_at | Alias creation timestamp |
| updated_at | Last update timestamp |

Index requirements:

- Unique index on `path_hash`.
- Index on `listing_id`.
- Proper foreign key to the actual Listing table.

Use a migration consistent with the existing database architecture.

Store normalized paths consistently and test percent-encoded Bengali paths.

The alias table should preserve:

1. Existing pre-redesign listing URLs.
2. Previous canonical URLs.
3. URLs from title changes.
4. URLs from district changes.
5. URLs from area changes.
6. URLs from category changes.
7. Other permanently replaced listing paths.

## 10.1 Alias Creation

Whenever a listing's canonical URL changes:

1. Capture the previous canonical URL before changing relevant attributes.
2. Normalize the old path.
3. Generate its SHA-256 path hash.
4. Associate the old path with the Listing ID.
5. Save the alias.
6. Update the Listing's current slug or relationships.
7. Make the new canonical URL available.

Use appropriate transaction handling so that URL history and the listing update remain consistent.

Do not store the current canonical URL as an unnecessary historical alias.

Do not allow one historical path to point to two different Listings.

If a collision occurs, report and resolve it explicitly.

## 10.2 Legacy URL Backfill

Create a safe migration or Artisan command to capture existing old URLs.

Before deployment:

- Inspect the actual old URL generation mechanism.
- Generate historical paths using the old structure.
- Resolve the correct Listing primary keys.
- Populate the alias table in chunks.
- Detect duplicate or ambiguous old paths.
- Report records that cannot be resolved confidently.

Do not assume that the old URL can be reconstructed from the current slug alone.

Preserve any existing old slug, subcategory slug, or route-specific data needed for accurate migration.

The backfill operation must be safe to rerun without creating duplicate alias records.

---

# 11. PHASE EIGHT — LISTING TITLE AND LOCATION CHANGE MANAGEMENT

Define a centralized canonical URL update policy.

URL-affecting properties include:

- Listing title.
- District.
- Area.
- Category.
- Other properties that actually affect canonical path segments.

## 11.1 Title Change

When a title changes:

1. Identify whether the slug is automatically managed or manually customized.
2. Capture the old canonical URL.
3. Generate the new Unicode-aware slug when appropriate.
4. Save the old path as an alias.
5. Generate the new canonical URL.
6. Ensure the old URL returns a direct 301 redirect.

Do not regenerate the slug on unrelated saves.

If the existing project has manual slug editing functionality, preserve it.

## 11.2 Location or Category Change

When the district, area, or canonical category changes:

1. Capture the previous canonical URL.
2. Update the relationship.
3. Create a historical alias.
4. Generate the new canonical URL.
5. Redirect the old URL directly to the latest canonical URL.

Avoid unnecessary alias creation if the canonical URL has not actually changed.

## 11.3 Lifecycle Implementation

Inspect:

- Model events.
- Existing model observers.
- Listing update services.
- Listing creation controllers.
- Admin edit workflows.
- User listing edit workflows.

Use a suitable centralized transaction-aware mechanism.

Do not add competing observer logic that duplicates existing behaviour.

Ensure all listing creation and modification paths use the same URL-management strategy.

---

# 12. PHASE NINE — CANONICAL URL AND TECHNICAL SEO

Implement consistent canonical URL metadata for public listing detail pages.

Example:

```html
<link
    rel="canonical"
    href="https://toletkoi.com/listing/dhaka-district/badda/family/quiet-2-bedroom-family-home-in-badda/20"
>
```

Requirements:

1. Exactly one canonical tag per relevant page.
2. Canonical URL generated from ListingUrlGenerator.
3. Correct HTTPS scheme in production.
4. No hardcoded domains in individual Blade components.
5. No tracking parameters in canonical URLs.
6. No duplicate or incorrect canonical tags.
7. Canonical page must return 200.
8. Open Graph URL must match the canonical URL.
9. Social share URLs must match the canonical URL.
10. Incorrect URL variants must redirect instead of rendering duplicate pages.

Use Laravel URL generation and the existing application configuration.

Inspect `APP_URL`, trusted proxy configuration, and HTTPS handling where appropriate.

Do not assume that the local URL is the production canonical domain.

## 12.1 Breadcrumbs

Generate breadcrumbs from actual relationships:

Home > Dhaka District > Badda > Family > Listing Title

Use existing district, area, and category pages.

Avoid inventing nonexistent URLs.

## 12.2 Structured Data

Inspect current structured data and update it where needed:

- BreadcrumbList.
- Appropriate property-related Schema.org data.
- Open Graph metadata.

Use only verified Listing fields.

Do not invent property prices, features, locations, or availability.

Avoid duplicate or conflicting structured-data entities.

---

# 13. PHASE TEN — XML SITEMAP

Inspect the existing sitemap implementation.

Use ListingUrlGenerator for every public listing URL.

Requirements:

- Include only publicly indexable listings.
- Exclude deleted listings.
- Exclude unpublished listings.
- Exclude private or inaccessible listings.
- Exclude old aliases.
- Exclude redirecting URLs.
- Include only current canonical URLs.
- Use absolute HTTPS URLs in production.
- Use actual last-modification timestamps.
- Handle large datasets using chunking or cursors.
- Avoid N+1 queries.
- Use sitemap indexes when required by the number of URLs.

Every listing URL emitted in the sitemap must resolve directly to 200 OK.

---

# 14. PHASE ELEVEN — UPDATE THE ENTIRE PROJECT

Search and update all public listing URL generation throughout the application.

## Blade Components

Inspect:

- Property listing cards.
- Featured listing cards.
- Recommended listing cards.
- Search result cards.
- Related listings.
- Saved/favourite listings.
- Homepage listings.
- District and area listing sections.
- Listing detail breadcrumbs.
- Listing sharing components.
- User dashboard listing tables.
- Admin listing tables.

## Backend

Inspect:

- Listing models.
- Controllers.
- Services.
- Observers.
- Form requests.
- Events and listeners.
- Notifications.
- Email templates.
- Background jobs.
- API Resource classes.
- Import/export logic.
- Seeders.

## Frontend

Inspect:

- JavaScript listing links.
- AJAX search results.
- Search filters.
- Pagination.
- Dynamic breadcrumbs.
- Share buttons.
- Related listing navigation.

Use the centralized generator everywhere.

Preserve compatibility with existing `$listing->getUrl()` calls.

Do not hardcode `/listing/` URL patterns repeatedly throughout the codebase.

---

# 15. PHASE TWELVE — OTHER MODULES AND ROUTE PROTECTION

Do not apply the property URL structure to unrelated modules.

Audit the whole application, but preserve existing application boundaries.

### Public SEO Pages

Inspect existing URL conventions for:

- Homepage.
- District pages.
- Area pages.
- Category pages.
- Static CMS pages.
- Search landing pages.
- Public job detail pages.
- Other publicly accessible resources.

Make recommendations and implement consistent URL generation where appropriate.

### Admin Dashboard

Preserve:

`/admin/{page_slug}`

Preserve authorization and role restrictions.

### User Dashboard

Preserve:

`/user/{page_slug}`

Preserve existing role and permission logic.

### API

Do not change existing API endpoint structures or versioning.

Mobile and Flutter clients must remain compatible.

If APIs return public listing URLs, use the centralized generator.

### Authentication

Do not break:

- Login.
- Registration.
- Password recovery.
- OTP.
- Email verification.
- Role-specific navigation.

---

# 16. PHASE THIRTEEN — TESTING AND ACCEPTANCE CRITERIA

Create comprehensive Laravel Unit Tests and Feature Tests.

Use the actual project model factories and database configuration.

## Test A: English Slug

Input:

`Quiet 2 Bedroom Family Home in Badda`

Expected:

`quiet-2-bedroom-family-home-in-badda`

## Test B: Bengali Slug

Input:

`বাড্ডায় ২ বেডরুমের ফ্যামিলি বাসা`

Expected:

`বাড্ডায়-২-বেডরুমের-ফ্যামিলি-বাসা`

## Test C: Mixed-Language Slug

Input:

`2 Bedroom Apartment - মিরপুর`

Expected:

`2-bedroom-apartment-মিরপুর`

## Test D: Unicode Combining Marks

Test Bengali text containing dependent vowel signs and combining marks.

Verify that normalization does not delete any required Bengali characters.

## Test E: Duplicate Slugs

Create two listings:

- Listing ID 20.
- Listing ID 35.

Both use the same slug.

Verify both records are created successfully.

## Test F: ID-Based Listing Identification

Request:

`/listing/dhaka-district/badda/family/quiet-2-bedroom-family-home-in-badda/20`

Verify that Listing ID 20 is returned.

## Test G: Incorrect Slug

Request:

`/listing/dhaka-district/badda/family/wrong-title/20`

Expected:

301 redirect to Listing ID 20's actual canonical URL.

## Test H: Incorrect Location

Request the correct Listing ID with incorrect district or area segments.

Expected:

301 redirect directly to the current canonical URL.

## Test I: Duplicate Slug With Different IDs

Request the URLs ending in `/20` and `/35`.

Verify the respective records are rendered.

## Test J: Legacy URL Redirect

Request an actual existing old-style URL.

Expected:

301 redirect to the corresponding new canonical URL.

## Test K: Bengali Legacy URL

Verify that old Bangla URLs with percent encoding resolve correctly.

## Test L: Numeric Legacy Slug

Verify that a historical URL whose final slug happens to contain only digits is not incorrectly mistaken for a new post ID.

## Test M: Title Update

Change a Listing title.

Verify:

- A new canonical slug is generated when auto-managed.
- The previous path is stored.
- The old URL redirects directly to the new URL.

## Test N: Location Update

Change the district or area.

Verify the old URL redirects directly to the new canonical URL.

## Test O: Invalid Listing ID

Request a nonexistent ID.

Expected:

404.

## Test P: Unpublished or Deleted Listing

Ensure existing publication and visibility policies remain enforced.

## Test Q: Canonical URL

Verify exactly one correct canonical tag is rendered.

## Test R: Sitemap

Verify that the current canonical URL appears and aliases do not.

## Test S: Redirect Loop Prevention

Verify that canonical URLs never redirect to themselves.

## Test T: Existing Platform Functionality

Verify:

- Search.
- Filters.
- Pagination.
- Listing cards.
- Saved listings.
- Admin listing management.
- User listing management.
- Authentication.
- API compatibility.

---

# 17. PHASE FOURTEEN — PRODUCTION SAFETY AND PERFORMANCE

This is an existing application containing data that must be preserved.

STRICT RULES:

- Do not run `php artisan migrate:fresh`.
- Do not run `php artisan db:wipe`.
- Do not reset the database.
- Do not delete existing listings.
- Do not drop existing columns unnecessarily.
- Do not remove unrelated indexes.
- Do not replace existing project configurations blindly.
- Do not make destructive database changes.
- Do not introduce unnecessary dependencies.

All migrations must be reversible.

All data backfills must be chunked and safe to rerun.

Use transactions where appropriate.

Ensure slug and alias indexes are appropriate for MySQL and existing table sizes.

Inspect the actual MySQL character set and collation.

Ensure Bengali Unicode text is stored in a compatible UTF-8 configuration, preferably `utf8mb4`.

Avoid N+1 database queries.

Avoid unnecessary database writes during URL generation.

---

# 18. REQUIRED FILE ARCHITECTURE

Use these as architectural targets, not assumptions about existing files.

Create or refactor the following where appropriate:

```text
app/
├── Services/
│   ├── ListingUrlGenerator.php
│   └── Seo/
│       └── UnicodeSlugger.php
│
├── Http/
│   └── Controllers/
│       └── ListingUrlResolverController.php
│
├── Models/
│   └── ListingUrlAlias.php
│
├── Observers/
│   └── ListingObserver.php
│
└── Providers/
    └── AppServiceProvider.php

database/
└── migrations/
    ├── add_or_update_listing_slug_index.php
    └── create_listing_url_aliases_table.php

tests/
├── Unit/
│   ├── UnicodeSluggerTest.php
│   └── ListingUrlGeneratorTest.php
│
└── Feature/
    ├── ListingCanonicalUrlTest.php
    ├── ListingLegacyRedirectTest.php
    ├── ListingDuplicateSlugTest.php
    └── ListingUrlAliasTest.php

docs/
├── URL_ARCHITECTURE_AUDIT.md
├── URL_ARCHITECTURE.md
└── URL_MIGRATION_REPORT.md
```

If equivalent files already exist, refactor those instead of creating duplicate classes.

---

# 19. REQUIRED IMPLEMENTATION EXECUTION ORDER

Execute the work in this order:

1. Inspect the complete project.
2. Locate and analyze the existing ListingUrlGenerator.
3. Trace every existing listing URL call site.
4. Inspect actual Listing relationships and database indexes.
5. Document the current implementation.
6. Implement UnicodeSlugger.
7. Rewrite the existing ListingUrlGenerator.
8. Refactor existing Listing Model URL methods.
9. Implement duplicate slug support.
10. Implement safe database migrations.
11. Implement URL alias and historical URL preservation where needed.
12. Implement the new Laravel route and resolver.
13. Implement dynamic permanent 301 redirects.
14. Implement title and location change handling.
15. Update all Blade and backend URL consumers.
16. Update canonical tags and Open Graph URLs.
17. Update breadcrumbs and structured data.
18. Update XML sitemap generation.
19. Implement Unit and Feature Tests.
20. Execute migrations in the configured development environment.
21. Execute automated tests.
22. Build and inspect the production assets if applicable.
23. Produce the final implementation report.

Do not stop after completing only the first phases.

Do not ask for confirmation between phases when the existing codebase provides enough information to proceed safely.

If an ambiguity is discovered, inspect related models, migrations, and existing business logic before choosing a solution.

---

# 20. FINAL ACCEPTANCE CRITERIA

The task is complete only when all the following conditions are satisfied:

### URL Format

The canonical URL follows:

`/listing/{district}/{area}/{category}/{slug}/{post_id}`

### Unicode

English, Bengali, and mixed-language slugs are correctly generated.

### Duplicate Slugs

Multiple listings can share identical slugs without database or application conflicts.

### Listing Identification

The final numeric ID resolves the actual Listing primary key.

### URL Generator

All public listing links use one centralized ListingUrlGenerator.

### Legacy Compatibility

Existing listing URLs resolve to the correct records and return direct HTTP 301 redirects.

### Dynamic Changes

Title, district, area, and category changes preserve previous URLs.

### SEO

Canonical URLs, Open Graph URLs, breadcrumbs, structured data, and sitemaps are consistent.

### Safety

No existing database records or unrelated application functionality are lost.

### Testing

The relevant Unit Tests and Feature Tests pass.

### Production Readiness

Production assets and generated URLs are verified.

---

# 21. FINAL IMPLEMENTATION REPORT

Provide a detailed report after completing the actual implementation.

Include:

## A. Existing Code Analysis

- Existing ListingUrlGenerator file path.
- Existing methods and their responsibilities.
- Code defects discovered.
- Duplicate slug issues.
- Unicode limitations.
- Route resolution issues.
- Existing SEO issues.

## B. Rewritten Code

Provide the exact file paths and explain the changes made to:

- UnicodeSlugger.
- ListingUrlGenerator.
- Listing Model methods.
- Listing URL Resolver Controller.
- Listing URL Alias Model.
- Listing Observer or equivalent lifecycle handler.
- Routes.
- Database migrations.

## C. Database Changes

- Previous slug index.
- New slug index.
- New alias table, if implemented.
- Data backfill result.
- Existing records preserved.
- Migration rollback support.

## D. SEO Changes

- Canonical URL implementation.
- Permanent 301 redirects.
- Legacy aliases.
- Breadcrumbs.
- Sitemap.
- Structured data.
- Internal link updates.

## E. Testing Results

Show actual execution results for:

- Unicode Slug Tests.
- Duplicate Slug Tests.
- Listing ID Resolution Tests.
- Permanent Redirect Tests.
- Legacy URL Tests.
- Canonical URL Tests.
- Sitemap Tests.
- Existing Platform Regression Tests.

## F. Outstanding Issues

Clearly report anything incomplete, unverified, or dependent on production configuration.

Never claim success for functionality that was not actually implemented and tested.

---

# FINAL GOAL

Deliver a fully implemented, production-ready centralized URL architecture for ToLetKoi.

Example final URL:

`https://toletkoi.com/listing/dhaka-district/badda/family/quiet-2-bedroom-family-home-in-badda/20`

The system must use Unicode-aware automatic slug generation, permit duplicate slugs, identify listings using their actual database IDs, preserve historical URLs, and redirect every confidently resolved outdated URL directly to the current canonical URL using HTTP 301.

The ListingUrlGenerator must become the single source of truth for public property listing URLs throughout the entire ToLetKoi application.

Preserve existing application functionality, database integrity, and mobile API compatibility throughout the implementation.
