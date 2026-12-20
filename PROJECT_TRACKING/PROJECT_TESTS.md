## 2026-12-20 — KoiFind Job Feed verification
### Commands
- `php artisan test` — **442 passed / 1900 assertions**.
- `vendor\bin\pint --test` — passed.
- Targeted KoiFind + Job Feed run — **67 passed / 644 assertions**.
- Admin controls — **9 passed / 130 assertions**.

### Coverage
- `KoiFindTest` — 35 tests covering schema/workflow, dashboard, public detail/apply/candidates, payment and contact gating, and admin controls.
- `JobFeedTest` — 32 tests covering public index/detail, application validation, candidate submission, payment and contact restrictions.
- `HomepageDynamicSectionsTest` — remains green with the Job Feed homepage section.

## 2026-12-10 (Phase 05 growth/funnel/verification completion) — VERIFIED
### Commands
- `php artisan test` — **373 passed, 1245 assertions**.
- `vendor\bin\pint --test` on touched Phase 05 files — passed.
- `php artisan migrate --force` — migrations `000007`–`000015` applied.

### New coverage
- `VerificationPricingTest` (4): tier prices/kind/evidence, document-only form, tier-submit rejection.
- `AdminVerificationTypeTest` (4): grouped pricing list, price updates, permission denial, existing verifications keep checkout amount.
- `VerificationCheckoutTest` (6): paid tier pending transaction, signed callback idempotency, checkout-amount booking, free/document purchase rejection, refund expiry.
- `PhoneOtpTest` (6): hashed code storage, fake-driver delivery, verify/invalidate, wrong-code attempts, expiry/cooldown/cap.
- `VerificationEvidenceTest` (5): multi-file evidence, geolocation merge, authorization, document-tier compatibility.
- `SelfDeclarationTest` (5): one declaration per user, approval badge tier, rejection clears badge, highest-tier precedence, non-admin review denial.
- `ReferralFlowTest` (6): registration reward once/replay-safe, redirect click + session, unknown/inactive ignored, self-referral blocked, max uses.
- `InvitationPageTest` (4): stats page, auth redirect, own-stats isolation, sidebar link.
- `AdminPromoCodeTest` (4): CRUD, permission denial, uppercase/unique normalization, deactivate-on-delete with redemptions.
- `PromoRedemptionTest` (7): percent/fixed discounts, apply on success, replay safety, release decrement, max/per-user limits.
- `CampaignAttributionTest` (3): session capture, first-touch persistence/non-overwrite, untagged null attribution.
- `FunnelEventTest` (5): stage enum, listing-view/registration/search instrumentation, recorder-failure isolation.
- `FunnelAnalyticsTest` (5): per-stage counts, distinct users/conversion, dormant zero stages, range filter, auth redirect.
- `ContributionMarginTest` (2): margin subtracts referral + applied promo costs; released redemptions excluded.
- `ProfileCompletionTest` (2): fires once with durable marker; incomplete profile does not fire.

## 2026-12-10 (Phase 04 dashboard gap closure verification) — VERIFIED
### Commands
- `php artisan test` — **293 passed, 952 assertions**.
- `vendor\bin\pint --test` — passed.
- `php artisan migrate --force` — applied `2026_12_10_000005_add_description_and_user_agent_to_activity_logs` and `2026_12_10_000006_create_conversations_and_messages_tables`.
- Browser QA (headless Chromium, 1440px): activity, messages (empty inbox, renter-composed thread, landlord unread inbox), compare, rental and per-listing analytics all 200 with zero console errors and zero failed requests; screenshots reviewed.

### New coverage
- `ActivityHistoryTest` (3): feed is scoped to the authenticated user, profile update recorded, login recorded.
- `DashboardMessagingTest` (5): renter starts from listing, owner cannot message own listing, participant reply/outsider 403, index only lists own conversations, opening marks received messages read.
- `ListingCompareTest` (4): add published listing, 4-listing cap, remove, comparison page excludes unpublished/saved stale entries.
- `ListingAnalyticsTest` (3): owner KPIs/chart data, non-owner 403, no-stats empty state; favorites now assert **live** `favorites` rows (2) rather than stale `listing_stats.favorite_count` (5).
- `TenantDashboardTest` (3): active tenancy/rent/maintenance visibility, cross-tenant isolation, empty state.
- `DashboardPagesTest` nav test updated for Messages, Compare Properties, Activity History and My Rental.

