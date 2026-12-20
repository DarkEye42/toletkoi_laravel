# ToLetKoi - Next Task

**Last Updated:** 2026-12-10 (Phase 05 growth/funnel/verification remainder complete)

## 2026-12-20 — Current Priority Update

The KoiFind Job Feed implementation is complete and verified. Remaining priorities:
1. Design and implement hunter payout/escrow ledger semantics and payout reporting.
2. Configure and monitor Laravel scheduler execution for `koifind:auto-cancel-overdue`.
3. Complete live gateway credentials and callback verification for bounty, credits, subscriptions and promotions.
4. Rotate previously exposed secrets and purge sensitive `.env.bak` history when explicitly approved.
5. Continue physical verification workflow and remaining Phase 07 rental/property-management scope.

## Latest: Phase 05 Growth/Funnel/Verification Remainder [COMPLETE]

### Delivered
- **Paid verification:** five tiers (phone ৳0, tenant/owner ৳149, property ৳399, physical ৳699), admin pricing, checkout fulfilment, evidence upload, SMS phone OTP, self-declaration KYC gate and verified badge.
- **Growth:** referral codes/clicks/rewards, invitations dashboard, admin promo CRUD, transactional promo redemption lifecycle.
- **Attribution/funnel:** first-touch UTM capture, `funnel_events` instrumentation, user/admin funnel analytics.
- **Finance:** contribution-margin tiles (referral cost, promo cost, margin and margin %).
- **Tests:** full suite **373 passed / 1245 assertions**; migrations `000007`–`000015` applied.

### Next Tasks
1. **Phase 06 — Trust, AI, KoiFind:** physical verification workflow, dormant visit/rental funnel stages, AI matching, KoiFind stabilization, rental applications/agreements.
2. **Phase 07 — Property Management SaaS:** buildings, units, tenants, rent collection, maintenance workflows.
3. **Phase 08 — Flutter/Dart app** after the web platform is locked.
4. **Phase 09 — QA/security/deployment:** live gateway credentials/callback, production hardening.
5. **Carry-over:** live SSLCommerz testing, social login credentials, curated commits for the locally completed Phase 05 remainder if not already committed.

## Previous: Phase 04 Dashboard Gap Closure [COMPLETE]

### Delivered
- **Messages:** `Conversation`/`Message` tables and models, inbox/detail views, listing contact composer, participant authorization, unread counts and read-on-open behavior.
- **Activity history:** `/dashboard/activity` with a signed-in-user-only feed; events recorded for login/logout, profile/password/preferences changes, role switches and listing create/update/archive.
- **Comparison:** session-backed shortlist of up to 4 published listings with add/remove/clear routes, comparison table, sidebar link, listing-detail button and favorites overlay.
- **Listing analytics:** owner-only `/dashboard/listings/{listing}/analytics` with five live KPI tiles, 14-day views chart, active promotion and recent inquiries.
- **Tenant rental panel:** read-only `/dashboard/rental` with active tenancy, monthly rent/deposit, upcoming and paid rent, maintenance requests and agreement history; rental models aligned to the real schema.
- **Tests:** `ActivityHistoryTest` (3), `DashboardMessagingTest` (5), `ListingCompareTest` (4), `ListingAnalyticsTest` (3), `TenantDashboardTest` (3). Full suite **293 passed / 952 assertions**; Pint passed.
- **QA:** Browser-verified activity, messages (empty, composed thread and owner inbox), compare, rental and analytics at 1440px with zero console/network errors.

### Next Tasks
1. **Phase 06 — Trust, AI, KoiFind:** verification polish, AI matching, KoiFind schema stabilization, rental applications and agreements.
2. **Phase 07 — Property Management SaaS:** buildings, units, tenants, rent collection and maintenance workflows.
3. **Phase 08 — Flutter/Dart app** after the web platform is locked.
4. **Phase 09 — QA, security, deployment:** live gateway credentials/callback, production hardening.
5. **Carry-over:** live SSLCommerz testing, social login credentials.

## Previous: Phase 05 Completion [COMPLETE]

