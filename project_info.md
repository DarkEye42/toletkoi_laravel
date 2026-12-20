# ToLetKoi — Project Info (Features, Codebase, Security, Routes & Gaps)

**Generated:** 2026-12-20
**Repo:** `toletkoi_laravel`**Purpose:** Single source of truth for implemented features, code analysis, security controls, routes, admin/user capabilities, and remaining/incomplete work — for development decisions.

---

## 2026-12-20 — KoiFind Job Feed Implementation Complete

- Added public `/jobs` index/detail and verified-hunter applications with completion dates and negotiated or fixed bounties.
- Added the `koifind_applications` table and bounty fields on `koifind_requests`; `KoifindWorkflowService` owns assignment, acceptance, cancellation, completion, candidate submission and overdue auto-cancellation.
- Added `/dashboard/koifind/post|posts|offers|{request}` pages plus owner accept/reject/cancel/complete/contact-hunter/bounty checkout actions.
- Added permission-gated admin controls for applications, assignment, status, bounty and deletion under `manage koifind requests` / `assign agents`.
- Bounty payments use `PaymentTransaction` type `bounty` and `RevenueEntry` source `bounty`; fulfillment is idempotent and unlocks candidate-listing owner contacts via `koifind_bounty` contact unlock rows.
- Unpaid owners' candidates are blocked from listing contact unlock and owner conversation start. Assigned hunters and unrelated users are unaffected.
- Added `koifind:auto-cancel-overdue`, scheduled daily at `00:10`; the Laravel scheduler must run for overdue cancellation.
- Verification: full suite **442 passed / 1900 assertions**; `vendor/bin/pint --test` passes; 8 feature commits landed from `b6fd2f1` through `360b50c`.
- Deferred: hunter payout/escrow ledger and secret-history purge/rotation remain future work.

## 1. Tech Stack & Codebase Analysis

| Item | Value |
|---|---|
| Backend | PHP 8.2+, Laravel 12.x (`laravel/framework ^12.0`) |
| Frontend | Blade templates, Tailwind CSS 4, Vite 7, Alpine.js (CDN), Material Icons, FontAwesome Free |
| Auth/Roles | Laravel session auth + Spatie `laravel-permission ^6.25` + custom `user_roles` table |
| Livewire | `livewire/livewire ^4.4` installed |
| Cache/Queue | Database/Redis-capable (`predis/predis ^3.0`); queue tables migrated |
| Payments | Custom gateway layer: Manual, Fake (local), SSLCommerz (config-gated) |
| Maps | Barikoi server-side proxy (autocomplete/geocode/reverse) + Leaflet/OSM |
| SMS | Driver-based (`log`/`fake`), used for phone OTP |
| Testing | PHPUnit; **60 feature + 3 unit test files**; last full run **373 passed / 1245 assertions** (targeted blog/homepage suites re-verified after latest UI work) |
| Database | 34 migrations; SQLite locally, MySQL-ready |
| App files | \~59 controllers, \~78 models, 100 Blade views |
| Tracking docs | 17 files under `PROJECT_TRACKING/` |

**Architecture highlights**
- Thin controllers + service layer (`app/Services`: `ListingService`, `SearchService`, `ImageService`, `PaymentService`, `CreditService`, `VerificationService`, `ReferralService`, `PromoService`, `FunnelRecorder`, etc.).
- Form Requests for validation; Policies (`ListingPolicy`); custom middleware (`EnsureListingOwner`, `SecurityHeaders`, `RecordVisitor`, `StoreCampaignAttributes`, `ForceTunnelRoot`).
- Feature flags/config: `config/payments.php`, `config/sms.php`, `config/referral.php`, `config/promotions.php`, `config/services.php` (Barikoi).
- Admin and user dashboards are separate layouts (`layouts/admin`, `layouts/dashboard`) with permission-aware navigation.

---

## 2. Implemented Features

