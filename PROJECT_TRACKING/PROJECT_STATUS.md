# ToLetKoi - Project Status

**Last Updated:** 2026-12-20 (KoiFind Job Feed complete)

## 2026-12-20 — KoiFind Job Feed Complete

- Implemented public jobs, application offers, hunter candidate submissions, owner acceptance, bounty checkout, contact gating, auto-cancellation and full admin controls.
- Full suite verified: **442 passed / 1900 assertions**.
- Pint: `vendor\bin\pint --test` passes.
- Scheduler: `koifind:auto-cancel-overdue` runs daily at `00:10` in `routes/console.php`.
- Payment: bounty transactions/revenue are implemented; the hunter payout/escrow ledger is deferred.
- Secret rotation and `.env.bak` history purge remain deferred.
- Runtime MySQL schema issue resolved: applied `2026_12_20_000001_add_koifind_job_feed_workflow_tables`; `koifind_applications` and bounty columns verified present.

## Latest: Phase 05 Growth/Funnel/Verification Complete (2026-12-10)

### Verified
- `php artisan test` — **373 passed / 1245 assertions**.
- `vendor\bin\pint --test` on touched Phase 05 files — passed.
- `php artisan migrate --force` — migrations `000007`–`000015` applied with no errors.
- **2026-12-10 full audit:** removed tracked debug/DB-dump files (incl. `.env.bak` — rotate any secrets it contained), moved root HTML snapshots to `design_ref/`, added security headers, `noindex` on private layouts, JSON-LD structured data, and dependency security updates (`composer audit` clean; Laravel 12.77.0). Frontend build passes; full suite re-verified **373 passed / 1245 assertions**.

### Delivered
- **Paid KYC tiers:** phone ৳0, tenant/owner ৳149, property ৳399, physical ৳699; document types remain free. Admin pricing, paid checkout on the existing payment spine, evidence multi-upload with geolocation, SMS phone OTP, and self-declaration gating for the verified badge.
- **Growth:** referral codes/clicks/rewards (50 credits via `CreditService`), invitations dashboard, admin promo-code CRUD, and transactional promo reserve/apply/release at credit/subscription checkout.
- **Attribution & funnel:** first-touch UTM capture, append-only funnel events for active stages (visitor, registration, search, listing view, favorite, contact attempt/unlock, owner response, repeat engagement), and user/admin funnel analytics with distinct-user conversion rates.
- **Finance:** contribution margin = net revenue − referral reward cost − applied promo discount cost, with cost tiles on `/admin/finance`.

### Scope decision
- Dormant funnel stages `visit` and `rental` remain Phase 06/07. Physical-verification agent workflow stays Phase 06/07. Phase 06 remains next.

## Previous: Phase 04 Dashboard Gap Closure Complete (2026-12-10)

### Verified
- `php artisan test` — **293 passed / 952 assertions**.
- `vendor\bin\pint --test` — passed.
- `php artisan migrate --force` — activity-log metadata and conversations/messages migrations applied.
- Browser QA (headless Chromium, 1440px) as demo landlord/renter: activity history, empty and populated messages, comparison, tenant rental, and per-listing analytics all render 200 with zero console errors and zero failed requests; screenshot review shows correct sidebar, empty states, thread bubbles and analytics tiles.

### Delivered
- **Messages:** inbox, listing-to-owner conversation start, threaded replies, participant-only access, unread counts and read receipts.
- **Activity history:** paginated security/account feed plus `ActivityLog` events for login/logout, profile/password/preferences updates, role switches, and listing create/update/archive.
- **Compare properties:** session-backed comparison of up to 4 published listings with add/remove/clear actions and nav, listing-detail and favorites entry points.
- **Listing analytics:** owner-only per-listing views, unique viewers, live favorites, inquiries, contact unlocks, a 14-day view chart, active promotion and recent inquiries.
- **Tenant rental dashboard:** read-only current home/move-in, rent schedule and payments, maintenance requests and agreement history, with defensive empty states.

### Scope decision
- This closes the remaining Phase 04 dashboard gaps only. KoiFind, rental applications, agreement authoring, rent collection and maintenance workflows stay deferred to Phases 06–07.