### Delivered
- **Payments:** gateway abstraction (`manual`, `fake`, config-gated SSLCommerz), server-side product pricing, signed callbacks, idempotent fulfilment and revenue entries.
- **Credits:** 5 packages, pending checkout, wallet credits/ledger, payment history labels and receipt links.
- **Subscriptions:** 9 tenant/owner plans with monthly/yearly checkout, free activation, one-active-plan replacement and listing/image/contact-unlock entitlements.
- **Promotions:** boost/featured/premium listing checkout, one-active-promotion guard, daily `promotions:expire` schedule and flag cleanup.
- **Admin finance:** `/admin/finance` 7/30/90-day dashboard, manual mark-paid, full/partial refunds with audit logging and promotion revocation.
- **Ledger audit:** registration bonus recorded as `bonus`; idempotent `credits:backfill-ledger`.
- **Tests:** full suite **275 passed / 887 assertions**; Pint passed. Browser QA on admin finance, fake credit/subscription/promotion checkout and manual mark-paid with zero unexpected console/network errors.

### Next Tasks
1. **Phase 06 - Trust, AI, KoiFind:** verification polish, AI matching, KoiFind stabilization (current model/schema mismatch), rental agreements.
2. **Phase 07 - Property Management SaaS:** buildings, units, tenants, maintenance, rent.
3. **Phase 08 - Flutter/Dart app** after the web platform is locked.
4. **Phase 09 - QA, security, deployment:** live gateway credentials/callback, production hardening.
5. **Carry-over:** live SSLCommerz testing, social login credentials.

## Previous: Phase 04 Completion [COMPLETE]

### Delivered
- **Spec-compliant role model** — switchable roles are exactly Landlord, Renter and Tenant; all 6 transitions work and fixed roles (Property Manager, Service Provider, Agent, Corporate, Staff, Admin, Super Admin, Premium Landlord) get server-side 403. `RoleSeeder` now seeds Renter + missing fixed roles and corrects flags on reseed.
- **Role switch API** — `POST /api/v1/me/switch-role` with `target_role`, JSON `{message, role:{slug,name}, perspective}`, role-change logging, transaction-safe `user_roles` + Spatie sync.
- **Registration hardening** — Renter option added, phone required, Admin/Super Admin/Staff cannot self-register.
- **Dashboard correctness** — Premium Landlord is host; seeker favorites count published listings only; owner/seekers get a My Listings shortcut; host inquiry detection works from ownership as well as role.
- **New dashboard pages** — My Inquiries, Payment History, Search History, Support, and profile Preferences, linked from the sidebar.
- **Tests:** `RoleSwitchTest` (20), `AuthenticationTest` (+6), `DashboardPerspectiveTest` (7), `DashboardPagesTest` (7). Full suite **236 passed / 713 assertions**; Pint applied. Browser QA on all four new pages: 200, zero console errors, zero failed requests.
- Phase 04 (User Dashboards & Roles) is **100% complete** against its spec and DEC-009.

### Next Tasks
1. **Phase 05 — Monetization & Payments:** activate bKash/Nagad/SSLCommerz checkout (purchase/subscribe currently return "unavailable"), credit package purchasing, subscription billing and payment verification/webhooks.
2. **Phase 06 — Trust, AI, KoiFind:** verification polish, AI matching, KoiFind stabilization (current model/schema mismatch), rental agreements.
3. **Phase 07–09** — Property Management SaaS, Flutter/Dart app, QA/security/deployment.

## Previous: Phase 0 Hardening Follow-up [COMPLETE]