### 2.1 Public Website
- **Homepage** (dynamic): hero search with Barikoi autocomplete, Our Services, Featured Properties (12), Order Home banner, Job Feed (KoiFind requests), Recently Published Properties by category (Family, Bachelor, Office, Sublet, Hostel — 5 each), Most Popular Places (live listing counts), Decade stats (live), Recent Articles, dynamic Customer Feedback carousel (admin-managed, auto-scroll right-to-left), Popular Page links, simple footer.
- **Search**: keyword/location/budget/bedrooms/furnishing/category filters, sorting, pagination; map search with Leaflet + Barikoi; privacy-safe API search.
- **Listings**: detail page with images, features, map, owner card, contact-unlock paywall, favorite, compare, inquiry/message start, reporting/share.
- **Geography pages**: division, district, area, property-type landing pages.
- **Blog/Articles**: `/blog` 4-column grid (40 per page + pagination), featured card on page 1, article detail with hero, meta, related rail, share buttons, comments (login required, moderated schema), tags.
- **Careers**: public openings list/detail, application form with resume upload (PDF/DOC).
- **CMS pages**: dynamic `/page/{slug}`, About, FAQ, Pricing, Contact form.
- **SEO**: titles/meta/OG/canonical, JSON-LD Organization + WebSite/SearchAction, sitemap.xml, robots; `noindex` on private layouts.
- **Referrals**: `/r/{code}` tracking redirect with click capture.

### 2.2 Member Dashboard
- Host/Seeker perspectives with role switching (Landlord/Renter/Tenant).
- Profile & preferences (NID encrypted), password change, account activity.
- Listings management: create/edit/delete/duplicate/reactivate, image upload (GD validation, EXIF rotate, WebP, thumbnails, reorder/primary/delete, limits), feature checkboxes, expiry countdown, owner-only analytics (views, unique viewers, favorites, inquiries, unlocks, 14-day chart, promotion state).
- Listing promotions: boost/featured/premium checkout with config prices/durations.
- Favorites, compare (up to 4), saved searches, search history.
- Inquiries and in-app messaging (conversations, unread counts, participant-only access).
- Credits wallet + packages + history + checkout; subscriptions (free/paid monthly/yearly, entitlements, cancel); payment history + receipts.
- Verification/KYC: paid tiers (phone ৳0, tenant/owner ৳149, property ৳399, physical ৳699), document upload, evidence with geolocation, phone OTP, self-declaration gate, verified badge.
- Invitations/referral stats; funnel analytics; notifications center; activity history; support/help.
- Read-only tenant rental panel (current home, rent schedule/payments, maintenance history, agreements).
- KoiFind (Order Home): user dashboard sidebar link, create request, list own requests, view detail with agent candidates; admin sidebar link, dashboard card, filterable/searchable request queue, and request detail with candidates + shortlists — aligned to the canonical `koifind_*` schema and covered by `tests/Feature/KoiFindTest.php` (15 tests, 70 assertions).

### 2.3 Admin Panel
- Dashboard stats + 14-day series; KoiFind requests card (recent 5 + pending count); funnel analytics.
- Listing moderation: queue filters, review, approve, reject-with-reason, feature toggle, delete, lifecycle history; bulk approve/reject/feature/delete.
- Media library: grid/search/owner filter, delete with file cleanup, storage stats, orphan cleanup.
- Verification review: approve/reject, private document download, self-declaration approve/reject, verification pricing management.
- Users: list/create/edit/show, role change, verified toggle, delete (guards last Super Admin/self-delete).
- KoiFind requests: browse with status tabs + search (title/area/requirements/seeker), view request detail with agent candidates and shortlists.
- Content: blog CRUD + publish toggle + comment moderation; CMS pages CRUD + active toggle.
- Finance: revenue windows (7/30/90 days), manual mark-paid, refunds, contribution margin (referral/promo costs).
- Promo codes CRUD; Testimonials CRUD; Careers openings + application status management.
- Categories: property types/subtypes create/update/toggle.
- Reports, platform settings (site identity, listing rules, credits, locale, meta, launch division).
- Audit logs for sensitive actions.

### 2.4 Monetization & Growth
- Gateway abstraction with server-side pricing and idempotent fulfilment; signed fake callbacks; manual admin confirmation; SSLCommerz config-gated.
- Credit packages (5 seeded), subscriptions (9 seeded tenant/owner plans), listing promotions, paid verification tiers.
- Referral codes/clicks/rewards (50 credits), promo code reserve/apply/release, first-touch UTM attribution, append-only funnel events + user/admin funnel analytics.