## Previous: Phase 05 Complete (2026-12-10)

### Verified
- `php artisan test` — **275 passed / 887 assertions**.
- `vendor\bin\pint --dirty` — passed.
- Fresh database: 19 migrations + seeders green; 5 credit packages, 9 subscription plans, 0 generic plans; `credits:backfill-ledger` created 3 opening entries; `promotions:expire` idempotent.
- Browser QA (headless Chromium, 1440px): admin finance dashboard, fake credit purchase, fake subscription, fake listing promotion, manual credit + admin mark-paid all work; zero unexpected console/network errors.

### Delivered
- **Gateway abstraction:** manual (admin confirmation), fake (local signed callback), SSLCommerz (config-gated, disabled without credentials). Product prices, durations and fulfilment are server-side only.
- **Credits:** 5 seeded packages, pending payment creation, idempotent wallet credit, ledger entries, revenue records and receipt/history UI.
- **Subscriptions:** tenant/owner plan catalog (9 plans), monthly/yearly checkout, free-plan activation, immediate replacement of the previous active plan, and entitlements for listings, images and monthly contact unlocks.
- **Promotions:** owner-only boost/featured/premium checkout, active-promotion repurchase block, automatic expiry via `promotions:expire` (daily 00:15), listing flag cleanup.
- **Admin finance:** 7/30/90-day revenue overview, source/daily breakdown, manual mark-paid, full/partial refunds with audit logs and promotion revocation.
- **Audit/ledger:** registration bonus recorded as `bonus`, idempotent `credits:backfill-ledger`, status label/badge helpers, legacy `completed` status support.

### Deferred
- Live SSLCommerz/mobile-wallet credentials and public HTTPS callback verification.
- Growth features (referrals, promo codes, campaigns, UTM/funnel) and paid verification remain out of Phase 05 scope.
- Messages and activity history were completed in the Phase 04 gap closure above.

## Previous: Phase 04 Complete (2026-12-10)

### Verified
- `php artisan test` — **236 passed / 713 assertions**.
- Targeted Phase 04 run — **47 passed / 193 assertions**.
- Browser QA (headless Chromium): inquiries, payments, search history and support pages render 200 with zero console errors and zero failed requests.

### Role model (spec-compliant)
- **Switchable:** Landlord, Renter, Tenant — all 6 transitions covered and server-enforced.
- **Fixed:** Property Manager, Service Provider, Agent, Corporate/Organization, Staff, Admin, Super Admin, Premium Landlord — switch attempts return 403.
- `RoleSeeder` creates all roles and updates flags on reseed; registration exposes only Landlord/Renter/Tenant/Agent and requires phone.

### Dashboards
- Host perspective for Landlord, Premium Landlord and Agent; seeker perspective otherwise.
- Seeker favorites count published listings only; owned-listing seekers get a My Listings shortcut.
- New dashboard pages: My Inquiries (host received unlocks / seeker unlocked contacts), Payment History, Search History, Support, and profile Preferences.
- Profile role switcher is database-driven and hidden for fixed roles.

### Deferred to later phases
- Gateway checkout/subscription billing was delivered in Phase 05.
- AI/KoiFind, rental applications/agreement authoring, rent collection and maintenance workflows remain in Phases 06–07.
- Messages and activity history were completed in the Phase 04 gap closure above.

## Previous: Phase 04 Dashboard Perspectives (2026-12-08)

### Verified
- `php artisan test` — **206 passed / 588 assertions**.
- `npm run build` — Vite production build OK (`app-D8rG8igJ.css` 106.39 kB, `app-DKL-jiOM.js` 54.46 kB).
- `composer validate` — `composer.json is valid`.
- Browser QA (headless Chromium): landlord dashboard renders host tiles + "New Listing" with no seeker tiles; tenant dashboard renders seeker tiles + "Browse Listings" with no host tiles; zero horizontal overflow and zero console errors on both. Earlier checks (dashboard, notifications, listing edit photo manager, admin settings, admin bulk toolbar, admin media library, owner listings expiry countdown, tenant role-switch profile at 375/768/1280px) remain green; non-admin `/admin/settings` returns 403.

