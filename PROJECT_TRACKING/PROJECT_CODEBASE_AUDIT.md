# ToLetKoi — Phase 0 Complete Codebase Audit

**Audit Date:** 2026-12-08
**Auditor:** Principal Software Architect / Senior Laravel Engineer
**Repository:** `c:\Antigravity_New_Apps\toletkoi_laravel`

---

## 1. Executive Summary

ToLetKoi is an existing **Laravel 12.69.2** modular-monolith application running on **PHP 8.2.12** with a **MariaDB 10.4.32** local development database (`69` tables, `16` applied migrations) and a **Tailwind CSS v4 + Vite 7 + Alpine.js 3 + Leaflet 1.9.4** frontend.

The core public browsing, search, Barikoi map proxy, GD WebP image processing pipeline, listing lifecycle automation, contact unlock credit deduction, user listing CRUD, and Phase 03 Admin moderation/content/user/reports modules are substantially built and pass **120 PHPUnit tests (321 assertions)** under SQLite `:memory:` as well as Vite production builds (`npm run build`).

However, source-level auditing uncovered **critical security, runtime, and schema-drift blockers** that must be stabilized before Phase 1 MVP sign-off:
1. **Unauthenticated Contact PII Exposure (CRITICAL):** `GET /api/search` and `GET /api/search/ajax` serialize raw `Listing` models (which have no `$hidden` list) and `$listing->user`, leaking `contact_name`, `contact_phone`, `contact_email`, and owner email in JSON without contact unlock.
2. **Broken Registration Verification Flow (HIGH):** `/dashboard/*` and `/api/listings/{listing}/unlock-contact` enforce `verified` middleware, but `routes/web.php` defines **no `verification.notice` route**, and `RegisterController` auto-logs in unverified users and redirects to `/dashboard/profile` — causing a `Route [verification.notice] not defined` HTTP 500 for newly registered users.
3. **Barikoi API Key Exposure (HIGH):** `AppServiceProvider` and `BarikoiMapController::config()` send `api_key` in `window.BARIKOI_CONFIG` and `/api/maps/config` even though `BarikoiService::getTileUrl()` returns `null` (tiles fall back to OSM) and the frontend never uses `api_key`.
4. **Stored XSS in Map Popups & Cards (HIGH):** `resources/views/listings/show.blade.php` and `resources/views/search/map.blade.php` concatenate `listing.title` and `listing.address` unescaped into Leaflet `.bindPopup()` and `card.innerHTML`.
5. **Broken `RoleChangeLog` & Desynced `user_roles` Table (HIGH):** Live DB has `25` rows in `model_has_roles` and `0` rows in `user_roles`. `User::getPrimaryRole()` and `AdminUserController::index()` rely on `user_roles`, causing role filters/counts to return 0 and primary role displays to return `null`. Furthermore, `RoleChangeLog` references non-existent `App\Models\Role`, crashing `/admin/users/{id}` when role logs exist.
6. **Mock/Broken Secondary Modules & Drift:** `SocialLoginController` imports missing `laravel/socialite`; `CreditController::purchase()` and `SubscriptionController::subscribe()` have missing route parameters, mismatched column names, and simulated/no-op payments; `KoiFindController` targets non-existent columns on `koifind_requests`; `SearchController` / `SearchService` ignore `type=`, `property_id=`, and `loc=` emitted by the top category bar, nav search modal, and homepage hero.

---

## 2. Repository Inventory