### Delivered
- **Security:** SEC-001–007 verified fixed; SEC-008 verified (policy-based listing authorization + `user_roles`/spatie role sync); SEC-009 resolved (central `Password::defaults()` used by reset, registration and profile validation).
- **Notifications (ISSUE-004):** all event notifications now write to the database notification center (`WelcomeNotification` and `VerificationReviewedNotification` gained the `database` channel with `title`/`message`/`action_url` payloads). The contact-form admin notice stays mail-only (anonymous on-demand notifiable).
- **Role switching:** profile page account-mode switcher verified for tenant↔landlord; privileged roles see no switcher (`RoleSwitchTest`, 6 tests).
- **Verification types:** `slug` added to `VerificationType::$fillable` (NOT NULL column) so model-level creation works.
- **Rental MVP behavior:** listing approval setting drives auto-publish vs review; image count/size limits come from settings; search eager-loads `primaryImage`; map payload capped at 500.
- **UX fixes:** notification routes added; listing edit 500 fixed (Blade `@php` block-form + raw address); email verification contract implemented.
- **Bulk moderation:** admin queue has select-all + bulk approve/reject/feature/unfeature/delete (`AdminBulkModerationTest`, 8 tests); approve skips active listings, reject is pending-only with a required reason.
- **Expiry countdown UI:** owner listings index/preview show "Expires in N days" / "tomorrow" / "today" (urgent within 5 days) with Reactivate for expired rows (`ListingLifecycleTest`, 13 tests).
- **Media library:** `/admin/media` browses listing images with search, owner filter, thumbnails, delete, storage stats and orphan cleanup (`AdminMediaLibraryTest`, 8 tests); linked from the admin sidebar.
- **Role-switch browser QA:** tenant profile page verified in headless Chromium at 375/768/1280px — Account Mode card and switch form render, zero horizontal overflow, zero console errors.
- **Browser QA:** headless Chromium checked dashboard, notifications, listing edit (photo manager renders), admin settings, the admin bulk toolbar, the admin media library, and the owner expiry countdown; non-admin `/admin/settings` returns 403. Map tiles grey (no external network) and debugbar visible (dev-only).
- **Tests:** full run **202 passed / 559 assertions**; added characterization coverage for favorites (7), KYC/verification (13), bulk moderation (8), media library (8), and expiry UI (2).
- **Build:** `npm run build` OK; `composer validate` OK.

### Next Tasks
1. **Phase 04 remainder** — landlord/tenant/agent dashboard perspectives.
2. **Phase 05** — activate bKash/Nagad/SSLCommerz checkout (purchase/subscribe currently return "unavailable").
3. **Phase 06–09** — Trust/AI/KoiFind, Property Management SaaS, Flutter, QA & deployment.

## Previous: Phase 03 Admin Extension + Browser QA [COMPLETE]