### Added
- **Role-aware dashboard perspectives** — `DashboardController` derives `perspective` from the primary role (`landlord`/`agent` → `host`, everything else → `seeker`) and only queries that perspective's data. Host: Active Listings, Pending Review, Total Views, Enquiries Received, "New Listing"/"Buy Credits"/"KoiFind" quick actions, Recent Listings table. Seeker: Favorite Homes, Contacts Unlocked, Saved Searches, Credit Balance (৳), "Browse Listings"/"Saved Properties"/"KoiFind" quick actions, Recently Saved list with thumbnails and empty state.
- `DashboardPerspectiveTest` (4): landlord→host, agent→host, tenant→seeker (stats counts + credit balance), roleless user→seeker, with cross-perspective tile assertions.

## Previous: Phase 0 Security Hardening + Follow-up (2026-12-08)

### Fixed / hardened
- **Email verification loop (SEC-004)** — `App\Models\User` now implements `Illuminate\Contracts\Auth\MustVerifyEmail` (the framework base class only supplies the trait). Registration redirects to `verification.notice`.
- **Notification center routes** — the dashboard bell/mark-all-read were linked but unrouted; added `dashboard.notifications.index` and `dashboard.notifications.read-all`.
- **Listing approval setting** — `listing_approval_required` was stored but ignored. `ListingService::createListing` now publishes immediately (lifecycle event + expiry) when approval is disabled, otherwise queues for review.
- **Search N+1** — `SearchService` eager-loads `primaryImage`; `/api/search` image queries dropped from 4 to ≤2 per request.
- **Map payload cap** — `MapSearchController` limits the server-rendered listing payload to 500 rows.
- **Image limits from settings** — `ListingRequest`, `ImageService` and `addImages` read `max_images_per_listing` / `max_image_size_kb`; `SiteSettingSeeder` adds `max_image_size_kb`.
- **Listing edit 500** — Blade's `@php(.*?)@endphp` storage regex swallowed the image manager because an inline `@php(...)` preceded block directives; converted to block form. Address field now uses `getRawOriginal('address')` instead of the concatenated accessor.
- **Proxy trust (SEC-007)** — `trustProxies(at: '*')` replaced with env-driven `TRUSTED_PROXIES`; tests pin it empty; `.env.example` documents it.
- **Debugbar (SEC-007)** — moved to `require-dev`; lock file updated.
- **SEC-001/002/003/005/006 verified fixed** — whitelisted search API payload, no Barikoi key sent to the client (`getTileUrl()` is null), escaped map popups/cards, payment grants disabled, NID encrypted via `Crypt` (regression tests added).
- **Database notifications (ISSUE-004)** — `WelcomeNotification` and `VerificationReviewedNotification` now use `['database', 'mail']` with `title`/`message`/`action_url` payloads; every event notification writes to the dashboard notification center.
- **Password policy (SEC-009)** — `Password::defaults()` centralized in `AppServiceProvider` and used by reset, registration and profile validation (`PasswordPolicyTest`).
- **Role switching (SEC-008)** — `ListingManageController` authorizes via `ListingPolicy`; the profile page account-mode switch is verified for tenant↔landlord (`RoleSwitchTest`, 7 tests).
- **Bulk moderation** — `AdminListingController::bulk()` + `POST /admin/listings/bulk` approve/reject/feature/unfeature/delete selections with eligibility guards (active listings skipped on approve, reject pending-only with reason) and a select-all toolbar in the admin queue.
- **Media library** — `/admin/media` browses every listing image with filename/listing search, owner filter, thumbnails, primary badge, delete (record + files), storage stats and orphan-file cleanup for unreferenced files under `listings/`.
- **Expiry countdown UI** — owner listings index/preview show "Expires in N days" / "tomorrow" / "today" (urgent within 5 days) plus Reactivate for expired/inactive/rejected listings.
- **VerificationType** — added `slug` to `$fillable` so model-level creation satisfies the NOT NULL column.