### 2.5 Notifications
Database-channel notifications for: welcome, listing submitted/approved/rejected/expired/reminder, contact unlocked, verification reviewed. Mail-only: contact message received, new inquiry.

---

## 3. Security Features

| Control | Implementation |
|---|---|
| Password hashing & policy | Bcrypt + centralized `Password::defaults()` (min length/mixed case/numbers) |
| Email verification | `MustVerifyEmail`, notice/verify/resend routes, `verified` middleware on dashboard |
| Session security | Regenerate on login; invalidate + regenerate token on logout |
| Rate limiting | Login 5/min, register 10/min, forgot password 3/min, contact 5/min, contact unlock 10/min, maps 120/min, API 60/min |
| CSRF | All session forms; payment callbacks CSRF-exempt but signature/verification-gated |
| Authorization | Spatie permissions + custom `role:` middleware; admin routes `auth + role:Admin\|Super Admin`; per-action `can:` permissions (verifications, pricing, promo codes, testimonials, careers); `ListingPolicy` + `listing.owner` middleware |
| IDOR prevention | Ownership checks on listings/images/analytics/promotions; verification document scoped to parent verification; messages participant-only |
| PII protection | `nid_number` encrypted at rest (legacy fallback); KYC docs on private `local` disk, streamed only to admins |
| Paywall privacy | `/api/search` returns whitelisted fields only (no contact name/phone/email) |
| XSS | Blade escaping; map popups/cards use text/escaped nodes; no raw user HTML except admin-authored blog content |
| Security headers | `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy`, `Permissions-Policy` |
| Proxy trust | Env-driven `TRUSTED_PROXIES` (empty in tests; spoofed `X-Forwarded-For` ignored) |
| Payments | Server-side prices; fulfilment only after verified/signed callback; idempotent transactions; row locks for unlocks |
| Dependency hygiene | Debugbar dev-only; `composer audit` clean after fixes (Laravel 12.77.0); no debug sinks |
| Secrets | `.env` / `.env.*` ignored (`!.env.example`); `.env.bak` remains in history (`2d33fc4`, `e995816`, `37d2e8a`) — rotate `APP_KEY` + `BARIKOI_API_KEY`, purge history; run `scripts/audit-git-secrets.ps1`, see `PROJECT_TRACKING/SECRET_ROTATION.md` |
| Rate-limited APIs | Barikoi proxy, autocomplete, search, contact unlock |

---

## 4. Pages & Routes

### 4.1 Public
| Method | URI | Name | Notes |
|---|---|---|---|
| GET | `/` | `home` | Dynamic homepage |
| GET | `/search` | `search` | Filters + pagination |
| GET | `/search/map` | `search.map` | Leaflet map search |
| GET | `/listings` | `listings.index` | Listing index |
| GET | `/listing/{district}/{area}/{propertyType}/{propertySubtype}/{listing}` | `listings.show` | Slug-based detail |
| GET | `/division/{division}` | `division.show` | Division landing |
| GET | `/division/{division}/district/{district}` | `district.show` | District landing |
| GET | `/division/{division}/district/{district}/area/{area}` | `area.show` | Area landing |
| GET | `/property-type/{propertyType}` | `property-type.show` | Type landing |
| GET | `/page/{slug}` | `pages.show` | CMS page |
| GET | `/pricing` | `pricing` | Plans/packages |
| GET | `/contact` · POST `/contact` | `contact`, `contact.store` | Throttled form |
| GET | `/about` · `/faq` | `about`, `faq` | Static/CMS |
| GET | `/blog` · `/blog/{slug}` | `blog.index`, `blog.show` | 40/page, comments |
| POST | `/blog/{slug}/comments` | `blog.comments.store` | Auth required |
| GET | `/careers` · `/careers/{opening:slug}` | `careers.index`, `careers.show` | Public openings |
| POST | `/careers/{opening:slug}/apply` | `careers.apply` | Resume upload |
| GET | `/r/{code}` | `referral.redirect` | Referral click capture |
| GET | `/sitemap.xml` | — | Dynamic sitemap |

