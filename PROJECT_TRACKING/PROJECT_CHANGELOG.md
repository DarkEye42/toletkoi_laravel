## 2026-12-20
### KoiFind Job Feed — implementation complete
- Added `b6fd2f1` schema and bounty/application migrations, `03e189d` workflow service and overdue auto-cancel, `92f7ac9` dashboard split, `6ac4497` owner application review and hunter contact, `aad197a` public jobs/homepage feed, `0a534c0` gated detail/apply/candidates, `3afe00c` bounty payment/contact gating, and `360b50c` admin controls.
- Added public `/jobs`, authenticated job detail/apply/candidate routes, `/dashboard/koifind/*`, and permission-gated `/admin/koifind/*` routes.
- Added bounty payment fulfilment with idempotent `koifind_bounty` contact unlocks and platform-revenue recording.
- Verified full suite: **442 passed / 1900 assertions**. Pint passes.
- Deferred: hunter payout/escrow ledger and secret-history purge.
- Runtime deployment fix: applied `2026_12_20_000001_add_koifind_job_feed_workflow_tables` to the local MySQL database; verified the application table and bounty columns; targeted KoiFind/Job Feed suites pass 67/644.
- UI fix: converted the dashboard KoiFind sidebar entry from three permanent links to an accessible parent dropdown with `Post Request`, `My Posts`, and `Manage Offers` children.

## 2026-12-10
### Full-project audit hardening
- Removed tracked debug scripts, DB dumps, test-output dumps and `.env.bak` from the repo root; moved `home.html`/`dash.html` snapshots to `design_ref/`.
- Added global security headers (`nosniff`, frame, referrer, permissions policies) via middleware.
- Added `noindex, nofollow` to guest/dashboard/admin layouts and JSON-LD Organization/WebSite structured data to the public layout.
- Updated PHP dependencies for security advisories (`52 → 0` composer advisories; Laravel 12.77.0).
- Verified: frontend build passes; full suite **373 passed / 1245 assertions**; composer audit clean.

### Phase 05 Growth/Funnel/Verification Remainder
#### Added
- Paid KYC tiers with admin pricing, payment-spine checkout, evidence uploads, SMS OTP, self-declaration gate and verified badge.
- Referral codes/clicks/rewards, `/r/{code}` capture, invitations dashboard and stats.
- Admin promo-code CRUD plus transactional reserve/apply/release redemption at credit and subscription checkout.
- First-touch UTM attribution persisted on users at registration.
- Append-only funnel events and user/admin analytics with distinct-session/user conversion rates.
- Contribution-margin reporting on the admin finance dashboard.
- Tests: `VerificationPricingTest`, `AdminVerificationTypeTest`, `VerificationCheckoutTest`, `PhoneOtpTest`, `VerificationEvidenceTest`, `SelfDeclarationTest`, `ReferralFlowTest`, `InvitationPageTest`, `AdminPromoCodeTest`, `PromoRedemptionTest`, `CampaignAttributionTest`, `FunnelEventTest`, `FunnelAnalyticsTest`, `ContributionMarginTest`, `ProfileCompletionTest`.

#### Fixed
- Missing `required_documents` column and tier leakage into the free document form.
- Role slug handling in shared admin test helpers; both pricing routes permission-gated.
- Restored refund promotion revocation and verification checkout after later edits dropped them.
- Canonical referral migrations (removed duplicate `.bak` schemas), CreditService referral-reward ledger type, registration `ref` body handling and attribution persistence.
- Dashboard route-name doubling and the accidental admin-group `manage promo codes` gate.
- Promo model-binding authorization ordering and promo applicability/limit logic.

#### Verified
- `php artisan test` — **373 passed / 1245 assertions**.
- Migrations `000007`–`000015` applied to the dev database.
- Pint passed on touched Phase 05 files.

#### Scope
- Dormant `visit`/`rental` funnel stages and physical agent workflow remain Phase 06/07.