### New test suites
`NotificationCenterTest` (4), `EmailVerificationTest` (5), `ListingApprovalSettingTest` (3), `SearchQueryEfficiencyTest` (3), `CreditServiceTest` Feature (3), `ImageLimitsTest` (4), `ListingAddressTest` (1), `TrustedProxiesTest` (1), `RoleSwitchTest` (7), `AdminSettingsTest` (4), `ApiSearchPrivacyTest` (1), `UserProfileEncryptionTest` (3), `NotificationDeliveryTest` (3), `PasswordPolicyTest` (2), `FavoriteTest` (7), `VerificationKycTest` (13), `AdminBulkModerationTest` (8), `AdminMediaLibraryTest` (8), `DashboardPerspectiveTest` (4).

---

**Last Updated:** 2026-11-15 (public listings restored)

## Latest: Public Listing Visibility Restored (2026-11-15)

### Root cause
- The public pages were querying a database whose `listings` table was empty. `HomeController` and the listing index/search queries correctly filter on `status = 'active'`, but there were zero rows to match.

### Fix
- Ran the project’s seeded dataset with `php artisan migrate --seed`.
- The built-in `ToLetKoiDemoSeeder` now creates the demo users, geography, property types, and 30 active demo listings that populate the homepage, search filters, map pages, and listing detail routes.

### Verified
- `php artisan tinker --execute='echo DB::table("listings")->count().PHP_EOL; echo DB::table("listings")->where("status","active")->count().PHP_EOL;'` returned `30` and `28`.
- The homepage is serving rendered HTML with listing content after the seed restore.

### Impact
- The home page and public property listings now render again instead of showing an empty catalog.

# ToLetKoi - Project Status

**Last Updated:** 2026-09-16 (Barikoi integration complete)
## Latest: Barikoi Map Integration — ISSUE-003 RESOLVED (2026-09-16)

### Verified — live Barikoi API round-trips
- [VERIFIED] **Autocomplete** — `GET /v2/api/search/autocomplete/place?api_key=&q=Gulshan` returned real places with coordinates.
- [VERIFIED] **Reverse geocode** — `reverseGeocode(90.4125, 23.8103)` returned "Hospital, Lane 11 West, Baridhara Dohs, Baridhara, Dhaka".
- [VERIFIED] **Geocode** — `geocode("Banani, Dhaka")` returned coordinates `23.79008396, 90.40124438`.
- [VERIFIED] All four `/api/maps/*` proxy endpoints return correct JSON; invalid input returns 422, not a 500.
- [VERIFIED] Full suite: **72 tests / 156 assertions passing**. Blade templates compile. CSS rebuilt (`app-D7p0WH3A.css`, 116.64 kB).
- [VERIFIED] Homepage, search, map search, listings, blog, pricing, about, faq, contact, login, register and a real listing detail page all return HTTP 200.

### Fixed — three mistakes that broke every Barikoi request
1. **Wrong host.** The service called `barikoi.com/v2/api`, which serves the marketing site and returns HTML for every request. The real API host is **`barikoi.xyz`**.
2. **Wrong credential parameter.** The service sent `key=`. Barikoi expects **`api_key=`**.
3. **Wrong reverse-geocode path.** The service called `/search/reverse`. The correct path is **`/search/reverse/geocode`**, taking `longitude` then `latitude`.

Correct endpoints:
```
GET https://barikoi.xyz/v2/api/search/autocomplete/place?api_key=&q=
GET https://barikoi.xyz/v2/api/search/reverse/geocode?api_key=&longitude=&latitude=
```

### Added
- `app/Http/Controllers/BarikoiMapController.php` — server-side proxy for config, autocomplete, geocode and reverse-geocode. Validates input, keeps the API key off the client, returns stable JSON and never leaks a raw provider error (502/503/404/422 as appropriate).
- `tests/Feature/BarikoiServiceTest.php` — **15 tests** covering normalisation, endpoint/parameter correctness, longitude-before-latitude ordering, coordinate range rejection, unconfigured behaviour, provider failure and caching. HTTP is faked so the suite spends no API quota.