**Public APIs**
| Method | URI | Name |
|---|---|---|
| GET | `/api/locations/search` | `api.locations.search` |
| GET | `/api/maps/config` · `/autocomplete` · `/geocode` · `/reverse-geocode` | `api.maps.*` |
| GET | `/api/search` · `/api/search/ajax` | `api.search`, `ajax.search` |
| GET | `/api/areas` · `/api/divisions` · `/api/districts/{id}` · `/api/areas/{id}` | `api.*` |
| POST | `/api/listings/{listing}/unlock-contact` | contact unlock |
| POST | `/api/v1/me/switch-role` | role switch |
| POST | `/api/favorites/{listing}` | favorite toggle |
| GET/POST | `/payments/callback/{gateway}` | `payments.callback(.post)` |

### 4.2 Authentication
| Method | URI | Name |
|---|---|---|
| GET/POST | `/register` | `register`, `register.store` |
| GET/POST | `/login` | `login`, `login.store` |
| POST | `/logout` | `logout` |
| GET/POST | `/forgot-password` | `password.request`, `password.email` |
| GET/POST | `/reset-password/{token}`, `/reset-password` | `password.reset`, `password.update` |
| GET | `/login/{provider}` · `/login/{provider}/callback` | `social.redirect`, `social.callback` |
| GET | `/email/verify` · `/email/verify/{id}/{hash}` | `verification.notice`, `verification.verify` |
| POST | `/email/verification-notification` | `verification.send` |

### 4.3 Member Dashboard (`/dashboard`, auth + verified)
| Area | Routes |
|---|---|
| Overview | `dashboard.index`, profile edit/update/preferences, role switch |
| Notifications | index, read-all |
| Listings | index/create/store/show/edit/update/delete/duplicate/reactivate, analytics, promote (GET/POST), images add/delete/primary/reorder |
| Discovery | favorites index/toggle/destroy, compare index/add/remove/clear, saved searches index/store/destroy, search history |
| Communication | inquiries index, messages index/start/show/store |
| Growth | invitations, analytics (funnel) |
| Account | activity, rental (read-only), payments index/show, support |
| Monetization | credits index/history/checkout, subscription index/checkout/cancel |
| KoiFind | index/store/show |
| Verification | index/checkout/evidence/submit, phone send/verify, self-declaration, referral apply |

### 4.4 Admin (`/admin`, auth + `role:Admin|Super Admin`)
| Area | Routes / Permissions |
|---|---|
| Dashboard/Funnel | `admin.dashboard`, `admin.funnel` |
| Finance | `admin.finance.index`, payments mark-paid, refunds |
| Listings | index, bulk, show, approve, reject, feature toggle, destroy |
| Media | index, orphan cleanup, delete |
| Verifications | index, document download, approve/reject; self-declarations approve/reject (`can:manage verifications`) |
| Verification pricing | `admin.verification-types.*` (`can:manage verification pricing`) |
| Promo codes | CRUD (`can:manage promo codes`) |
| Testimonials | CRUD (`can:manage testimonials`) |
| Careers | openings CRUD + applications + status update (`can:manage careers`) |
| KoiFind | `admin.koifind.index`, `admin.koifind.show` (role-only; sidebar under Moderation) |
| Users | CRUD, role change, verified toggle |
| Blog/CMS | blog CRUD + publish toggle, comments approve/delete; CMS CRUD + active toggle |
| Reports | `admin.reports.index` |
| Categories | index, type create/update/toggle, subtype create/toggle |
| Settings | index/update |

---

## 5. Admin Controls (Summary)

- Full listing moderation lifecycle + bulk operations.
- User administration with role assignment and safety guards.
- Verification review (documents, evidence, self-declarations) and tier pricing.
- Financial operations: revenue views, manual payment confirmation, refunds, margin analysis.
- Content management: blog, comments, CMS pages, media library.
- Growth controls: promo codes, testimonials, careers/applications.
- KoiFind oversight: dashboard request card, status/search queue, candidate and shortlist detail view.
- Catalog controls: property types/subtypes.
- Platform settings and reports/funnel analytics.