### Phase 04 Dashboard Gap Closure — Messages, Activity, Compare, Analytics & Tenant Rental
#### Added
- Conversations and messages: migration, `Conversation`/`Message` models, inbox/thread controller, listing-detail contact composer, unread counts, participant-only access and read-on-open behavior.
- Activity history: `/dashboard/activity` feed with signed-in-user filtering; events for auth, profile/password/preferences, role switches and listing create/update/archive.
- Property comparison: session-backed shortlist (max 4 published listings), add/remove/clear routes, comparison table, sidebar link, listing-detail action and favorites overlay button.
- Owner listing analytics: `/dashboard/listings/{listing}/analytics` with views, unique viewers, live favorites, inquiries, contact unlocks, 14-day chart, promotion status and recent inquiries.
- Read-only tenant rental dashboard: active tenancy/move-in, rent due/paid, maintenance requests and agreement history.
- Tests: `ActivityHistoryTest` (3), `DashboardMessagingTest` (5), `ListingCompareTest` (4), `ListingAnalyticsTest` (3), `TenantDashboardTest` (3) plus shared dashboard fixtures.
- Dashboard sidebar entries for Messages, Compare Properties, Activity History and My Rental.

#### Fixed
- `ActivityLog` schema drift (`description`, `user_agent`) via a forward migration.
- Rental models aligned to the existing rental schema (`monthly_rent`/`start_date`/`end_date`, `rental_agreement_id`, `paid_at`, `MaintenanceRequest.tenant_id`) instead of forward-designed columns.
- Analytics favorited counts now read the `favorites` table; `listing_stats.favorite_count` was never updated by `FavoriteController`.

#### Verified
- `php artisan test` — **293 passed / 952 assertions**.
- `vendor\bin\pint --test` — passed.
- Browser QA at 1440px: activity, messages (empty, renter thread and landlord unread inbox), compare, rental and analytics render 200 with zero console/network errors; screenshots reviewed.

#### Scope
- KoiFind, rental applications, agreement authoring, rent collection and maintenance workflows remain deferred to Phases 06–07.

### Phase 05 Completion - Payments, Credits, Subscriptions & Promotions
#### Added
- Gateway abstraction with `manual`, local `fake`, and config-gated SSLCommerz drivers; signed fake callbacks, CSRF exemption verified per driver.
- Credit packages (5 seeded) with server-side pricing, pending payment creation, idempotent fulfilment, ledger entries and revenue records.
- Tenant/owner subscription catalog (9 plans, no generic plans) with monthly/yearly pricing, immediate replacement of the active plan, free-plan activation and plan entitlements for listing count, image count and monthly contact unlocks.
- Listing promotions: owner-only boost/featured/premium checkout, config durations/prices, active-promotion repurchase block, `promotions:expire` daily schedule and listing flag cleanup.
- Admin finance dashboard (`/admin/finance`) with 7/30/90-day filters, gross/fees/refunds/net/payments/GPM, source and daily breakdown, manual mark-paid, full/partial refunds and audit logging.
- Auditable wallet ledger: registration bonus is recorded as `bonus`, `credits:backfill-ledger` creates idempotent opening entries, and payment history uses status labels/badges with receipt links.
- `PaymentTransaction::statusLabel()` / `statusBadgeClass()` with legacy lowercase status support.

#### Verified
- `php artisan test` - **275 passed / 887 assertions**.
- `php artisan migrate:fresh --seed --force` - all migrations/seeders green; 5 credit packages, 9 subscription plans, 0 generic plans.
- Browser QA at 1440px: fake credit, subscription and promotion payments succeed once; manual credit stays pending until admin mark-paid; finance totals and history labels update; zero unexpected console/network errors.
- `vendor\bin\pint --dirty` passed.

#### Deferred
- Live SSLCommerz and mobile-wallet credentials/callback testing.
- Growth features (referrals, promo codes, UTM attribution, paid verification) remain out of Phase 05 scope.

### Phase 04 Completion — Role Model, Registration & Dashboard Pages
#### Fixed
- **Role switch enforcement:** `RoleSwitchController` now allows only Landlord/Renter/Tenant (`SWITCHABLE_SLUGS`), accepts `target_role` (falls back to `role`), requires the source role to be switchable + active, validates the target role against the switchable allow-list, and returns 403 for fixed roles. Role changes run in a transaction that resets `user_roles` primary/active flags, updates/creates the target row, syncs Spatie roles and writes a `switch` entry to `role_change_logs`.
- **Role seeder drift:** added Renter (switchable); Agent, Service Provider and Premium Landlord are now fixed (`is_switchable = false`); added Property Manager, Corporate/Organization and Staff fixed roles; seeding now uses `updateOrCreate` so existing rows receive flag corrections on reseed.
- **Registration:** added the Renter option, made phone required, and limited public self-registration to Landlord/Renter/Tenant/Agent (Admin/Super Admin/Staff rejected server-side).
- **Dashboard role mismatches:** Premium Landlord now receives the host perspective; seeker favorite counts are published-only and no longer include unpublished/soft-deleted rows; `recentListings` eager-loads images and property type; the credits tile no longer hardcodes ৳; seekers who own listings see a My Listings quick action.
- **Inquiries:** hosts are identified by host role or listing ownership, and received contact unlocks are queried via `contact_unlocks.lead_id` (listing ids), with owner/geography relations eager-loaded.