### Changed
- `app/Services/BarikoiService.php` — rewritten against the verified endpoints. Return keys unified to `latitude`/`longitude` (were a mix of `lat`/`lon`). Added `isConfigured()`, nullable `getTileUrl()`, coordinate validation and a shared `normalizePlace()`. `reverseGeocode()` signature changed to `(float $longitude, float $latitude, array $options = [])` to match the official package and make the argument order explicit.
- `routes/web.php` — the four `/api/maps/*` closures moved into `BarikoiMapController`; the old closures passed an array where an int was expected and swapped lat/lng on reverse geocode.
- `resources/views/layouts/app.blade.php` — renders `window.BARIKOI_CONFIG` server-side (no fetch needed); config built as a PHP variable because Blade's directive parser cannot handle a nested array literal inside `@json(...)`.
- `app/Providers/AppServiceProvider.php` — a `View::composer('*')` shares `$barikoiConfig` with every view.
- `resources/views/search/map.blade.php` — new `applyTiles()` helper; passing `null` to `L.tileLayer` previously left the map blank when unconfigured.

### Note — official package not installable
`barikoi/barikoiapis` could **not** be installed: its current release caps at `illuminate/support ^11.0` and this project runs **Laravel 12**. Installing it would require downgrading Laravel, breaking Spatie Permission v6, Livewire 4 and the test suite. The same endpoints are called directly through the HTTP client with the package's documented argument order preserved.

## Previous: Asset Rebuild + Category Rail Fix (2026-09-16)

### Verified
- [VERIFIED] Full suite: **57 tests / 122 assertions passing**.
- [VERIFIED] Frontend assets rebuilt: `app-BcuOOgWx.css` (93.19 kB) + `app-DKL-jiOM.js`.
- [VERIFIED] `php artisan view:cache` compiles every Blade template.
- [VERIFIED] 12 public URLs, 10 dashboard URLs and 3 admin URLs all return the expected status codes; guest `/admin` → 302.
- [VERIFIED] Homepage now renders **20 real listing links** across the category rails (previously zero).

### Fixed
- **Stale compiled CSS (high impact).** `public/build/manifest.json` pointed at `app-CB3oYNNr.css`, built before the redesigns. Tailwind v4 scans templates at build time, so every class introduced by the new views was absent from the shipped stylesheet and the redesigned pages rendered largely unstyled in a browser — even though templates compiled and every request returned 200. Rebuilt with `npm run build`; CSS grew 68 kB → 93 kB.
- **Homepage category rails were permanently empty.** The rails filtered `propertyType.name` against `family`/`bachelor`/`office`/`sublet`/`hostel`, but property type names are `Apartment`/`House`/`Room`/`Office Space`/`Shop` and there is no category column anywhere in the schema. Every rail silently rendered nothing. Rails are now backed by real property-type slugs.
- Nav search modal and homepage re-applied after the workspace was reverted to an earlier revision (all backend work — ImageService, admin panel, blog subsystem, migrations, tests — survived intact).

## Previous: UI Redesign + Image Pipeline + Phase 03 Admin (2026-09-16)

### Verified
- [VERIFIED] Full suite: **57 tests / 122 assertions passing** (baseline this session was 36/65; zero failures).
- [VERIFIED] `php artisan view:cache` compiles every Blade template.
- [VERIFIED] Landing page, search modal, all 12 public URLs and all 10 dashboard URLs return HTTP 200.
- [VERIFIED] Admin panel: guest → 302 redirect, Admin → 200, non-admin → 403 on every admin route.
- [VERIFIED] Image pipeline: 2400x1600 JPEG → 1600x1067 WebP + 480x320 thumbnail, verified by decoding the stored bytes.
- [VERIFIED] `php artisan migrate` and `db:seed` both complete.

### Added — Phase 03 Admin Dashboard
- `app/Http/Controllers/Admin/AdminDashboardController.php` — platform stats, 14-day registration series, recent listings/users, pending-by-type breakdown.
- `app/Http/Controllers/Admin/AdminListingController.php` — moderation queue with status/search/type filters, detail review, approve, reject-with-reason, feature toggle, delete.
- `routes/web.php` — 7 admin routes under `auth` + `role:Admin|Super Admin`.
- `resources/views/layouts/admin.blade.php` — admin shell in the shared MaterialM design tokens.
- `resources/views/admin/dashboard.blade.php` — stat tiles, bar chart, recent activity, revenue summary.
- `resources/views/admin/listings/index.blade.php` — filterable queue with approve/reject/feature actions and a reject-reason modal.
- `resources/views/admin/listings/show.blade.php` — full review page: photos, description, amenities, property/location/owner panels.
- `tests/Feature/AdminPanelTest.php` — **10 tests** covering access control (guest/non-admin/admin) and all moderation actions.