### Changes
- `ListingAnalyticsController` now counts favorites from the `favorites` table; `listing_stats.favorite_count` was never maintained by `FavoriteController`.
- Rental models (`RentalAgreement`, `RentPayment`, `MaintenanceRequest`, `Tenant`) aligned to the existing rental migration columns instead of introducing forward-designed fields.
- Conversation uniqueness is `(listing_id, participant_one_id, participant_two_id)` with participant IDs sorted min/max.

### Not Verified
- No live gateway/SSLCommerz work is involved in this gap closure.
- Messaging email/push notifications are not implemented; the in-app inbox is the delivery channel.

## 2026-12-10 (Phase 04 completion verification) — VERIFIED
### Commands
- `php artisan test --filter="RoleSwitchTest|AuthenticationTest|DashboardPerspectiveTest|DashboardPagesTest"` — **47 passed, 193 assertions**.
- `php artisan test` — **236 passed, 713 assertions**.
- `vendor\bin\pint` — completed (style normalisation applied).
- Browser QA (headless Chromium): landlord `/dashboard/inquiries` (Inquiries Received), `/dashboard/payments`, `/dashboard/search-history` (5 viewed listings), `/dashboard/support` all render 200, zero console errors, zero failed requests.

## 2026-12-10 (Phase 05 completion verification) - VERIFIED
### Commands
- `php artisan test` - **275 passed, 887 assertions**.
- `php artisan test --filter=CreditLedgerTest` - **2 passed, 8 assertions**.
- `php artisan test --filter=PaymentHistoryTest` - **1 passed, 4 assertions**.
- `php artisan test --filter=AdminFinanceTest` - **8 passed, 41 assertions**.
- `vendor\bin\pint --dirty` - passed.
- `php artisan migrate:fresh --seed --force` - all 19 migrations and seeders completed; `credits:backfill-ledger` created 3 opening entries; `promotions:expire` expired 0.
- Database smoke: 5 credit packages, 9 subscription plans, 0 generic legacy plans, `admin@toletkoi.com` present.

### Phase 05 coverage
- `PaymentGatewayTest` (8): constants/payable relation, promotion active scope, plan audience scope, fake/manual availability, SSLCommerz disabled without credentials, signed fake callback, invalid signature rejection, unknown gateway 404.
- `CreditPurchaseFlowTest` (4): server-side package price, idempotent successful credit fulfilment, failed callback does not credit, inactive package/unknown gateway rejected.
- `SubscriptionCheckoutTest` (5): audience-filtered plans, paid checkout + replacement, previous subscription cancelled immediately, free activation without payment, inactive/missing-cycle rejection.
- `PlanEntitlementTest` (4): free owner listing cap, unlimited plans, plan image limit over global setting, plan contact-unlock allowance.
- `PromotionCheckoutTest` (7): owner-only promote page, config pricing, successful flags + repurchase block, premium/boost flag sets, invalid type/duration rejection, expiry command.
- `AdminFinanceTest` (8): revenue dashboard, range filtering, manual mark-paid + one-time fulfilment, non-manual rejection, full/partial refunds, over-refund rejection, non-admin denial.
- `CreditLedgerTest` (2): registration bonus writes an auditable `bonus` transaction; `credits:backfill-ledger` is idempotent.
- `PaymentHistoryTest` (1): uppercase status labels render and foreign payments stay hidden.
- Existing suites kept green: `CreditServiceTest`, `CreditServiceTest` Feature, `DashboardPagesTest`, `RentalMvpWorkflowTest`, `ListingLifecycleTest`.

### Browser QA (headless Chromium)
- Admin `/admin/finance` 200: stat cards (gross/fees/refunds/net/payments/GPM), source + daily breakdown, recent payments; zero console errors and zero failed requests.
- Fake credit purchase (Starter, ৳49): payment `SUCCESS`, wallet credited once, `/dashboard/payments` shows `Success`; finance gross became ৳49.
- Fake subscription (Tenant Basic monthly, ৳99): payment `SUCCESS`; one active `Tenant Basic` subscription ending 2027-01-10.
- Fake promotion (listing 8, 3-day Boost, ৳49): payment `SUCCESS`, promotion active, `is_promoted` set, repeat visit returns 422 "already has an active promotion".
- Manual credit purchase (Standard, ৳129): created `PENDING`; admin Mark Paid fulfilled it once; finance gross became ৳326 with credit/promotion/subscription source split.
- Only observed console/network error was the intentional 422 from the blocked repeat-promotion check.

### Not Verified
- SSLCommerz live checkout cannot be exercised here (no credentials or public HTTPS callback); the driver is implemented and disabled without config.
- Browser screenshots with the skill's default 762px viewport show the dashboard sidebar overlapping content (pre-existing responsive/build issue, unrelated to Phase 05); 1440px finance screenshot renders correctly.