## 6. User Controls (Summary)

- Register/login/reset/verify; switch between Landlord/Renter/Tenant modes (privileged roles fixed).
- Manage profile/preferences (encrypted NID), password, notifications.
- Create/manage listings with images, features, expiry/reactivation, promotions, analytics.
- Search, map search, favorites, compare, saved searches, search history.
- Contact owners (credit unlock), send inquiries, chat.
- Buy credits, subscribe/cancel plans, view payment history/receipts.
- Complete KYC tiers, phone OTP, self-declaration; view verified badge.
- Invite/refer, view funnel analytics and activity history.
- View read-only tenancy/rent/maintenance data.
- Submit KoiFind (Order Home) requests and track agent candidates.
- Comment on articles (logged-in).

---

## 7. Not Implemented / Incomplete (Decision List)

### 7.1 Broken / High Priority
| # | Item | Status | Details |
|---|---|---|---|
| 1 | **KoiFind (Order Home)** | **FIXED (2026-12-20)** | Models/controller/form/views aligned to canonical `koifind_*` schema: `criteria` JSON, enum statuses (`pending/assigned/in_progress/completed/cancelled`), `budget_min/max`, `preferred_area`, `preferred_date`, `notes`; candidates use `description/price/address/lat/lng/images/status`; shortlists use `name/notes`. Ownership enforced (403), conditional `budget_max >= budget_min` rule, schema guard. `tests/Feature/KoiFindTest.php` = 15 passed / 70 assertions. Remaining Phase 06 work: agent submission + status transitions. |
| 2 | **Social login** | **NOT FUNCTIONAL** | `SocialLoginController` exists but `laravel/socialite` is not installed; Google/Facebook credentials absent. |
| 3 | **Live payment gateway** | **UNVERIFIED** | SSLCommerz is config-gated and force-disabled in production unless `SSLCOMMERZ_VERIFIED=true` and `SSLCOMMERZ_SANDBOX=false` (`SslCommerzGateway::isAvailable()`). Only manual and signed fake flows are verified. Mobile wallets (bKash/Nagad) not integrated. |

### 7.2 Planned Phases (not started)
| # | Phase | Remaining Work |
|---|---|---|
| 4 | **Phase 06 — Trust/AI/KoiFind** | Physical-verification agent workflow (visit scheduling, visit report, photos, admin approval for ৳699 tier); dormant funnel stages `visit`/`rental`; AI matching; rental applications + agreement authoring/signing; agent assignment/SLA/SMS updates/refunds; agent earnings ledger for Job Feed (৳500/job). |
| 5 | **Phase 07 — Property Management SaaS** | Organizations, buildings, units, tenants management UI; rent collection/schedules/receipts; maintenance workflow; expenses; invoice PDFs; subscription dunning; owner portfolio analytics/payouts. (Schema/models + demo data exist only.) |
| 6 | **Phase 08 — Mobile App** | Flutter/Dart app (Android first): search, detail, favorites, messaging, deep links, push notifications, store release. Not started. |
| 7 | **Phase 09 — Production Hardening** | CSP, backups, monitoring/error tracking, deployment pipeline, performance (FontAwesome fonts \~258 kB woff2), accessibility pass, live gateway round-trip, social credentials. |