### Added — Icon/Image Processing (ISSUE-002 resolved)
- `app/Services/ImageService.php` — GD-based pipeline: real-image validation via `getimagesize()`, EXIF orientation correction, longest-edge resize to 1600px, WebP re-encode at quality 82, plus a 480px thumbnail.
- `app/Services/ListingService.php` — `uploadImages()` now routes every file through ImageService and records width/height/size.
- `app/Models/PropertyImage.php` — `thumbnail_path`, `width`, `height`, `size` added to `$fillable`/`$casts`; new `getThumbnailUrl()` and `getReadableSize()`.
- `tests/Feature/ListingImageUploadTest.php` — **4 tests** covering conversion, thumbnail bounds, rejection of fake payloads, and file cleanup on delete.

### Fixed
- **`ListingManageController@store`/`update` never persisted images.** `$request->validated()` returns scalar input only, so `$validated['images']` was always absent and the whole upload path was dead. Files are now pulled via a new `uploadedImages()` helper. This is why ISSUE-002 appeared "unimplemented" despite `ListingService::uploadImages()` existing.
- **Spatie middleware alias was pointing at a non-existent class.** `bootstrap/app.php` referenced `Spatie\Permission\Middlewares\*`; v6 moved these to `Middleware` (singular). Every role-protected route would have thrown a BindingResolutionException.
- **`listings.status` enum had no `rejected` value**, so admin rejection failed against MySQL with a CHECK constraint violation.
- **`listings` had no `rejection_reason` column** at all — the model filled a field the table never had.
- `rejection_reason` was missing from `Listing::$fillable`, so it was silently discarded on save.
- `HomeController::searchLocations()` passed `'type' => 'division'` inside a `get()` column list for a column that does not exist, throwing instead of returning division matches.

### Frontend
- `resources/views/home.blade.php` — redesigned landing page: centred hero, category chips, trust stats, property-type grid, featured/latest grids, popular areas, new "How ToLetKoi Works" section, articles, CTA.
- `resources/views/components/layouts/nav.blade.php` — search modal rebuilt to match `design_ref/search_modal.png`: "Property search" title, Property ID field with inline search button, OR divider, category buttons, Division/District/Area-Thana cascade, `#f1f5f9` footer with Cancel + Search.
- `app/Providers/AppServiceProvider.php` — nav composer now shares cached `divisionDistrictMap` and `districtAreaMap` so the modal cascade works without extra requests.
- 14 dashboard/auth views migrated off the legacy `emerald-*`/`gray-900`/emoji styling onto the shared design tokens; dashboard index, saved-searches and subscription hand-rebuilt.
- `PropertyImage::getThumbnailUrl()` is now used for the admin listing queue thumbnails.

### Database
- `2026_09_16_000001_add_thumbnail_and_metadata_to_property_images.php` — adds `thumbnail_path`, `width`, `height`, `size`.
- `2026_09_16_000002_add_rejected_status_to_listings.php` — widens the `status` enum to include `rejected` and adds `rejection_reason` (MySQL `MODIFY`, SQLite via `writable_schema`).

### Blocked
- **Barikoi live API could not be verified.** `BARIKOI_API_KEY` is present in `.env` and loads correctly, but every documented endpoint returns the Barikoi marketing HTML rather than JSON, and `api.barikoi.com` does not resolve from this environment. The endpoint paths in `BarikoiService` are therefore unverified — maps still render via the OpenStreetMap fallback.