### Phase 04 coverage
- `RoleSwitchTest` expanded to **20 tests**: all 6 Landlord/Renter/Tenant transitions, 403 denial for fixed roles (Admin, Property Manager, Service Provider, Agent, Premium Landlord, Staff), denial when targeting a fixed or inactive role, JSON `POST /api/v1/me/switch-role` context (`role.slug`/`role.name`/`perspective`), API 403, guest redirect, `RoleChangeLog` serialization, profile switcher visibility for switchable roles and absence for privileged/agent roles.
- `AuthenticationTest` +6: Renter registration, phone required, Admin/Super Admin/Staff cannot self-register, register page offers Renter without privileged options.
- `DashboardPerspectiveTest` expanded to **7**: premium landlord → host, published-only favorite counts, seeker listing owners get a My Listings shortcut.
- `DashboardPagesTest` (7): payment-history isolation, host inquiries received from contact unlocks, seeker unlocked contacts, search-history isolation, support page, profile preferences show/update, dashboard nav links to the new pages.

### Verified role model
- Switchable: Landlord, Renter, Tenant (server-side enforced; fixed roles receive 403).
- Fixed: Property Manager, Service Provider, Agent, Corporate/Organization, Staff, Admin, Super Admin, Premium Landlord.
- `RoleSeeder` now creates Renter/Property Manager/Corporate/Staff and updates flags on reseed; registration accepts `landlord,renter,tenant,agent` only.

## 2026-12-08 (Phase 0 hardening + stabilization) — VERIFIED
### Commands
- `php artisan test` — **206 passed, 588 assertions** (baseline 120/321).
- `npm run build` — Vite build OK: `app-D8rG8igJ.css` (106.39 kB), `app-DKL-jiOM.js` (54.46 kB).
- `composer validate --no-check-publish` — `composer.json is valid`.
- `php artisan view:clear` — compiled views cleared after the Blade fix.

### New coverage
- `NotificationCenterTest` (4): dashboard regression, notifications page, mark-all-read, guest redirect.
- `EmailVerificationTest` (5): unverified redirect, notice page, verified dashboard, resend, signed link verifies.
- `ListingApprovalSettingTest` (3): pending when approval required, active immediately when disabled, owner edit keeps active when disabled.
- `SearchQueryEfficiencyTest` (3): `primaryImage` eager-loaded, `/api/search` ≤2 `property_images` queries, map page caps at 500 listings.
- `CreditServiceTest` Feature (3): null plan features safe, allowance granted/denied.
- `ImageLimitsTest` (4): upload count/size follow settings; `ImageService` enforces configured KB limit.
- `ListingAddressTest` (1): edit form shows raw address without concatenated location suffixes.
- `TrustedProxiesTest` (1): spoofed `X-Forwarded-For` ignored when no trusted proxies configured.
- `RoleSwitchTest` (7): tenant→landlord switch, non-switchable rejected, locked role 403, guest redirect, role-log serialization, profile shows account-mode switcher for consumers, hides it for privileged roles.
- `AdminSettingsTest` (4): settings page, persistence + audit log, min size validation, non-admin 403.
- `ApiSearchPrivacyTest` (1): `/api/search` omits contact name/phone/email.
- `UserProfileEncryptionTest` (3): NID encrypted at rest, legacy plaintext fallback, empty→null.
- `NotificationDeliveryTest` (3): registration writes a welcome database notification, listing approval notifies the owner, verification review writes a database notification.
- `PasswordPolicyTest` (2): reset rejects passwords below `Password::defaults()` (min 12 override), accepts compliant passwords.
- `FavoriteTest` (7): favorites page, add/remove toggle, unpublished listing rejected (404), index hides unpublished, destroy, guest 401.
- `VerificationKycTest` (13): verification page, private document submit, duplicate + MIME rejection, admin queue/approve/reject, reason required, pending-only guard, download authorization, review notifications.
- `AdminBulkModerationTest` (8): bulk approve skips active listings, reject requires reason, bulk reject records lifecycle events, feature/unfeature (30-day window), bulk soft delete, empty selection rejected, unknown action rejected, non-admin 403.
- `AdminMediaLibraryTest` (8): guest redirect, non-admin 403, image grid + storage stats, filename/listing-title search, owner filter, delete removes record + files, orphan detection (count/bytes), orphan cleanup keeps tracked files.
- `ListingLifecycleTest` (13): expiry countdown UI added — owner index shows "Expires in N days" plus Reactivate for expired rows; owner preview shows "Expires tomorrow"/"today" near the address.
- `DashboardPerspectiveTest` (4): landlord and agent dashboards render the host perspective (Active Listings/Total Views/Enquiries Received/New Listing, no seeker tiles); tenant and roleless users render the seeker perspective (Favorite Homes/Contacts Unlocked/Saved Searches/Credit Balance with counts and credit balance, no host quick action).