### Delivered
- **Browser-render QA of the Airbnb palette** — verified at 375/768/1280px in a real headless Chromium: zero horizontal overflow, zero console errors, correct rausch/hairline rendering on homepage, search and mobile search.
- **Admin user management** (`AdminUserController` + 4 views): paginated/searchable/role-filtered user list, user detail with listing/credit stats and role-change history, create (with initial role + verified flag), edit, audited role change (writes `role_change_logs` + keeps `user_roles`/spatie pivots in sync), verify toggle, delete guarded against self-delete and deleting the last Super Admin.
- **Admin blog management** (`AdminBlogController` + 3 views): post list with status filter/search, create/edit with auto-unique slugs and auto `published_at`, publish/unpublish toggle, delete, comment moderation queue (approve/delete).
- **Admin CMS pages** (`AdminCmsPageController` + 3 views): page CRUD, slug generation, active/hidden toggle, delete. `CmsPage::scopeOrdered` fixed to real schema (was ordering by a non-existent `sort_order` column → 500 on MySQL).
- **Admin reports & analytics** (`AdminReportController` + view): 7/30/90-day selector (clamped/sanitised), overview tiles, three daily-series bar charts, users-by-role (from spatie's `model_has_roles`), listings-by-status, most-viewed listings, most-popular areas.
- Admin sidebar nav extended: Moderation now includes Users; new Content section (Blog Posts, Comments, CMS Pages, Reports).

### Bug fixes (pre-existing failures resolved)
- `RentalMvpWorkflowTest::test_price_range_filter` — test data created listings outside its own filter range (10000/50000 against a 20000–30000 filter); fixed to 25000/50000.
- `RentalMvpWorkflowTest::test_location_filter` — invalid `area_id` failed form-request `exists` validation (302) instead of yielding an empty result; relaxed to `integer` so the query scopes naturally.
- `RentalMvpWorkflowTest::test_guest_cannot_access_owner_dashboard` — API routes now return JSON 401 (`bootstrap/app.php` exception renderer) instead of a web login redirect.
- `RoleChangeLog` model aligned to real schema (`old_role_id`/`action`, no `changed_by` column); `BlogComment::$fillable`/casts gained `is_approved`.

### Verification
- `php artisan test` — **120 passed / 321 assertions** (was 84/209). New suites: `AdminUserManagementTest` (11), `AdminContentTest` (13), `AdminReportsTest` (4).
- `php artisan view:cache` — all templates compile.
- Real-browser QA (headless Chromium): `/admin/users`, `/admin/users/1`, `/admin/blog`, `/admin/cms`, `/admin/reports?days=7/30` all render 200 with zero horizontal overflow and zero console errors; screenshots reviewed.

### Next Tasks
1. **Extend Phase 03 admin**: file manager (remaining Definition-of-Done item)
2. **Set up notifications/email** (ISSUE-004) — password reset and moderation emails
3. **Phase 04** — User dashboards & role switching
4. **Phase 05** — Monetization, payments & growth
5. **Phase 06–09** — Trust/AI/KoiFind, Property Management SaaS, Flutter, QA & deployment

## Previous: Barikoi Map Integration [COMPLETE]

### Delivered
- **Barikoi live geocoding works.** Three mistakes were fixed: host `barikoi.com` → **`barikoi.xyz`**, parameter `key` → **`api_key`**, reverse path `/search/reverse` → **`/search/reverse/geocode`** with `longitude` before `latitude`.
- `BarikoiMapController` — server-side proxy for `config`, `autocomplete`, `geocode`, `reverseGeocode` with validation and stable error codes.
- `BarikoiService` rewritten; return keys unified to `latitude`/`longitude`; `isConfigured()` + nullable `getTileUrl()` so maps degrade to OpenStreetMap without a key.
- `window.BARIKOI_CONFIG` now rendered server-side (no fetch before drawing); `$barikoiConfig` shared with all views.
- `tests/Feature/BarikoiServiceTest.php` — 15 tests, HTTP faked.

### Verification
- Live round-trips succeeded for autocomplete, geocode and reverse geocode.
- All four `/api/maps/*` endpoints return correct JSON; invalid input returns 422.
- **72 tests / 156 assertions passing.** All pages 200. CSS rebuilt (`app-D7p0WH3A.css`).

### Blockers
- **None for maps.** The Barikoi integration is complete and verified.
- Google/Facebook OAuth credentials still absent (ISSUE-001), so social login is non-functional.

### Next Tasks
1. **Visual confirmation of the map + redesigned UI** — no browser is available in this environment; map tiles are verified as a correct URL in the page source, not as rendered pixels
2. **Extend Phase 03 admin**: user management, CMS/blog management, reports/analytics, file manager
3. **Set up notifications/email** (ISSUE-004) — password reset and moderation emails
4. **Phase 04** — User dashboards & role switching
5. **Phase 05** — Monetization, payments & growth
6. **Phase 06–09** — Trust/AI/KoiFind, Property Management SaaS, Flutter, QA & deployment
## Previous: UI Redesign + Image Pipeline + Phase 03 Admin [COMPLETE]

### Deliverables
- **Landing page redesigned** — centred hero, category chips, trust stats, property-type grid, featured/latest grids, popular areas, "How ToLetKoi Works", articles, CTA (`resources/views/home.blade.php`).
- **Search modal rebuilt** to match `design_ref/search_modal.png` — "Property search" header, Property ID field with inline search button, OR divider, category buttons, Division → District → Area/Thana cascade, Cancel + Search footer. Cascade data comes from the cached `nav_geo_cascade` in `AppServiceProvider`.
- **Image pipeline implemented** (ISSUE-002 resolved) — `ImageService` uses GD to validate, EXIF-rotate, resize to a 1600px longest edge, re-encode to WebP (q82) and generate a 480px thumbnail. `ListingManageController` now actually passes the uploaded files to the service.
- **Dashboard UI sweep complete** — 14 views migrated off `emerald-*`/`gray-900`/emoji onto the shared tokens.
- **Phase 03 Admin Dashboard started** — admin shell, overview dashboard, listing moderation queue, review detail, approve/reject/feature/delete, all behind `role:Admin|Super Admin`.

### Verification
- `php artisan test` — **57 passed, 122 assertions** (was 36/65).
- `php artisan view:cache` — all templates compile.
- All public, dashboard and admin URLs return the expected status codes; non-admin → 403 on `/admin*`.
- Image pipeline confirmed by decoding stored bytes (2400x1600 JPEG → 1600x1067 WebP + 480x320 WebP thumbnail).

### Blockers
- **Barikoi endpoints unverified** (ISSUE-003). The key loads, but every documented endpoint returns HTML and `api.barikoi.com` does not resolve from this environment. Maps fall back to OpenStreetMap, so pages render, but live geocoding/autocomplete need the correct endpoint paths confirmed from the Barikoi dashboard.
- Google/Facebook OAuth credentials still absent (ISSUE-001).

### Next Tasks
1. **Confirm Barikoi base URL + endpoint paths** and complete a real geocode round-trip (ISSUE-003)
2. **Extend Phase 03 admin**: user management, CMS/blog management, reports/analytics, file manager
3. **Build AdminListingController coverage** for bulk actions and expiry handling
4. **Set up notifications/email** (ISSUE-004) — password reset and moderation emails
5. **Phase 04** — User dashboards & role switching
6. **Phase 05** — Monetization, payments & growth
7. **Phase 06–09** — Trust/AI/KoiFind, Property Management SaaS, Flutter, QA & deployment
## Previous: Bug Fix + URL Reliability Sprint [COMPLETE]
- Fixed duplicate `areas` migration that failed every fresh migrate and errored 16 tests
- Fixed HTTP 500s on `/search`, `/pricing`, `/dashboard`, `/dashboard/subscription`
- Built the missing blog subsystem (controller, 2 routes, 2 views, 7 tests) — homepage article links previously 404ed
- Restyled `dashboard/index`, `dashboard/saved-searches`, `dashboard/subscription` onto the shared design tokens
- Verified every public URL: `/`, `/blog`, `/blog/{slug}`, `/search`, `/search/map`, `/pricing`, `/listings`, `/about`, `/faq`, `/contact`, `/login`, `/register` → all HTTP 200
- Verified every authenticated URL: `/dashboard`, `/dashboard/profile`, `/dashboard/subscription`, `/dashboard/saved-searches`, `/dashboard/favorites`, `/dashboard/credits` → all HTTP 200
- Suite: **43 tests / 78 assertions passing**

## Previous: UI Redesign & Barikoi Integration [COMPLETE]
- Full UI redesign completed across 11 files (nav, footer, homepage, listing detail, search pages, map page, card component)
- Barikoi map integration: `BarikoiService` + API proxy routes + tile rendering + custom markers
- All maps now use Barikoi tiles with OSM fallback
- Search modal with Barikoi location autocomplete in navigation
- Mobile-responsive design throughout
- All PHP syntax checks passed, caches cleared and warmed
- 87+ routes registered

## Current Phase
Phase 02 - Laravel Web Platform ✅ COMPLETE (including UI redesign)

## Current Objective
Phase 02 is fully complete. Ready to proceed to Phase 03 - Admin Dashboard.

## Last Completed Task
UI Redesign & Barikoi Map Integration: Redesigned nav, footer, homepage, listing detail, search pages, map search page, and card component. Created `BarikoiService` for API proxying. Added 6 Barikoi map proxy routes. Integrated Barikoi tiles into Leaflet maps with custom blue markers. All syntax checks passed, caches warmed.

## Next Tasks
1. **Set `BARIKOI_API_KEY` in `.env`** and verify live geocoding, reverse-geocoding and autocomplete against the Barikoi API
2. **Image upload processing** in `ListingManageController` (ISSUE-002) — still unimplemented; validate MIME, resize, WebP-convert, thumbnails
3. **Finish dashboard UI pass** — `profile`, `credits`, `favorites`, and the listings CRUD views still use the legacy palette/emoji styling
4. **Phase 03 - Admin Dashboard** (CRUD for listings, users, CMS, reports, file management)
5. **Phase 04 - User Dashboards & Role Switching** (landlord/tenant/agent perspectives)
6. **Phase 05 - Monetization, Payments & Growth** (bKash/Nagad integration, advertising)
7. **Phase 06 - Trust, AI, KoiFind & Rental Services** (verification, AI matching, agreements)
8. **Phase 07 - Property Management SaaS** (buildings, units, tenants, maintenance)
9. **Phase 08 - Flutter/Dart Mobile App** (MUST NOT start until web platform done)
10. **Phase 09 - QA, Security & Deployment**

## Blockers (superseded — see Blockers in the Latest section above)

## Expected Result
Phase 03 Admin Dashboard complete with full CRUD for all entities.

## Definition of Done
- Admin can manage all listings (approve, reject, feature, delete)
- Admin can manage users and roles
- Admin can manage CMS pages and blog posts
- Admin can view reports and analytics
- Admin can manage file uploads
- All admin routes protected by role middleware
- Tests passing for all admin features