## Previous: Bug Fix + URL Reliability Sprint (2026-09-16)
- [VERIFIED] Full test suite: **43 tests / 78 assertions passed** (was 36/65; +7 new blog tests).
- [VERIFIED] `php artisan view:cache` compiles every Blade template.
- [VERIFIED] All public URLs return HTTP 200: `/`, `/blog`, `/blog/{slug}`, `/search`, `/search/map`, `/pricing`, `/listings`, `/about`, `/faq`, `/contact`, `/login`, `/register`, `/sitemap.xml`.
- [VERIFIED] All authenticated URLs return HTTP 200: `/dashboard`, `/dashboard/profile`, `/dashboard/subscription`, `/dashboard/saved-searches`, `/dashboard/favorites`, `/dashboard/credits`.
- [VERIFIED] `php artisan db:seed` completed with the demo dataset.

### Fixed
- Migration `2026_09_15_022025_recreate_areas_table` ran `Schema::create('areas')` unconditionally although `2026_09_15_000001_create_geography_tables` already creates an identical table — every fresh migrate failed with `table "areas" already exists` and 16 tests errored. Now an idempotent no-op.
- `GET /search` → HTTP 500. View referenced route `map-search`; the real name is `search.map`.
- `GET /pricing` → HTTP 500. `orderBy('price')` on `subscription_plans`, which has no `price` column (correct: `price_monthly`).
- `GET /dashboard/subscription` → HTTP 500. Same `orderBy('price')` bug in `SubscriptionController`.
- `GET /dashboard` → HTTP 500. `User::getPrimaryRole()` fell back to an undefined `getFirstRole()`.
- Homepage "Blog & Articles" cards linked to `/blog` and `/blog/{slug}`, but **no blog route existed**. Added `BlogController` (index/show), `blog.index` + `blog.show` routes, `blog/index.blade.php` and `blog/show.blade.php`, plus `tests/Feature/BlogTest.php`.
- `BlogPost::$fillable`/`$casts` used `views_count`; the column is `view_count`.
- Pricing + subscription views used non-existent `$plan->price` and `$plan->duration_days` (null passed to `number_format()`).
- Dashboard views migrated off the legacy `emerald-*`/`gray-900`/emoji styling onto the shared MaterialM token set (`.card`, `.badge-*`, Material Icons).

### Testing
- `tests/TestCase.php` now excludes `Illuminate\Foundation\Http\Middleware\ValidateCsrfToken` so feature tests that POST do not fail with HTTP 419. Note: in Laravel 12 the class was renamed from `VerifyCsrfToken`, which no longer exists.

## Earlier: UI Redesign & Barikoi Map Integration (2026-09-15)
- **Full UI redesign** across 11 files: nav, footer, homepage, listing detail, search pages, map page, card component
- **Barikoi map integration**: Custom `BarikoiService` (autocomplete, geocode, reverse geocode) with API proxy routes
- All maps now use Barikoi tiles with OSM fallback (listing detail + map search page)
- Custom blue markers matching primary `#00a1ff` color on all Leaflet maps
- Search modal with Barikoi location autocomplete in navigation
- Mobile-responsive design: collapsible filter panels, floating map controls
- All PHP syntax checks passed, view/route/config caches cleared and warmed
- **87+ routes** registered (81 original + 6 Barikoi map proxy routes)