### Not Verified
- Browser QA (headless Chromium, 2026-12-08): dashboard, notifications page, listing edit (photo manager renders), admin settings, admin listings bulk toolbar (20 row checkboxes, select-all, reject-reason toggle), the admin media library (61 images, stat cards, owner filter, 24/page), the owner listings expiry countdown ("Expires in 4 days"), and both dashboard perspectives (landlord host tiles/quick action, tenant seeker tiles/quick action, no cross-perspective tiles, zero overflow) render with zero console errors; non-admin `/admin/settings` returns 403. Role-switch profile page browser-verified at 375/768/1280px (Account Mode card + switch form visible, zero horizontal overflow, zero console errors). Map tiles grey (no external network) and debugbar visible (dev-only).

## 2026-11-16 (Airbnb design token migration) — VERIFIED
### Commands
- `php artisan test` — **84 passed, 209 assertions**.
- `npm run build` — compiled CSS `app-cZunSAZF.css` contains `#ff385c` Rausch palette (grep verified).
- `php artisan view:cache` — all templates compile.

## 2026-09-16 (Barikoi integration) — VERIFIED
### Commands
- `php artisan testfilter=BarikoiServiceTest` — **15 passed, 34 assertions** (HTTP faked; no API quota spent).
- `php artisan test` — **72 passed, 156 assertions**.
- `php artisan view:cache` — all templates compile.
- `npm run build` — CSS `app-D7p0WH3A.css` (116.64 kB).

### Live API round-trips (real network, real key)
- **Autocomplete** `GET https://barikoi.xyz/v2/api/search/autocomplete/place?api_key=&q=Gulshan` → returned real places with `longitude`/`latitude`/`area`/`district`.
- **Reverse geocode** `reverseGeocode(90.4125, 23.8103)` → "Hospital, Lane 11 West, Baridhara Dohs, Baridhara, Dhaka". Confirms longitude-before-latitude ordering.
- **Geocode** `geocode("Banani, Dhaka")` → `23.79008396, 90.40124438` via the autocomplete endpoint.

### Proxy endpoint probes
- `GET /api/maps/config` → 200 with `configured: true` and a live tile URL
- `GET /api/maps/autocomplete?q=Gulshan` → 200 with real places
- `GET /api/maps/reverse-geocode?lat=23.8103&lng=90.4125` → 200 with a real address
- `GET /api/maps/geocode?address=Banani,Dhaka` → 200 with coordinates
- Negative: `?q=a` (too short) and missing coordinates → **422**, not 500
### Page sweep
- `/`, `/search`, `/search/map`, `/listings`, `/blog`, `/pricing`, `/about`, `/faq`, `/contact`, `/login`, `/register`, `/admin` and a real nested listing detail URL → all correct status codes, no 500s.
- `window.BARIKOI_CONFIG` confirmed rendering server-side on `/search/map` with `configured: true`.

### Not Verified
- No browser rendering: map tiles are confirmed only as a correct URL in the page source, not as drawn pixels. Visual confirmation of the rendered map is still outstanding.

## 2026-09-16 (later session) UI Redesign + Image Pipeline + Admin
### Commands
- `php artisan test` — **57 passed, 122 assertions**. (Start of this session: 5 passed / 16 errored; after the migration fix: 36/65.)
- `php artisan test --filter=AdminPanelTest` — **10 passed**.
- `php artisan test --filter=ListingImageUploadTest` — **4 passed**.
- `php artisan view:cache` — all Blade templates compiled.
- `php artisan migrate --force` — both new migrations applied.
- `php artisan optimize:clear` — caches rebuilt after adding routes/providers.

### Request Probes (HTTP status, no browser)
- Public: `/`, `/search`, `/search/map`, `/pricing`, `/listings`, `/blog`, `/blog/{slug}`, `/about`, `/faq`, `/contact`, `/login`, `/register` → all 200.
- Authenticated: `/dashboard`, `/dashboard/profile`, `/dashboard/credits`, `/dashboard/subscription`, `/dashboard/saved-searches`, `/dashboard/favorites`, `/dashboard/koifind`, `/dashboard/verification`, `/dashboard/listings`, `/dashboard/listings/create` → all 200.
- Admin: guest `/admin` → 302 (login redirect); Admin `/admin`, `/admin/listings`, `/admin/listings?status=pending`, `/admin/listings/{id}` → 200; non-admin `/admin` and `/admin/listings` → **403**.