| Directory / File | Count / Purpose | Key Contents |
|---|---|---|
| `app/Console/Commands/` | 3 Artisan commands | `ExpireListings`, `SendListingExpiryReminders`, `ArchiveExpiredListings` |
| `app/Exceptions/` | 1 exception | `InsufficientCreditException` |
| `app/Http/Controllers/` | 27 controllers | 9 Public/API, 5 Auth, 9 User Dashboard, 7 Admin (`Admin*`), base `Controller` |
| `app/Http/Middleware/` | 2 custom middlewares | `EnsureListingOwner`, `ForceTunnelRoot` |
| `app/Http/Requests/` | 8 Form Requests | `ListingRequest`, `SearchRequest`, `ProfileRequest`, `ContactRequest`, `KoiFindRequest`, `Auth\{Login,Register,ForgotPassword}Request` |
| `app/Models/` | 46 Eloquent models | Identity, Geography, Marketplace, Monetization, KoiFind, Rental, SaaS PM, Content, Audit |
| `app/Notifications/` | 10 notification classes | Welcome, ContactUnlocked, ContactMessageReceived, Listing{Submitted,Approved,Rejected,ExpiryReminder,Expired}, NewInquiry, VerificationReviewed |
| `app/Policies/` | 1 policy | `ListingPolicy` (unused by controllers; middleware/inline checks used instead) |
| `app/Providers/` | 1 service provider | `AppServiceProvider` (service singletons, tunnel URL override, view composers) |
| `app/Services/` | 6 service classes | `BarikoiService`, `CreditService`, `ImageService`, `ListingLifecycleService`, `ListingService`, `SearchService` |
| `app/helpers.php` | Global helper | `setting()` (static per-process cache over `site_settings`) |
| `bootstrap/` | Boot & middleware config | `app.php` (Spatie aliases, TrustProxies, ForceTunnelRoot, API 401 renderer), `providers.php` |
| `config/` | 10+ config files | `app.php` (`Asia/Dhaka`), `auth.php`, `database.php`, `filesystems.php`, `permission.php`, `services.php`, `session.php` |
| `database/migrations/` | 16 migration files | Creating 69 tables across core Laravel, Spatie, Geography, Identity, Marketplace, Monetization, Rental/SaaS, Content/Audit |
| `database/seeders/` | 10 seeder classes | `DatabaseSeeder`, `RoleSeeder`, `PropertyTypeSeeder`, `GeographySeeder`, `CreditPackageSeeder`, `SubscriptionPlanSeeder`, `SiteSettingSeeder`, `VerificationTypeSeeder`, `AdminUserSeeder`, `ToLetKoiDemoSeeder` |
| `database/factories/` | 1 factory | `UserFactory` |
| `resources/views/` | 60+ Blade templates | Layouts (`app`, `dashboard`, `admin`, `guest`), components, public, auth, dashboard, admin, pages, blog |
| `routes/` | 2 route files | `web.php` (113 registered routes including `/api/*` proxies), `console.php` (scheduler) |
| `tests/` | 15 test files | 3 Unit suites, 12 Feature suites (120 tests / 321 assertions) |
| `PROJECT_TRACKING/` | Tracking & reference docs | 10 tracking markdown files + `REFERENCE_ANALYSIS/` |

---

## 3. Technology Stack

- **PHP:** `8.2.12` CLI (ZTS Visual C++ 2019 x64, Windows XAMPP); `composer.json` requires `^8.2`.
- **Framework:** Laravel Framework `12.69.2`.
- **Composer Production Dependencies (`composer.json`):**
  - `laravel/framework: ^12.0`
  - `spatie/laravel-permission: ^6.25` (v6.25.0 installed)
  - `livewire/livewire: ^4.4` (v4.4.5 installed)
  - `predis/predis: ^3.0`
  - `barryvdh/laravel-debugbar: ^4.4` (**Issue:** listed under `require` instead of `require-dev`)
  - `laravel/tinker: ^2.10.1`
- **Composer Dev Dependencies:** `fakerphp/faker`, `laravel/pail`, `laravel/pint`, `laravel/sail`, `mockery/mockery`, `nunomaduro/collision`, `phpunit/phpunit: ^11.5.50`.
- **Composer Lock Status:** `composer validate --no-check-publish` reports `composer.lock` is out of date with `composer.json` (exit code 1).
- **Missing Expected Packages:** `laravel/sanctum` (not installed), `laravel/socialite` (not installed, though imported in `SocialLoginController`).
- **Frontend Stack (`package.json`):** `tailwindcss ^4.0.0`, `@tailwindcss/vite ^4.0.0`, `vite ^7.0.7`, `laravel-vite-plugin ^2.0.0`, `axios ^1.11.0`, `concurrently ^9.0.1`. Runtime CDN libraries: Alpine.js 3.x (+ `@alpinejs/collapse`), Leaflet 1.9.4, Google Material Icons + Plus Jakarta Sans + Noto Sans Bengali.
- **Node/Vite:** Node `v26.7.0`, npm `12.0.2` at `C:\Program Files\nodejs` (not on default system PATH). `npm run build` compiles `app-CCHdPflF.css` (105.76 kB) and `app-DKL-jiOM.js` (54.46 kB).

---

## 4. Database Inventory

**Live Connection Verified:** `mysql` driver -> **MariaDB `10.4.32-MariaDB-log`** (`69` tables, `16` migrations all `[1] Ran`).
**Test Connection:** SQLite `:memory:` configured in `phpunit.xml`.