## Earlier: Phase 02 Complete (2026-09-15)
- **All 36 tests pass** (17 unit + 19 feature, 65 assertions)
- **81 routes** registered and verified
- All Blade templates compile successfully (`view:cache`)
- Configuration cached successfully (`config:cache`)
- Key bugs fixed this session:
  - `@context`/`@type` in JSON-LD interpreted as Blade directives → escaped with `@@`
  - `$listing->subtype` → `$listing->propertySubtype` (relationship name mismatch)
  - `$listing->views_count` → `$listing->stats->view_count ?? 0` (accessor doesn't exist, value in related table)
  - `Role::create` missing `slug` field for Spatie v6 → added `'slug' => 'tenant'`
  - `RegisterController` redirect route `profile.edit` → `dashboard.profile.edit` (actual route name)

## Overall Completion: ~45% (web platform + dashboards + monetization complete; phases 06-09 pending)

| Phase | Status | Completion |
|-------|--------|------------|
| Phase 00 - Foundation | ✅ COMPLETE | 100% |
| Phase 01 - Database Foundation | ✅ COMPLETE | 100% |
| Phase 02 - Laravel Web Platform | ✅ COMPLETE | 100% |
| Phase 03 - Admin Dashboard | ✅ COMPLETE | 100% (file manager + expiry UI shipped) |
| Phase 04 - User Dashboards & Roles | ✅ COMPLETE | 100% (role-aware host/seeker perspectives + role switch, notifications, verification) |
| Phase 05 - Monetization & Payments | ✅ COMPLETE | 100% (credits, subscriptions, promotions, revenue, admin finance) |
| Phase 06 - Trust, AI, KoiFind | ⬜ NOT STARTED | 0% |
| Phase 07 - Property Management SaaS | ⬜ NOT STARTED | 0% |
| Phase 08 - Flutter/Dart App | ⬜ NOT STARTED | 0% |
| Phase 09 - QA, Security, Deploy | ⬜ NOT STARTED | 0% |

## Current Phase: Phase 04 gap closure and Phase 05 complete — Phase 06 next

### ✅ Phase 02 + UI Redesign Completed Items
- **87+ routes** registered and verified (81 original + 6 Barikoi proxy routes)
- **20+ controllers** (4 Auth, 8 User, 8+ Public/API) with Form Request validation
- **3 layouts** (app, guest, dashboard) with CSRF tokens, Alpine.js, Tailwind CSS
- **38+ Blade views** all compiling successfully
- **52+ Eloquent models** with relationships
- **11+ migrations** creating 65+ tables
- **8 seeders** with real data
- **Idempotent synthetic demo dataset** for development and QA
- **4 Services**: CreditService, ListingService, SearchService, **BarikoiService**
- **7 Form Request classes**: RegisterRequest, LoginRequest, ListingStoreRequest, etc.
- **Middleware**: Spatie role/permission aliases, EnsureListingOwner
- **4 Notifications**: WelcomeNotification, ContactUnlockedNotification, ListingApprovedNotification, NewInquiryNotification
- **Interactive JS**: Cascading dropdowns, favorites AJAX, contact unlock
- **Barikoi Map Integration**: autocomplete, geocode, reverse geocode, tile rendering, custom markers
- **Leaflet.js** map search with Barikoi tiles (OSM fallback)
- **UI Redesign**: Modern design language with primary `#00a1ff`, rounded-2xl cards, Material Icons
- **SEO**: sitemap.xml, robots.txt, Open Graph, structured data, meta tags
- **Storage symlink** created
- **36 tests passing** (65 assertions)

### ✅ UI Redesign Completed Items (This Session)
- **Nav**: Single-row header with logo, search button (Barikoi autocomplete modal), auth actions, category bar
- **Footer**: Dark theme `bg-gray-900`, 4-column grid, social links, payment partners, SEO links
- **Homepage**: Hero with gradient, search form, property types grid, featured/recent listings, popular areas, blog, CTA
- **Listing Detail**: Image gallery with arrows + thumbnails, Barikoi map with custom marker, features grid, contact sidebar
- **Search Page**: Filter sidebar, sort controls, map view link, responsive mobile filter toggle
- **Map Search**: Barikoi tiles, Alpine.js reactive, mobile filter panel, results count badge
- **Card Component**: Clean design with listing type badges, price formatting, hover effects
- **BarikoiService**: PHP proxy for Barikoi API (autocomplete, geocode, reverse geocode) with caching
- **API Routes**: `/api/maps/config`, `/api/maps/autocomplete`, `/api/maps/geocode`, `/api/maps/reverse-geocode`

### 📋 Upcoming Phases
- **Phase 03** - Admin Dashboard (CRUD for listings, users, CMS, reports, file management)
- **Phase 04** - User Dashboards & Role Switching (landlord/tenant/agent perspectives)
- **Phase 05** - Monetization, Payments & Growth (bKash/Nagad integration, advertising)
- **Phase 06** - Trust, AI, KoiFind & Rental Services (verification, AI matching, agreements)
- **Phase 07** - Property Management SaaS (buildings, units, tenants, maintenance)
- **Phase 08** - Flutter/Dart Mobile App (MUST NOT start until web platform done)
- **Phase 09** - QA, Security & Deployment