### Image Pipeline
- Generated a real 2400x1600 JPEG, processed it, then decoded the stored bytes to confirm: full image = **1600x1067 WebP**, thumbnail = **480x320 WebP**, both present on the `public` disk. Cleanup on listing delete confirmed by the test suite.

### Not Verified
- No browser rendering — correctness is based on status codes and compiled templates, not visual inspection.
- Barikoi live API calls were not exercised successfully (ISSUE-003); the OSM fallback is what renders.

## 2026-09-16 Bug Fix + URL Reliability Sprint
### Commands Executed
- `php artisan test` — **43 passed, 78 assertions** (2.0s+). Baseline before this sprint was 36 passed / 65 assertions; the earlier `areas` migration conflict had reduced it to 5 passed / 16 errored.
- `php artisan test --filter=BlogTest` — **7 passed**.
- `php artisan view:cache` — all Blade templates compiled (exit 0).
- `php artisan route:list --except-vendor` — 76 routes registered, including the 2 new blog routes.
- `php artisan db:seed --force` — demo dataset loaded successfully.
- `php -l` on `BlogController.php`, `routes/web.php`, `User.php`, `PageController.php`, `SubscriptionController.php`, `BlogPost.php` — no syntax errors.

### Request Probes (HTTP status, no browser)
Direct kernel probes with an authenticated session confirmed:
- Public: `/` 200, `/blog` 200, `/blog/{slug}` 200, `/search` 200, `/search/map` 200, `/pricing` 200, `/listings` 200, `/about` 200, `/faq` 200, `/contact` 200, `/login` 200, `/register` 200, `/sitemap.xml` 200.
- Authenticated: `/dashboard` 200, `/dashboard/profile` 200, `/dashboard/subscription` 200, `/dashboard/saved-searches` 200, `/dashboard/favorites` 200, `/dashboard/credits` 200.
- Negative: `/blog/{draft-slug}` 404, `/blog/{unknown-slug}` 404 (asserted in `BlogTest`).

### New Tests
- `tests/Feature/BlogTest.php` (7 tests): index loads; index shows published only; show loads for published; show increments `view_count`; show 404s for drafts; show 404s for unknown slugs; homepage blog links resolve.

### Not Verified
- No browser rendering was performed; correctness is based on HTTP status codes and compiled templates, not visual inspection.
- Barikoi live API calls were not exercised (no `BARIKOI_API_KEY` in `.env`); the OSM fallback path is what renders.

## 2026-09-15 Homepage CMS Fix Verification

- `php artisan migrate:status`: all 11 migrations, including `2026_09_15_000007_create_system_content_tables`, reported `Ran`.
- Live schema check: `cms_pages` contains `is_active`, not `status`, `type`, or `is_published`; row count was 0.
- `php artisan test --filter="test_homepage_loads|test_homepage_shows_published_blog_posts_only"`: **2 passed, 4 assertions**.
- Regression test confirms published `BlogPost` records render and draft records do not.
- `GET /`: verified successfully with HTTP 200 after the fix.
- N+1 check: the homepage article query loads scalar `BlogPost` data only; no article relationships are accessed in the view. Existing listing relationships remain eager-loaded in `HomeController`.
- Broader `PublicPagesTest`: 11 passed and 1 unrelated existing failure in `resources/views/listings/show.blade.php` due to an unclosed Blade conditional.

## 2026-09-15 Demo Seed Verification [VERIFIED]

- `php artisan migrate:status`: all 11 migrations reported `Ran`.
- `php artisan db:seed`: completed successfully after adding missing canonical demo areas.
- `php artisan optimize:clear`: completed successfully.
- Second `php artisan db:seed`: completed successfully with stable counts, proving idempotency.
- Public HTTP checks: `/`, `/search`, `/listing/demo-family-mirpur-3br`, `/property-type/apartment`, `/division/dhaka`, `/division/dhaka/district/dhaka-district/area/mirpur`, and `/page/about-toletkoi` all returned HTTP 200.
- `php artisan test --filter=PublicPagesTest`: 12 passed, 14 assertions.
- `php artisan test`: 36 passed, 65 assertions.
- CMS root cause: publication state belongs to `blog_posts.status`; `cms_pages` uses `is_active` and has no `status` or `type` columns. No migration was needed.
- Reference audit: both legacy projects were read-only; no compatible SQL dump was imported. Public site fetch was blocked by network policy.