Key table groups and live row counts (2026-12-08):
- **Laravel Core & Auth (`6` tables):** `users` (25), `password_reset_tokens` (0), `sessions` (17), `cache` (5), `cache_locks` (0), `jobs` (0), `job_batches` (0), `failed_jobs` (0).
- **Spatie RBAC & Identity (`8` tables):** `roles` (7), `permissions` (40), `model_has_roles` (25), `model_has_permissions` (0), `role_has_permissions` (109), `user_roles` (**0** — desynced!), `role_change_logs` (0), `user_profiles` (25), `user_preferences` (22).
- **Geography (`3` tables):** `divisions` (8), `districts` (64), `areas` (578). *(Note: `2026_09_15_022025_recreate_areas_table` is an idempotent no-op).*
- **Marketplace / Property Rental (`9` tables):** `property_types` (10), `property_subtypes` (33), `listings` (30), `property_images` (60), `listing_features` (30), `listing_stats` (30), `listing_views` (15), `listing_lifecycle_events` (0), `favorites` (10), `saved_searches` (10).
- **Monetization & Contact Unlock (`8` tables):** `credit_wallets` (19), `credit_transactions` (45), `credit_packages` (5), `subscription_plans` (5), `subscriptions` (1), `subscription_transactions` (0), `payment_transactions` (1), `contact_unlocks` (0), `leads` (10).
- **KoiFind (`3` tables):** `koifind_requests` (0), `koifind_candidates` (0), `koifind_shortlists` (0).
- **Verification / KYC (`3` tables):** `verification_types` (4), `verifications` (0), `verification_documents` (0).
- **Rental & Property Management SaaS (`12` tables — Phase 2+ scope):** `rental_applications` (0), `rental_agreements` (0), `rent_payments` (0), `organizations` (2), `property_buildings` (0), `property_units` (0), `unit_occupancies` (0), `tenants` (2), `tenant_notes` (0), `maintenance_requests` (0), `maintenance_assignments` (0), `property_expenses` (0), `organization_staff` (0), `service_categories` (2), `service_providers` (2).
- **Content, Audit & System (`7` tables):** `cms_pages` (2), `blog_posts` (5), `blog_comments` (0), `site_settings` (32), `contact_messages` (0), `notifications` (0), `audit_logs` (0), `activity_logs` (10).

**Verified Schema Mismatches & Risks:**
1. `user_profiles.division_id`, `district_id`, `area_id` are `varchar` strings without foreign keys (`2026_09_15_000002_create_identity_tables.php`).
2. `contact_unlocks.lead_id` references `listings(id)` (misnamed FK column, though unique index `contact_unlocks_user_lead_unique` protects against double-charge).
3. `subscription_plans` lacks `contact_unlocks_per_month` (referenced by `CreditService::hasSubscriptionAllowance`) and `duration_days` (referenced by `SubscriptionController`).
4. `subscriptions` uses `subscription_plan_id`, `billing_cycle`, `amount`, whereas `SubscriptionController` & `dashboard/subscription.blade.php` reference `plan_id` and `auto_renew`.
5. `koifind_requests` uses `criteria` (JSON) and `preferred_area` with status enum `['pending','assigned','in_progress','completed','cancelled']`, whereas `KoifindRequest` model & `KoiFindController` reference non-existent columns (`title`, `property_type_id`, `listing_type`, `preferred_areas`, `status='active'`).
6. `listings` table has no `security_deposit` or `is_negotiable` columns (price_type has `'negotiable'`).

---

## 5. Model Inventory