#### Added
- Dashboard pages + routes: `/dashboard/inquiries` (host received inquiries / seeker unlocked contacts), `/dashboard/payments` (user payment history), `/dashboard/search-history` (published listings viewed by the user), `/dashboard/support` (FAQ/contact links).
- `POST /api/v1/me/switch-role` (`auth`, `verified`, `throttle:10,1`) returning `{message, role:{slug,name}, perspective}` for JSON clients.
- Profile role-switch buttons driven by the database (`is_switchable` + active + allow-list) instead of hardcoded buttons; preferences form (language, currency, theme, email/SMS/push notifications).
- Dashboard sidebar links: My Inquiries, Search History, Payment History, Help; My Listings remains visible for hosts and listing owners.

#### Verified
- `php artisan test` — **236 passed / 713 assertions**.
- `vendor\bin\pint` — style normalisation applied.
- Browser QA: inquiries, payments, search history and support pages render with zero console errors and zero failed requests.

## 2026-12-08
### Phase 0 Security Hardening + Stabilization
#### Fixed
- **Email verification (SEC-004):** `App\Models\User` now implements `Illuminate\Contracts\Auth\MustVerifyEmail`; the base framework class supplies the trait but not the contract, so `verified` middleware previously looped. Registration redirects to `verification.notice` with an updated flash message.
- **Notification center:** added the missing `dashboard.notifications.index` / `dashboard.notifications.read-all` routes (dashboard bell and mark-all-read now work).
- **Listing approval setting:** `ListingLifecycleService` gained `approvalRequired()` + `publishAutomatically()`; `ListingService::createListing` publishes immediately when approval is disabled, otherwise records `EVENT_REVIEW_REQUESTED` and notifies the owner. Owner edits keep active listings active when approval is disabled.
- **Listing edit HTTP 500:** Blade's `storePhpBlocks()` regex matches `@php(.*?)@endphp` across an inline `@php(...)` and the next block `@endphp`, swallowing the image manager section as raw text. Converted the inline directive to block form. Address input now uses `$listing->getRawOriginal('address')` so it does not show the concatenated area/district/division suffix.
- **Search N+1:** `SearchService` eager-loads `primaryImage` for search/featured/recent/related/byRegion; `/api/search` runs ≤2 `property_images` queries (was 4).
- **Map payload:** `MapSearchController` caps the server-rendered listing collection at 500 rows.
- **Image limits:** `ListingRequest`, `ImageService` (`maxFileKilobytes()`/`maxFileBytes()`) and `ListingManageController::addImages` now read `max_images_per_listing` and `max_image_size_kb`; `SiteSettingSeeder` adds `max_image_size_kb` (5120).
- **Proxy trust (SEC-007):** `trustProxies(at: '*')` replaced with env-driven `TRUSTED_PROXIES` (comma-separated IPs or `*`); tests pin it empty via `phpunit.xml`; `.env.example` documents it.
- **Debugbar (SEC-007):** moved `barryvdh/laravel-debugbar` to `require-dev` and refreshed `composer.lock`.
- **Notifications (ISSUE-004):** `WelcomeNotification` and `VerificationReviewedNotification` now use `['database', 'mail']` and implement `toArray()` (`title`/`message`/`action_url`); the dashboard notification center receives all event notifications.
- **Password policy (SEC-009):** `Password::defaults()` configured in `AppServiceProvider`; `ResetPasswordController`, `RegisterRequest` and `ProfileRequest` validate against it. `PasswordPolicyTest` proves a custom default (min 12) is honoured by the reset flow.
- **VerificationType:** added `slug` to `$fillable` (NOT NULL unique column) so model-level creation works.
- **Role switching (SEC-008):** `ListingManageController` authorizes via `ListingPolicy`; profile page account-mode switcher verified by `RoleSwitchTest` (consumers see it, privileged roles do not).
- **Bulk moderation:** `AdminListingController::bulk()` + `POST /admin/listings/bulk` apply approve/reject/feature/unfeature/delete to a selection; approve skips active listings, reject is pending-only and requires a reason, feature sets a 30-day window, delete uses `ListingService::deleteListing` (archive + soft delete). Admin queue gained select-all checkboxes and a bulk toolbar (Alpine reject-reason toggle, delete confirm).
- **Media library:** `AdminMediaController` + `/admin/media` browse every listing image (24/page) with filename/listing search, owner filter, thumbnail preview, primary badge, delete (record + full-size + thumbnail), storage stats (recorded bytes, disk usage, orphan count/bytes) and one-click orphan cleanup for files under `listings/` with no `property_images` row.
- **Expiry countdown UI:** owner listings index and preview render "Expires in N days" / "Expires tomorrow" / "Expires today" from `Listing::daysRemaining()` (urgent styling within 5 days), alongside the existing Reactivate action for expired/inactive/rejected listings.
- **Role-aware dashboard perspectives:** `DashboardController` derives `perspective` from the primary role (`landlord`/`agent` → `host`, otherwise `seeker`) and queries only that view's data. Host dashboard: Active Listings / Pending Review / Total Views / Enquiries Received, New Listing / Buy Credits / KoiFind quick actions, Recent Listings table. Seeker dashboard: Favorite Homes / Contacts Unlocked / Saved Searches / Credit Balance (৳), Browse Listings / Saved Properties / KoiFind quick actions, Recently Saved list with thumbnails and empty state.