### 7.3 Smaller Gaps / Technical Debt
| # | Item | Details |
|---|---|---|
| 8 | Owner listing **preview page** | No dedicated preview route/view (dashboard `show` exists but not a public-style preview). |
| 9 | Listing **feature filters in search UI** | `SearchService` supports feature filters (`has_parking`, `has_wifi`, etc.) and create/edit checkboxes exist, but search sidebar UI exposure is incomplete. |
| 10 | **Service categories/providers** | Models + permissions exist; no controllers/views/routes. |
| 11 | **Organization management UI** | Models/tables + demo data; no UI (also Phase 07). |
| 12 | **Blog comment moderation flow** | Public comments are auto-approved on submit (`is_approved = true`); admin approve/delete routes exist but moderation queue semantics may need review. |
| 13 | **Messaging notifications** | No email/push notification when a new message arrives. |
| 14 | **Contact/inquiry notifications** | Mail-only (no database notification). |
| 15 | **Promotion admin UI/analytics** | No admin management screen or per-promotion analytics. |
| 16 | **Subscription invoices/dunning** | Invoice PDFs and failed-payment retry not implemented. |
| 17 | **Curated commits/push** | Prior homepage/testimonials/careers/blog work committed in `37d2e8a`; the 2026-12-20 audit fixes are committed in curated batches (KoiFind, payments, security, docs). |
| 18 | **Secret rotation** | Tooling complete (`.gitignore`, `scripts/audit-git-secrets.ps1`, `PROJECT_TRACKING/SECRET_ROTATION.md`). Owner action pending: rotate `APP_KEY` (re-encrypt `nid_number`) + `BARIKOI_API_KEY`, purge `.env.bak` from history and force-push. Audit script currently exits 1 by design until purge. |
| 19 | **Full-repo Pint pass** | Only touched files are formatted. |
| 20 | **Production QA** | Browser QA done at selected widths; no full cross-browser/accessibility audit. |

---

## 8. Known Risks & Recommendations

1. **Fix KoiFind first** — **DONE (2026-12-20).** Models/controller/form/views aligned to the `koifind_*` schema; `tests/Feature/KoiFindTest.php` passes (15 tests, 70 assertions). Remaining Phase 06 workflow (agent candidate submission + status transitions) is tracked in the roadmap.
2. **Guard schema-dependent queries** — **DONE.** Homepage `testimonials` + `koifind_requests` guards retained; added `Schema::hasTable` guards to `CareerController` (public index/show/apply), `AdminCareerController` (openings/applications), `AdminTestimonialController`, and `KoiFindController`.
3. **Complete Phase 06 before Phase 07** — **ENFORCED.** `PROJECT_TRACKING/REMAINING_PHASES_ROADMAP.md` now marks Phase 07 as blocked until the Phase 06 exit-criteria checklist is fully checked.
4. **Do not enable SSLCommerz in production** — **GUARDED.** `SslCommerzGateway::isAvailable()` returns false in production unless `SSLCOMMERZ_VERIFIED=true` and `SSLCOMMERZ_SANDBOX=false`; `.env.example` documents all `SSLCOMMERZ_*` keys; `PaymentGatewayTest` covers unverified, verified-live, and sandbox-in-production cases. Real credential round-trip remains Phase 09.
5. **Rotate secrets** — **TOOLING DONE, OWNER ACTION PENDING.** `.gitignore` blocks `.env.*` (keeps `.env.example`); `scripts/audit-git-secrets.ps1` reports `.env.bak` in history (`2d33fc4`, `e995816`, `37d2e8a`); `PROJECT_TRACKING/SECRET_ROTATION.md` has the rotation/purge runbook. Confirmed populated in the historical blob: `APP_KEY`, `BARIKOI_API_KEY`. Rotate both, re-encrypt `user_profiles.nid_number`, purge history, force-push, and re-run the audit script.
6. **Commit in curated batches** — **DONE.** Prior Phase 05/homepage/blog work is in `37d2e8a`; the 2026-12-20 audit fixes are split into KoiFind, payments, security tooling, docs/gating, and cleanup commits.

---

## 9. Quick Reference

```bash
php artisan test                 # full suite
php artisan test --filter=BlogTest
php artisan migrate --force
php artisan db:seed --class=RoleSeeder
npm run build                    # Vite production build
vendor\bin\pint --test           # code style check
php artisan route:list           # all routes
```

**Key docs:** `PROJECT_TRACKING/REMAINING_PHASES_ROADMAP.md`, `PROJECT_TRACKING/SECRET_ROTATION.md`, `PROJECT_TRACKING/PROJECT_SECURITY_AUDIT.md`, `PROJECT_TRACKING/AUDIT_AND_COMPLETION_NOTES.md`, `PROJECT_TRACKING/PROJECT_FEATURE_MATRIX.md`.

**Security tooling:** `powershell -ExecutionPolicy Bypass -File scripts/audit-git-secrets.ps1` (exit 1 until `.env.bak` history is purged).