All 46 models reside in `app/Models/`. Key findings:
- **`Listing`**: SoftDeletes enabled; relationships (`user`, `propertyType`, `propertySubtype`, `division`, `district`, `area`, `images`, `primaryImage`, `features`, `stats`, `views`, `favorites`, `leads`, `lifecycleEvents`, `approvedBy`); scopes (`active`, `published`, `pending`, `featured`, `promoted`, `forRent`, `forSale`, etc.). **Gap:** Missing `$hidden` for `contact_name`, `contact_phone`, `contact_email`, `rejection_reason`, `approved_by` — exposed via `SearchController::apiSearch()`.
- **`User`**: Uses `HasRoles`, `Notifiable`, `HasFactory`. **Gap:** `getPrimaryRole()` checks `user_roles` only and never falls back to Spatie's `roles()` relation (`model_has_roles`), returning `null` for all 25 seeded users. Also lacks `roles` synchronization helper and role-transition rules.
- **`UserProfile`**: **Gap:** `nid_number` is unencrypted plaintext; `fillable` uses `social_facebook`/`social_instagram`/`social_linkedin` while `ProfileController` uses `facebook`/`twitter`/`linkedin`.
- **`RoleChangeLog`**: **Bug:** `previousRole()` and `newRole()` reference `App\Models\Role::class` (non-existent; must be `Spatie\Permission\Models\Role::class`).
- **`CreditWallet`**: **Bug:** `credit()`/`debit()` omit `user_id` on `CreditTransaction` creation, and `debit()` throws `\InsufficientCreditException` (missing `App\Exceptions\` namespace).
- **`PropertyImage`**: Well-aligned with `thumbnail_path`, `width`, `height`, `size` and helper methods.
- **`KoifindRequest` / `KoifindCandidate`**: `$fillable`/`$casts` out of sync with `2026_09_15_000006` migration schema.

---

## 6. Route Inventory

`php artisan route:list --except-vendor` reports **113 routes** in `routes/web.php`:
- **Public & SEO (18 routes):** `/`, `/search`, `/search/map`, `/listings`, `/listing/{district}/{area}/{propertyType}/{propertySubtype}/{listing}`, `/division/...`, `/property-type/{propertyType}`, `/page/{slug}`, `/pricing`, `/contact` (GET/POST throttled), `/about`, `/faq`, `/blog`, `/blog/{slug}`, `/sitemap.xml`.
- **Internal AJAX / Map Proxy (12 routes):** `/api/locations/search`, `/api/maps/{config,autocomplete,geocode,reverse-geocode}`, `/api/search`, `/api/search/ajax`, `/api/areas`, `/api/divisions`, `/api/districts/{id}`, `/api/areas/{id}`, `/api/favorites/{listing}`, `/api/listings/{listing}/unlock-contact`.
- **Auth (12 routes):** `/register`, `/login`, `/forgot-password`, `/reset-password/{token}`, `/login/{provider}` (+ callback), `/logout`. **Missing:** `verification.notice` and email verification handler routes while `verified` middleware is active on `/dashboard/*`!
- **User Dashboard (29 routes under `/dashboard/*` with `['auth', 'verified']`):** Dashboard, profile, preferences, listings CRUD + duplicate + reactivate + 4 image endpoints, favorites, saved searches, credits, subscriptions, KoiFind, verification. *(Note: target spec mentions `/user/*`, existing convention is `/dashboard/*` — preserve `/dashboard/*` for backward compatibility).*
- **Admin Dashboard (42 routes under `/admin/*` with `['auth', 'role:Admin|Super Admin']`):** Overview, listings moderation + destroy, verification review + private doc download, user CRUD + role change + verify toggle, blog + comment moderation, CMS pages, reports. **Missing:** Admin site settings & property category management routes.

---

## 7. Controller Inventory

- **Public Controllers (`8`):** `HomeController`, `ListingController`, `SearchController`, `MapSearchController`, `BarikoiMapController`, `ContactController`, `PageController`, `BlogController`.
- **Auth Controllers (`5`):** `RegisterController`, `LoginController`, `ForgotPasswordController`, `ResetPasswordController`, `SocialLoginController` (broken: missing `laravel/socialite`).
- **User Controllers (`9`):** `DashboardController`, `ProfileController`, `ListingManageController`, `FavoriteController`, `SavedSearchController`, `CreditController`, `SubscriptionController`, `KoiFindController`, `VerificationController`.
- **Admin Controllers (`7`):** `AdminDashboardController`, `AdminListingController`, `AdminVerificationController`, `AdminUserController`, `AdminBlogController`, `AdminCmsPageController`, `AdminReportController`.

---

## 8. Service Inventory

| Service | Status | Notes |
|---|---|---|
| `BarikoiService` | `IMPLEMENTED` | Calls `barikoi.xyz/v2/api` (`autocomplete`, `rupantor/geocode`, `reverse/geocode`), bounded timeouts/retries, caching. `getTileUrl()` returns `null` (OSM fallback). |
| `ImageService` | `IMPLEMENTED` | GD validation (`getimagesize`), EXIF rotation, max edge 1600px, WebP q82 + 480px thumb. |
| `ListingLifecycleService` | `IMPLEMENTED` | Transactional approve/reject/resubmit/reactivate, expiry, day 25/28 reminders, 60-day retention archive + media cleanup, `AuditLog` + `ListingLifecycleEvent`. |
| `ListingService` | `IMPLEMENTED` | Transactional listing create/update/delete/duplicate, image upload/reorder/primary/delete with orphan cleanup, view stats. |
| `SearchService` | `PARTIAL` | DB filtering, eager loading, bounding-box + Haversine radius search, sorting. **Gaps:** Ignores `type`, `property_id`, `loc`, `parking`/`lift`/feature filters; SQLite `distance` sort crashes when `lat`/`lng` passed without SQL distance column. |
| `CreditService` | `PARTIAL` | Row-locked transactional `deductForUnlock()` with idempotency. **Gaps:** `hasSubscriptionAllowance()` queries non-existent `contact_unlocks_per_month`; wallet `total_spent`/`total_earned` counters not updated; `addCredits()` lacks `lockForUpdate()`. |

---

## 9. Existing Feature Matrix

See [PROJECT_FEATURE_MATRIX.md](file:///c:/Antigravity_New_Apps/toletkoi_laravel/PROJECT_TRACKING/PROJECT_FEATURE_MATRIX.md) for the complete 22-module (A–V) matrix.

---

## 10. Security Findings

See [PROJECT_SECURITY_AUDIT.md](file:///c:/Antigravity_New_Apps/toletkoi_laravel/PROJECT_TRACKING/PROJECT_SECURITY_AUDIT.md) for full details. Top blockers:
1. `SEC-001` (Critical): Contact PII leaked in `/api/search` & `/api/search/ajax`.
2. `SEC-002` (High): `BARIKOI_API_KEY` leaked to HTML/JSON client config.
3. `SEC-003` (High): Stored XSS in Leaflet popups (`listings/show.blade.php`, `search/map.blade.php`).
4. `SEC-004` (High): Missing `verification.notice` route breaks newly registered users hitting `verified` middleware.
5. `SEC-005` (High): Mocked unverified credit purchase / subscription activation endpoints.
6. `SEC-006` (Medium): Plaintext `nid_number` in `user_profiles`; `barryvdh/laravel-debugbar` in production `require`.

---

## 11. Performance Findings

1. **`card.blade.php` N+1 Query:** `$listing->area->district?->name` triggers an extra query per card when `SearchService` eager loads `district` and `area` (instead of `area.district`).
2. **`AdminListingController::index`:** Executes 5 separate `COUNT(*)` queries instead of a single grouped query; `AdminDashboardController` loads all pending listings into memory via `->get()->groupBy(...)` instead of SQL `GROUP BY`.
3. **`MapSearchController::index`:** Executes `->get()` with no `limit()` on all geo-tagged active listings, even though `search/map.blade.php` immediately fetches listings via `/api/search/ajax` (`limit(50)`).
4. **`setting()` Helper Static Cache:** `app/helpers.php` uses a function-scoped `static $cache` that never invalidates when `SiteSetting` rows are updated in tests or admin UI.
5. **Views Cached / Debugbar:** `barryvdh/laravel-debugbar` is in `require` and collects query/view telemetry whenever `APP_DEBUG=true`.

---

## 12. Test Results

Executed `php artisan test` on 2026-12-08 (SQLite `:memory:`):
- **Total:** `120 passed (321 assertions)`, `0` failed, `Duration: 70.78s`.
- **Frontend Build:** `npm run build` succeeded in `1.32s` (`app-CCHdPflF.css` 105.76 kB, `app-DKL-jiOM.js` 54.46 kB).
- **Coverage Gaps:** No tests exist for `/api/search` PII redaction, registration followed by `/dashboard/profile` redirect, `RoleChangeLog` on `admin/users/{id}`, role switching (Tenant -> Landlord), feature filters/checkboxes, `MapSearch` XSS safety, or admin settings/categories CRUD.

---

## 13. Deployment Readiness

**Status:** **NOT READY FOR PRODUCTION** until Phase 0 security fixes (`SEC-001`–`SEC-005`), `composer.lock` sync, `laravel-debugbar` dev-only scoping, and SiteChai PHP/MySQL/cron verification are completed. See [PROJECT_DEPLOYMENT_GUIDE.md](file:///c:/Antigravity_New_Apps/toletkoi_laravel/PROJECT_TRACKING/PROJECT_DEPLOYMENT_GUIDE.md).

---

## 14. Missing Features (Phase 1 Scope)

1. Email verification notice/resend/verify flow (or removing hard `verified` block on basic dashboard while keeping it/phone verification clear).
2. Nav category bar (`type=family|bachelor|office|sublet|hostel|shop`), property ID search (`property_id`), location query (`loc`), and feature filters wired into `SearchService` + `SearchRequest` + `search/index.blade.php`.
3. Property features checkboxes in `dashboard/listings/create.blade.php` & `edit.blade.php`, and aligned feature display in `listings/show.blade.php`.
4. Leaflet CSS/JS + `BARIKOI_CONFIG` loaded in `layouts/dashboard.blade.php` so the interactive map picker works during listing creation/editing.
5. Owner listing preview page (`/dashboard/listings/{listing}`), explicit submit/withdraw/deactivate actions, and clean action icons in `dashboard/listings/index.blade.php`.
6. Tenant-to-Landlord (Home Owner) role-transition workflow with `RoleChangeLog` audit trail.
7. Admin Site Settings & Property Category/Subtype management UI + routes.
8. Database notifications (`'database'` channel alongside `'mail'` when mail is configured) and dashboard notification feed/mark-read.
9. Safe disabling/guarding of mock payment purchase/subscribe buttons unless a real gateway or manual admin approval flow is active.

---

## 15. Technical Debt

1. Dual role tables (`model_has_roles` vs `user_roles`) out of sync across seeders, registration, and admin UI.
2. `RoleChangeLog` broken `App\Models\Role` import.
3. Broken relative links in `nav.blade.php` (`programs/affiliate/earn-money`, `career/feeds`, `create/order/home`).
4. `layouts/dashboard.blade.php` rendering `Auth::user()->getPrimaryRole()` as raw JSON.
5. `dashboard/listings/edit.blade.php` unformatted Carbon `available_from` in `<input type="date">`.
6. `composer.lock` out of date; `barryvdh/laravel-debugbar` in `require`.
7. `ListingPolicy` exists but controllers rely on ad-hoc checks + middleware.

---

## 16. Critical Blockers

1. **External Credentials Absent:** No Google/Facebook OAuth credentials (`laravel/socialite` not installed), no live bKash/Nagad/SSLCommerz payment gateway credentials, and SMTP mail is set to `log` locally. *(Per §19, live payment activation requires approval; Phase 1 must not expose fake instant-credit purchase bypasses).*
2. **Database Version Check Needed for Target Host:** Local runs MariaDB 10.4.32; target production requires MySQL 8.0+ compatibility verification on SiteChai.

---

## 17. Recommended Fixes

Execute immediately in **Phase 0 Stabilization** before Phase 1 feature expansion:
1. Hide `contact_name`, `contact_phone`, `contact_email` on `Listing` (`$hidden`) and sanitize `/api/search` JSON response via explicit DTO/array transformation.
2. Remove `api_key` from `AppServiceProvider` `$barikoiConfig` and `BarikoiMapController::config()`.
3. Escape all dynamic strings in Leaflet popups and map cards (`listings/show.blade.php`, `search/map.blade.php`).
4. Fix `RegisterController`, `AdminUserSeeder`, `ToLetKoiDemoSeeder`, `User::getPrimaryRole()`, `AdminUserController`, and `RoleChangeLog` so `user_roles` and `model_has_roles` stay synchronized and `Role` imports `Spatie\Permission\Models\Role`.
5. Implement email verification routes (`verification.notice`, `verification.verify`, `verification.send`) cleanly so newly registered users are never hit with a 500 error.
6. Fix `setting()` cache invalidation, `CreditService` ledger/wallet totals, `SearchService` SQLite distance sorting, `layouts/dashboard.blade.php` role display, and `dashboard/listings/index.blade.php` empty buttons.


## 2026-12-20 - KoiFind implementation status

- KoiFind Job Feed is implemented end-to-end: public /jobs, authenticated application/candidate flow, dashboard owner actions, bounty checkout/contact gating, and permission-gated admin controls.
- Migration: 2026_12_20_000001_add_koifind_job_feed_workflow_tables.php adds bounty fields to koifind_requests and creates koifind_applications.
- Verification: **442 tests passed / 1900 assertions**; `vendor\bin\pint --test` passes.
- Deferred: hunter payout/escrow ledger; secret rotation and .env.bak history purge.