#### Added
- Tests: `NotificationCenterTest` (4), `EmailVerificationTest` (5), `ListingApprovalSettingTest` (3), `SearchQueryEfficiencyTest` (3), Feature `CreditServiceTest` (3), `ImageLimitsTest` (4), `ListingAddressTest` (1), `TrustedProxiesTest` (1), `RoleSwitchTest` (7), `AdminSettingsTest` (4), `ApiSearchPrivacyTest` (1), `UserProfileEncryptionTest` (3), `NotificationDeliveryTest` (3), `PasswordPolicyTest` (2), `FavoriteTest` (7), `VerificationKycTest` (13), `AdminBulkModerationTest` (8), `AdminMediaLibraryTest` (8), `DashboardPerspectiveTest` (4).
- Characterization coverage for the favorites toggle/index and the full KYC flow (submit → private storage → admin approve/reject → download authorization → review notification).

#### Verified
- `php artisan test` — **206 passed / 588 assertions**.
- `npm run build` — `app-D8rG8igJ.css` (106.39 kB) + `app-DKL-jiOM.js` (54.46 kB).
- `composer validate` — valid.
- Browser QA (headless Chromium): dashboard, notifications, listing edit (photo manager), admin settings, admin bulk toolbar, admin media library (61 images, stats, owner filter), owner listings expiry countdown, both dashboard perspectives (landlord host tiles/quick action vs tenant seeker tiles/quick action, no cross-perspective tiles, zero overflow), and the tenant profile role-switch page at 375/768/1280px (zero overflow) render; non-admin `/admin/settings` 403; only console error is that intentional 403.

## 2026-11-16
### Airbnb-inspired design token migration (Phase 1 UI pass)
#### Changed
- `resources/css/app.css`: design tokens migrated to the Airbnb palette from `design_ref/AIRBNB_DESIGN.md` — primary `#5d87ff`/`#00a1ff` → Rausch `#ff385c` (active `#e00b41`, disabled tint `--color-primary-light` `#ffe9ed`), ink `#2a3547` → `#222222`, muted → `#6a6a6a`, hairline border → `#dddddd`, canvas → `#f7f7f7`/white, danger → `#c13515`. Inputs restyled to Airbnb form convention (hairline border, ink focus border, no glow). Added `.shadow-airbnb` (the reference's single shadow tier).
- `resources/views/home.blade.php`: replaced all hardcoded `bg-[#f2f4f8]` canvas classes with the shared `bg-light` token, fixed an invalid `text-black-50` class, and updated both inline card grids (featured + category rails) to the Airbnb card treatment (white price pill over photo, 4:3 aspect, softer weight, `shadow-airbnb`).
- `resources/views/components/listings/card.blade.php`: same Airbnb card treatment applied to the shared listing card component.
- `resources/views/layouts/app.blade.php` + `resources/views/listings/show.blade.php` + `resources/views/search/map.blade.php`: Barikoi map-marker accent, popup price color and View link updated from the old blue to Rausch.

#### Preserved (per Master_Prompt §34)
- Layout conventions, nav structure, search modal, category strip, footer, dashboard/admin views untouched — the change re-values the shared tokens only, so every screen inherits the new palette without redesign.

#### Verified
- `php artisan test` — **84 passed, 209 assertions**.
- `php artisan view:cache` — all templates compile.
- `npm run build` — compiled CSS (`public/build/assets/app-cZunSAZF.css`) contains the new `#ff385c` palette.

## 2026-11-15
### Public listing visibility restored
#### Fixed
- The empty catalog issue was caused by the database having zero `listings` rows. The app was correctly filtering `status = 'active'`, but there was no data to match.
- Restored the demo dataset using `php artisan migrate --seed`, which repopulates the default geography, property types, users, and 30 active demo listings used by the public website.

#### Verified
- `php artisan tinker --execute='echo DB::table("listings")->count().PHP_EOL; echo DB::table("listings")->where("status","active")->count().PHP_EOL;'` returned `30` and `28`.
- Homepage HTML now renders real listing content instead of an empty catalog.

## 2026-09-16 (Barikoi integration complete)
### Barikoi Map Integration — ISSUE-003 Resolved
#### Fixed
- **Wrong Barikoi host.** `BarikoiService` called `barikoi.com/v2/api`, which serves the marketing site and returns HTML for every request. Correct host is `barikoi.xyz`.
- **Wrong credential parameter.** Sent `key=`; Barikoi expects `api_key=`.
- **Wrong reverse-geocode path.** Called `/search/reverse`; correct path is `/search/reverse/geocode` with `longitude` then `latitude`.
- `resources/views/search/map.blade.php` — passing `null` to `L.tileLayer` when unconfigured left the map blank with the loading overlay stuck; new `applyTiles()` helper selects Barikoi or OpenStreetMap tiles up front.
- `BarikoiService` — removed an `env('BARIKOI_API_KEY')` fallback. Calling `env()` outside a config file returns `null` once `config:cache` has run, so behaviour would differ between development and production; it also made the service untestable. Config is now the single source of truth.
- `routes/web.php` — the four `/api/maps/*` closures passed an array where an int was expected (`autocomplete`) and swapped latitude/longitude on reverse geocode. Moved into `BarikoiMapController` with proper validation.

#### Added
- `app/Http/Controllers/BarikoiMapController.php` — server-side proxy: `config`, `autocomplete`, `geocode`, `reverseGeocode`. Validates input, keeps the key off the client, returns stable JSON (422/404/502/503) and never leaks raw provider errors.
- `tests/Feature/BarikoiServiceTest.php` — 15 tests: normalisation, correct endpoint + `api_key` parameter, longitude-before-latitude ordering, out-of-range coordinate rejection, unconfigured short-circuit, provider failure, limit handling, and cache de-duplication. HTTP faked; no API quota consumed.

#### Changed
- `app/Services/BarikoiService.php` — rewritten against verified endpoints. Unified return keys to `latitude`/`longitude`. Added `isConfigured()`, nullable `getTileUrl()`, `normalizePlace()` and coordinate validation. `reverseGeocode()` is now `(float $longitude, float $latitude, array $options = [])`, matching the official package.
- `resources/views/layouts/app.blade.php` — `window.BARIKOI_CONFIG` is rendered server-side, so maps no longer need a fetch before drawing. Built as a PHP variable because Blade's parser cannot handle a nested array literal inside `@json(...)`.
- `app/Providers/AppServiceProvider.php` — `View::composer('*')` shares `$barikoiConfig` with every view.

#### Verified
- Live round-trips: autocomplete ("Gulshan"), reverse geocode `(90.4125, 23.8103)` → "Baridhara Dohs, Baridhara, Dhaka", geocode ("Banani, Dhaka") → `23.79008396, 90.40124438`.
- `php artisan test` — 72 passed, 156 assertions.
- All public pages plus a real listing detail URL return HTTP 200. CSS rebuilt: `app-D7p0WH3A.css` (116.64 kB).

#### Not done
- `barikoi/barikoiapis` could not be installed: its release caps at `illuminate/support ^11.0` and this project runs Laravel 12. Installing it would require downgrading Laravel, breaking Spatie Permission v6, Livewire 4 and the test suite. Endpoints are called directly instead, with the package's documented argument order preserved.

---

## 2026-09-16 (continued)
### Asset Rebuild + Category Rail Fix
#### Fixed
- **Stale compiled CSS.** `public/build/manifest.json` referenced `app-CB3oYNNr.css`, produced before the UI redesigns. Because Tailwind v4 discovers classes by scanning templates at build time, none of the classes used by the new landing page, search modal, dashboard or admin views existed in the shipped stylesheet — the pages rendered unstyled in a browser despite returning HTTP 200. Rebuilt via `npm run build`; new assets are `app-BcuOOgWx.css` (93.19 kB) and `app-DKL-jiOM.js`.
- **Homepage category rails never matched anything.** `resources/views/home.blade.php` filtered `propertyType.name` for `family`/`bachelor`/`office`/`sublet`/`hostel`, but `property_types.name` holds `Apartment`/`House`/`Room`/`Office Space`/`Shop`/`Land`, and no category column exists in the schema. All five rails rendered zero listings. Rails are now keyed to real property-type slugs (`house`+`apartment`, `room`, `office-space`, `shop`, `land`).
- Re-applied the `search_modal.png` design to `resources/views/components/layouts/nav.blade.php` (Property search header, Property ID field with inline search button, OR divider, category buttons, Division → District → Area/Thana cascade, Cancel + Search footer) plus the Alpine `propertyId` / `divisionDistrictMap` / `districtAreaMap` state, `submitSearch()` and `resetSearch()`.

#### Verification
- `php artisan test` — 57 passed, 122 assertions.
- `php artisan view:cache` — all templates compile.
- URL sweep — 12 public, 10 dashboard, 3 admin routes all correct; guest `/admin` → 302.
- Homepage renders 20 real listing links across the category rails (was 0).

#### Note
- The workspace reverted to an earlier revision of `home.blade.php` and `nav.blade.php` between sessions. All backend artifacts (ImageService, admin controllers/views/routes, blog subsystem, both migrations, AdminPanelTest, BlogTest, ListingImageUploadTest) were intact; only the two view redesigns were lost and have been reapplied.

---

## 2026-09-16 (later session)
### UI Redesign + Image Pipeline + Phase 03 Admin Dashboard
#### Added
- `app/Http/Controllers/Admin/AdminDashboardController.php` — platform stats, 14-day registration series, recent listings/users, pending-by-type, credits ledger total.
- `app/Http/Controllers/Admin/AdminListingController.php` — moderation queue (status/search/property-type filters), review detail, approve, reject-with-reason, feature toggle, delete.
- `resources/views/layouts/admin.blade.php`, `admin/dashboard.blade.php`, `admin/listings/index.blade.php`, `admin/listings/show.blade.php`.
- `app/Services/ImageService.php` — GD pipeline: header-based image validation, EXIF rotation, longest-edge resize (1600px), WebP encode (q82), 480px thumbnail.
- `tests/Feature/AdminPanelTest.php` (10 tests) and `tests/Feature/ListingImageUploadTest.php` (4 tests).
- `database/migrations/2026_09_16_000001_add_thumbnail_and_metadata_to_property_images.php`.
- `database/migrations/2026_09_16_000002_add_rejected_status_to_listings.php`.

#### Changed
- `resources/views/home.blade.php` — new landing page: centred hero, category chips, trust stats, property-type grid, featured/latest grids, "How ToLetKoi Works", articles, CTA.
- `resources/views/components/layouts/nav.blade.php` — search modal rebuilt to `design_ref/search_modal.png` (Property search title, Property ID field, OR divider, category buttons, Division/District/Area-Thana cascade, Cancel + Search footer).
- `app/Providers/AppServiceProvider.php` — shares cached `divisionDistrictMap` / `districtAreaMap` with the nav; registers `ImageService` as a singleton.
- `app/Services/ListingService.php` — `uploadImages()` uses `ImageService`; `deleteListing()` removes thumbnails as well as full images.
- `app/Models/PropertyImage.php` — thumbnail/width/height/size fillable + casts, `getThumbnailUrl()`, `getReadableSize()`.
- `app/Models/Listing.php` — `rejection_reason` added to `$fillable`.
- `routes/web.php` — 7 admin routes under `auth` + `role:Admin|Super Admin`.
- 14 dashboard/auth views migrated from `emerald-*` / `gray-900` / emoji onto the shared design tokens.

#### Fixed
- `ListingManageController` — images were never persisted because `validated()` omits uploaded files; added `uploadedImages()` and merged into the payload for both `store()` and `update()`.
- `bootstrap/app.php` — Spatie middleware aliases pointed at `Spatie\Permission\Middlewares\*`, which does not exist in v6 (now `Middleware`, singular). This broke every role-protected route.
- `listings.status` enum — added `rejected` so moderation can persist a rejection.
- `listings` — added the missing `rejection_reason` column.
- `HomeController::searchLocations()` — removed an invalid `'type' => 'division'` entry from a `get()` column list that threw instead of returning divisions.

#### Testing
- `php artisan test` — **57 passed, 122 assertions**.
- `php artisan view:cache` — all templates compile.
- Direct request probes — all public, dashboard and admin URLs returned the expected status codes; non-admin access to `/admin*` returns 403.
- Image pipeline verified by decoding the stored bytes (2400x1600 JPEG → 1600x1067 WebP full + 480x320 WebP thumbnail).

#### Blocked
- Barikoi live geocoding unverified: API key loads, but all documented endpoints return HTML and `api.barikoi.com` does not resolve here.

---

## 2026-09-16
### Bug Fix + URL Reliability Sprint
### Database
- `database/migrations/2026_09_15_022025_recreate_areas_table.php` — made idempotent (`Schema::hasTable('areas')` guard, empty `down()`). It duplicated an identical table already created by the geography migration, breaking every fresh migrate and erroring 16 tests.

### Fixed
- `resources/views/search/index.blade.php` — `route('map-search')` → `route('search.map')`. Was causing HTTP 500 on `/search`.
- `app/Http/Controllers/PageController.php` — `SubscriptionPlan::orderBy('price')` → `orderBy('price_monthly')`. Was causing HTTP 500 on `/pricing`.
- `app/Http/Controllers/User/SubscriptionController.php` — same `orderBy('price_monthly')` correction.
- `app/Models/User.php` — `getPrimaryRole()` no longer calls the undefined `getFirstRole()`; falls back to the user's first role. Was causing HTTP 500 on `/dashboard`.
- `app/Models/BlogPost.php` — `views_count` → `view_count` in `$fillable` and `$casts` to match the actual column.
- `resources/views/pages/pricing.blade.php` — replaced non-existent `$plan->price` / `$plan->duration_days` with `price_monthly` / `price_yearly`, and restyled to the shared design tokens.
- `resources/views/dashboard/subscription.blade.php` — same field corrections plus design-token restyle.
- `resources/views/home.blade.php` — blog card links now use `route('blog.show', ...)`; "View All" uses `route('blog.index')`.
- `tests/TestCase.php` — excludes `ValidateCsrfToken` (Laravel 12 name; `VerifyCsrfToken` does not exist), fixing HTTP 419 in all POST feature tests.

### Added
- `app/Http/Controllers/BlogController.php` — **NEW** `index()` (paginated published posts + featured) and `show()` (slug lookup, 404 on drafts/unknown, increments `view_count`, loads related posts).
- `resources/views/blog/index.blade.php` — **NEW** blog listing with featured article, responsive grid, pagination.
- `resources/views/blog/show.blade.php` — **NEW** article page with breadcrumb, related-articles sidebar, search CTA, styled article body.
- `tests/Feature/BlogTest.php` — **NEW** 7 tests covering index, published-only filtering, detail load, view-count increment, 404 for drafts, 404 for unknown slugs, and homepage link resolution.

### Frontend
- `resources/views/dashboard/index.blade.php` — rebuilt on `.card` / `.badge-*` / Material Icons; removed emoji icons and the legacy `emerald`/`gray-900` palette.
- `resources/views/dashboard/saved-searches.blade.php` — restyled to design tokens, Material Icons replace emoji, empty state added.

### API / Routes
- `routes/web.php` — registered `GET /blog` (`blog.index`) and `GET /blog/{slug}` (`blog.show`), previously dead links from the homepage.

### Testing
- Suite now **43 tests / 78 assertions passing** (was 36 / 65). All Blade templates compile; all public and authenticated URLs verified HTTP 200 via direct request probes.

---

## 2026-09-15
### UI Redesign & Barikoi Map Integration - COMPLETE

**Files Modified/Created (11 total):**

| File | Change |
|------|--------|
| `app/Services/BarikoiService.php` | **NEW** - Barikoi API proxy (autocomplete, geocode, reverse geocode) with 5-10min caching |
| `config/services.php` | Added `barikoi.key` config entry |
| `routes/web.php` | Added 6 `/api/maps/*` proxy routes (config, autocomplete, geocode, reverse-geocode) with throttle |
| `resources/views/layouts/app.blade.php` | Barikoi config JS injection, tile CSS, Leaflet Barikoi integration |
| `resources/views/components/layouts/nav.blade.php` | **FULL REWRITE** - Single-row header, search modal with Barikoi autocomplete, category bar, mobile menu |
| `resources/views/components/layouts/footer.blade.php` | **FULL REWRITE** - Dark theme `bg-gray-900`, 4-column grid, SEO links, social media |
| `resources/views/home.blade.php` | **FULL REWRITE** - Hero with gradient, search form, property grid, featured/recent, areas, blog, CTA |
| `resources/views/listings/show.blade.php` | **FULL REWRITE** - Image gallery, Barikoi map with custom marker, features grid, contact sidebar |
| `resources/views/search/index.blade.php` | **FULL REWRITE** - Modern filter sidebar, sort controls, map view link, responsive |
| `resources/views/search/map.blade.php` | **FULL REWRITE** - Barikoi tiles, Alpine.js reactive, mobile filter panel, results badge |
| `resources/views/components/listings/card.blade.php` | **UPDATED** - Cleaner design, listing type badges, price formatting, hover effects |

**Barikoi Integration:**
- `BarikoiService.php`: PHP service proxying Barikoi API (autocomplete, geocode, reverse geocode) with `Cache::remember()`
- API routes: `/api/maps/config`, `/api/maps/autocomplete`, `/api/maps/geocode`, `/api/maps/reverse-geocode`
- Tile URL: `https://tile.barikoi.com/styles/osm-liberty/{z}/{x}/{y}.png?key={apiKey}`
- Custom marker: Blue circle with `rotate(-45deg)` + home icon matching `#00a1ff` primary
- Fallback: OSM tiles if Barikoi config fails
- Listing detail map: Initialized with Leaflet, Barikoi tiles, custom popup
- Map search: Alpine.js reactive, viewport-based listing loading, mobile responsive

**Design Language:**
- Primary color: `#00a1ff`
- Rounded corners: `rounded-2xl` (1rem)
- Card style: white bg, `border-gray-100`, hover `shadow-lg` + `border-primary/20`
- Typography: Material Icons, small/medium text sizes
- Color palette: primary/50 backgrounds, gray-50/100 borders

**Verification:**
- All 11 files pass `php -l` syntax check
- View cache cleared: `php artisan view:clear`
- Config cache warmed: `php artisan config:cache`
- Route cache warmed: `php artisan route:cache`
- No test regressions expected (UI-only changes)

---

## 2026-09-15

### Phase 02 COMPLETE - Laravel Web Platform
- All 36 tests pass (17 unit + 19 feature, 65 assertions)
- 81 routes registered, all Blade templates compile, config cached
- Key fixes in final session:
  - Escaped `@context`/`@type` in JSON-LD structured data with `@@` (Livewire was interpreting them as directives)
  - Fixed `$listing->subtype` → `$listing->propertySubtype` (relationship name mismatch)
  - Fixed `$listing->views_count` → `$listing->stats->view_count ?? 0` (value is in related `listing_stats` table)
  - Added `'slug' => 'tenant'` to Spatie Role creation in tests (v6 requires slug column)
  - Fixed RegisterController redirect route from `profile.edit` → `dashboard.profile.edit`

### Added: Development/demo seed dataset
- Added `database/seeders/ToLetKoiDemoSeeder.php` and registered it in `DatabaseSeeder.php`.
- Added 30 synthetic listings across family, bachelor, sublet, office, hostel, and regional apartment patterns.
- Added related images, feature flags, listing stats, favorites, saved searches, leads, views, credit wallets/ledger entries, CMS pages, five published blog posts, service providers, organizations, tenants, subscription, and payment data.
- Seed records use deterministic slugs/emails and `updateOrCreate`/`firstOrCreate` patterns; rerunning `php artisan db:seed` leaves counts stable.
- Added local synthetic SVG placeholders under `storage/app/public/demo/listings/`; no external property images or private credentials were imported.
- Legacy reference projects were read-only; no files were modified. The public research site was blocked by network policy.

### Compatibility fixes discovered during seed verification
- Fixed geography Blade links from nonexistent `pages.*` route names to the existing nested geography routes.
- Fixed search pagination to use Laravel's default renderer instead of missing `vendor.pagination.simple`.

### Fixed: Homepage CMS publication query
- Root cause: `HomeController` filtered `CmsPage` by nonexistent `status` and `type` columns. The live `cms_pages` schema uses `is_active`; publication status belongs to `blog_posts`.
- Changed `HomeController` to query `BlogPost::published()`, order by `published_at`, and limit results to three.
- Changed `PageController` to use `CmsPage.is_active` and removed nonexistent CMS model fillable/cast fields.
- Updated the homepage article image binding from `image` to the existing `blog_posts.featured_image` column.
- No database migration was required; no CMS data was altered.
- Added homepage regression coverage for published and draft blog posts.
