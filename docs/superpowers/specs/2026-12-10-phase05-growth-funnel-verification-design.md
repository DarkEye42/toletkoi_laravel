# Design: Phase 05 Completion — Growth, Funnel & Paid Verification

**Date:** 2026-12-10
**Status:** Approved
**Spec authority:** `AI_PHASES/PHASE-05-MONETIZATION-PAYMENTS-GROWTH.md`
**Preceded by:** Phase 05 monetization completion (commit `b27fff2`), Phase 04 gap closure (commit `b21e509`)

---

## 1. Intent and Why

Phase 05 shipped the commercial spine: credit packages, tenant/owner plans, sponsored listings, a gateway abstraction with idempotent callbacks, an admin finance dashboard, and a ledger audit. The tracking docs then explicitly deferred three areas of the same spec as "out of Phase 05 scope":

1. **Growth** (spec:131) — referral codes, referral rewards, promo codes, campaign attribution, UTM/source tracking, conversion analytics.
2. **Critical Funnel** (spec:141) — visitor → registration → profile completion → search → listing view → favorite → contact attempt → contact unlock → owner response → visit → rental → repeat engagement.
3. **Verification Pricing** (spec:68) — Phone free, Owner ৳149, Property ৳399, Physical ৳699–999.

Zero code exists for any of them: `app/` contains no referral, promo-code, UTM, campaign or funnel code, and `VerificationController` performs free document submission with no payment step.

This design closes all three, plus the supporting gaps the spec names: the `verification` revenue source (`RevenueEntry` defines only `credit`/`subscription`/`promotion`) and contribution-margin reporting in the finance dashboard.

**Why now:** these are the only remaining Phase 05 spec areas. Finishing them makes Phase 05 genuinely complete rather than "complete except the parts we deferred," and unblocks Phase 06 without a monetization hole in the middle of it.

---

## 2. Goals

- Referral codes with rewards paid through the existing credit system, plus a user-facing Invitations page with real statistics.
- Promo codes redeemable at checkout against credit packages and subscriptions, authored exclusively by admins through a full CRUD surface.
- Campaign attribution and UTM/source tracking, first-touch on the user and last-touch on each event.
- Conversion analytics over the spec's funnel stages.
- An append-only funnel event store that tracks anonymous visitors before signup and merges them on registration.
- A paid KYC verification system: five tiers flowing through the existing gateway/idempotency path, evidence-based, with a self-declaration reviewed once per user and a verified badge shown everywhere.
- Prices on **both** tiers and documents, editable in the admin panel by Super Admin and by Admins granted a specific permission.
- `verification` added as a revenue source.
- Contribution margin surfaced in `/admin/finance`.

## 3. Non-goals and Anti-goals

- **No** KoiFind, rental applications, agreement authoring, rent collection or maintenance workflows — Phases 06–07.
- **No** live SMS provider credentials. The SMS driver ships as `log`/`fake`; real credentials join the deferred list beside SSLCommerz and social login.
- **No** live gateway credentials or callback handling changes.
- **No** paid ranking that damages search relevance (spec:66). Promotions keep their existing flag-based behaviour.
- **Do not** break the existing free `nid`/`passport`/`trade_license`/`tin` flow or the `profile.nid_verified_at` side effect on `nid` approval.
- **Do not** record funnel events in `activity_logs`. That table is a signed-in-user security/account feed; funnel events include anonymous visitors and are analytics, not audit.
- **Do not** add unlimited monthly free credits (spec:27).
- **No** field-agent scheduling for `physical` verification — the tier sells and records, the inspection itself is Phase 06/07.
- **No** video liveness SDK. Liveness is a selfie photo upload.

## 4. Constraints

- Existing payment spine must be reused, not forked: `PaymentService::checkout*()` → `PaymentTransaction` → `fulfill*()` → `recordRevenue()`, with `PaymentCallbackController` handling signed callbacks.
- Admin routes sit behind `Route::middleware(['auth', 'role:Admin|Super Admin'])->prefix('admin')` (`routes/web.php:348`).
- Spatie permission is installed (`config/permission.php` exists); `RoleSeeder` already grants fine permissions such as `manage credit packages` and `manage subscription plans`.
- The suite currently passes at **293 tests / 952 assertions** and `vendor\bin\pint --test` is clean. Both must remain so.
- Windows/PowerShell environment; `rg` is unavailable — use `Select-String` or the grep tool.

## 5. Approaches Considered

### 5.1 Overall shape

**Chosen — Approach 1: three independent modules on the existing payment spine.**

- **Growth** module: own tables, own controllers, rewards routed through `CreditService`.
- **Funnel** module: one append-only table plus a recorder service invoked from existing controllers.
- **Verification payments**: one new payment type on the existing spine.

Each module ships and tests independently; no module depends on another's internals.

**Rejected — Approach 2: one unified `campaigns` entity** behind referral + promo + UTM + funnel. Fewer tables, but promo codes are not campaigns and it couples four features that change at different rates.

**Rejected — Approach 3: derive the funnel from existing tables** (`users`, listing views, favorites, contact unlocks). Cheapest, but it cannot see anonymous visitors before signup and cannot carry campaign attribution — which is most of what the spec asks for.

### 5.2 Verification schema: A vs B vs C

| | **A** — tiers as rows in `verification_types` | **B** — separate `verification_tiers` table | **C** — price the existing document rows |
|---|---|---|---|
| Migration | add `price` | new table + `tier_id` FK on `verifications` | add `price` |
| Reuse | controller and payment spine untouched | join needed everywhere | controller untouched |
| Axis clarity | ❌ badge vs document indistinguishable | ✅ clean separation | ❌ wrong axis entirely |
| Admin UI | one CRUD, mixed list | two CRUDs | one CRUD |
| Query paid verifications | needs slug knowledge | `whereNotNull(tier_id)` | needs slug knowledge |

**Chosen — synthesis: A's single table with B's explicit axis.**

Keep one table (A's migration and reuse), adopt B's separation by adding a `kind` discriminator column. One migration adds `price` **and** `kind`.

Evidence binding comes from a `required_documents` array on `VerificationType`. *(Erratum, 2026-12-10: the design originally claimed this column was "already existing" — it was not. `verification_types` shipped only `id, name, slug, description, is_required, is_active`; the model's `$fillable`/`$casts` referenced `required_documents` (and `name_bn`, `sort_order`) but no migration ever created them. Task 1 adds `required_documents` json nullable in `2026_12_10_000007`.)* The model casts it to array (`VerificationType.php`). A tier declares its evidence and a single `Verification` row of that type carries the documents that justify it. No `tier_id` column, no two-dimensional verification records.

**Rejected — C** puts a price on `nid`, which is required-and-free today and has no physical-inspection equivalent.

### 5.3 Funnel storage

**Chosen — dedicated `funnel_events` table (Option 1).** Append-only, one row per stage hit, carries `session_hash` for anonymous visitors, `user_id` once known, `listing_id`, `campaign` context, and `created_at`.

**Rejected — reuse `activity_logs`:** pollutes a security feed with analytics and cannot hold anonymous visitors.
**Rejected — derive from existing tables:** loses anonymous visitors and campaign attribution.

### 5.4 Phone verification mechanism

**Chosen — P2: real OTP through a pluggable SMS driver.**

The codebase already proves this pattern with `App\Payments\Contracts\PaymentGateway` + `GatewayManager` (`manual`, `fake`, config-gated `sslcommerz`). Mirror it exactly:

- `App\Sms\Contracts\SmsGateway` — `send(string $phone, string $message): void`
- `App\Sms\SmsManager` — Laravel driver manager
- Drivers: `log` (writes to the log, used in dev), `fake` (records in-memory, used by tests)
- `config/sms.php` — `default` driver plus a config-gated real provider block, mirroring `config/payments.php`

A `phone_otps` table stores a **hashed** code — never plaintext.

| Control | Value |
|---|---|
| Code length | 6 digits |
| Expiry | 5 minutes |
| Resend cooldown | 60 seconds |
| Max sends | 3 per 15 minutes per phone |
| Max verify attempts | 5 per code |

On success: set `profile.phone` and `profile.phone_verified_at = now()`, then invalidate the code.

**Rejected — P1 (mark verified with no proof):** a "Phone verified" badge anyone can claim by typing a number; worthless as trust signal.
**Rejected — P3 (defer phone verification):** the spec lists Phone as a tier; dropping it leaves the spec unfinished.

### 5.5 Physical price band

The spec gives ৳699–999, a range. Checkout must charge exactly one number.

**Chosen — one `physical` row seeded at ৳699** (the band's floor). The ৳699–999 band is operator guidance, documented in the seeder, not a customer-facing choice. Because prices are admin-editable (§6.3), the operator raises it to ৳999 whenever they choose.

**Rejected — `price_min`/`price_max` columns:** two numbers the checkout still has to collapse to one.
**Rejected — two SKUs (`physical_standard` / `physical_premium`):** doubles admin clutter for a service that has no field-agent workflow yet.
**Rejected — config-driven price:** conflicts with the requirement that prices be editable in the admin panel; data beats config here.

### 5.6 Promo code authoring surface

**Chosen — full admin CRUD** at `/admin/promo-codes`, gated by a new `manage promo codes` permission. Super Admin always; Admin only when granted; any role grantable through the existing role/permission UI. Users can only redeem — never author.

**Rejected — seeder-only, matching the `manage credit packages` precedent:** promo codes carry `starts_at`/`ends_at`/`max_redemptions`, which are useless if only a deploy can set them. An operator must be able to run a weekend promotion without a release.

### 5.7 Referral surface and click tracking

**Chosen — dedicated Invitations dashboard page** at `/dashboard/invitations` with a sidebar link, showing the referral code, the full shareable link, and statistics: link clicks, referred users, credits earned.

Link clicks are only countable if links resolve through the app, so a tracked redirect `/r/{code}` increments a counter, seeds attribution into the session, and forwards to `/register`.

**Rejected — showing the code only on the profile page:** the spec asks for "conversion analytics"; a bare code with no click or conversion numbers cannot answer that.

### 5.8 Self-declaration scope

**Chosen — once per user.** A `self_declarations` record on the profile, reviewed once. Approval grants the role badge (owner/tenant/agent/provider) until revoked. Per-tier verification reuses it rather than re-collecting the same letter.

**Rejected — once per verification request:** a user buying `owner` then `property` would write the same letter twice, and admin would review identical evidence twice.

### 5.9 Referral reward model

**Chosen — flat credit reward.** Config-driven (`config/referral.php`, default 50 credits), granted on registration, displayed on the Invitations page as "credits earned."

Matches spec:24 ("Recommended registration bonus: 50 credits") and the reward framing in spec:135.

**Rejected — commission on referee spend:** a revenue-share ledger with recurring payouts and refund handling. Substantially larger than anything the spec describes, and it converts a growth feature into a second payments system.

---

## 6. Decisions (as approved)

| # | Decision | Source |
|---|---|---|
| 1 | Approach 1 — three independent modules on the existing payment spine | approved |
| 2 | Funnel storage — dedicated `funnel_events` table (Option 1) | approved (Decision A) |
| 3 | Verification — Option A base with B's `kind` axis; price on both tiers and documents; all prices admin-editable | approved |
| 4 | Phone verification — OTP via pluggable SMS driver | delegated, §5.4 |
| 5 | Physical price — single ৳699 row, band documented, admin-editable | delegated, §5.5 |
| 6 | UTM — middleware captures into session; first-touch persisted to the user at signup; last-touch stamped on each funnel event | approved |
| 7 | Referral reward — flat credit reward on referee registration, idempotent through `CreditService` | approved (§5.9) |
| 8 | Promo codes — percent and fixed, valid against credit packages and subscriptions, with per-code and per-user redemption limits | approved |
| 9 | Contribution margin — net revenue − referral reward cost − promo discount cost | approved |
| 10 | Promo authoring — full admin CRUD at `/admin/promo-codes` under `manage promo codes`; users redeem only | approved (item 01) |
| 11 | Referral surface — Invitations dashboard page + sidebar link with clicks, referred users, rewards earned; tracked `/r/{code}` redirect | approved (item 02) |
| 12 | Verification tiers — five: `phone` ৳0, `tenant` ৳149, `owner` ৳149, `property` ৳399, `physical` ৳699 | approved (item 03) |
| 13 | Self-declaration — once per user, reviewed once, grants role badge until revoked | approved (item 03) |
| 14 | Verified badge — one Blade component showing the user's highest approved tier, rendered beside name on listings, profiles and dashboards | approved (item 03) |

---

## 7. The Parts

### 7.1 Growth module

**New tables**

`referral_codes`
- `id`, `user_id` (owner), `code` (unique, uppercase alnum), `is_active`, `uses_count`, `max_uses` (nullable = unlimited), `created_at`, `updated_at`.

`referrals`
- `id`, `referrer_id` → users, `referred_id` → users unique (one referral per referred user), `referral_code_id` → referral_codes, `status` enum `pending|qualified|rejected`, `rewarded_at` (nullable), `created_at`, `updated_at`.

`referral_clicks`
- `id`, `referral_code_id` indexed, `session_hash` indexed, `ip_address`, `user_agent`, `converted_user_id` nullable → users (set when that session registers), `created_at`. Append-only.

`promo_codes`
- `id`, `code` (unique, uppercase), `type` enum `percent|fixed`, `value` decimal, `applies_to` json (subset of `credit_package|subscription`), `max_redemptions` (nullable), `redemptions_count`, `per_user_limit` default 1, `starts_at`, `ends_at` (nullable), `is_active`, `created_by` nullable → users, `created_at`, `updated_at`.

`promo_redemptions`
- `id`, `promo_code_id`, `user_id`, `payment_transaction_id` nullable unique, `discount_amount` decimal, `status` enum `reserved|applied|released`, `created_at`, `updated_at`.

**Users attribution columns** (one migration)
- `users.referral_code_id` nullable FK → referral_codes (the code they signed up through)
- `users.referred_by_id` nullable FK → users
- `users.utm_source`, `utm_medium`, `utm_campaign`, `utm_term`, `utm_content` — nullable strings, first-touch
- `users.first_seen_at` timestamp nullable
- `users.referral_link` — nullable, the code itself for fast dashboard lookup (derived, not authoritative)

**Behaviour**

- **Referral reward** fires when a referred user registers. Amount lives in `config/referral.php` (`reward_credits`, default 50). Paid via `CreditService` with `reference_type = Referral::class` and `reference_id = $referral->id`, so a replayed event is a no-op — the same idempotency discipline `fulfillCredit()` uses (`PaymentService.php:358`).
- **Referral capture:** `?ref=CODE` on `/register`, also honoured by the `/r/{code}` redirect which increments `referral_clicks` and seeds the session. An unknown or inactive code is silently ignored — registration must never fail because of a bad referral link. Self-referral is blocked.
- **`qualified`** is set on registration; a later `rejected` state exists for abuse handling but is not wired to an admin UI in this pass.
- **Promo authoring** is admin-only: `GET/POST /admin/promo-codes`, `PATCH/DELETE /admin/promo-codes/{promoCode}`, all behind `can:manage promo codes`. `created_by` records the authoring admin. No user-facing authoring surface exists.
- **Promo redemption timing — reserve then confirm.** At checkout initiation, inside a transaction with `lockForUpdate` on the promo row, a `promo_redemptions` row is written `reserved` and `redemptions_count` incremented. At callback fulfilment it flips to `applied`. On `FAILED`/`CANCELLED` it flips to `released` and the count decrements. The unique `payment_transaction_id` is the idempotency guard: a replayed callback cannot re-apply. This avoids both failure modes — no leaked slots from abandoned payments, no limit race from concurrent checkouts.
- **Discount is computed server-side** from `promo_codes`, never trusted from the request. The discounted amount becomes the `PaymentTransaction.amount`, so `recordRevenue()` books the real gross automatically and the finance dashboard stays correct with no special-casing.

**Invitation page** — `GET /dashboard/invitations`

- Referral code, full shareable link (`/r/{code}`), copy button.
- Statistics: link clicks (from `referral_clicks`), referred users (from `referrals`), credits earned (sum of referral rewards issued to this user).
- Recent invited-user list with join date and status.

### 7.2 Funnel module

**New table** `funnel_events`

- `id`
- `stage` string, indexed — one of the twelve spec stages
- `session_hash` string, indexed — `hash('sha256', session()->getId())`, present for anonymous visitors
- `user_id` nullable FK → users, indexed — filled once the session is associated with a user
- `listing_id` nullable FK → listings
- `campaign` json nullable — `{source, medium, campaign, term, content}` captured at event time
- `metadata` json nullable — stage-specific detail (e.g. `query` for search, `unlock_type` for contact unlock)
- `created_at` indexed — append-only; no `updated_at`

**Stages** (spec:141-155, verbatim)

`visitor`, `registration`, `profile_completion`, `search`, `listing_view`, `favorite`, `contact_attempt`, `contact_unlock`, `owner_response`, `visit`, `rental`, `repeat_engagement`.

**Dormant stages.** `visit` and `rental` have no call site today — visit scheduling and tenancy creation are Phase 06/07 features, already excluded by §3. Both stages remain in the enum and appear as columns in analytics reading zero, and light up automatically when those features land. Step 8's tests assert the ten stages that have call sites plus assert the enum contains all twelve.

**Recorder** — `App\Services\FunnelRecorder`

- `record(string $stage, ?array $context = null): void`
- Resolves `session_hash`, `user_id`, current `campaign` (from session), and optional `listing_id` from context.
- Writes one row. Never throws into the request path — a tracking failure must not break a listing view or a checkout. Failures log and return.
- Deduplication is intentionally **not** applied: the funnel measures hits, not unique users. Conversion rates are computed as distinct users per stage in the query layer.

**Anonymous → known merge**

`session_hash` alone cannot be joined to a user. On registration the recorder writes a `registration` event carrying both `session_hash` and the new `user_id` in the same row. Every later event from that browser carries `user_id` directly. Pre-signup events remain attributed to the session hash and are aggregated by session in the analytics query, not silently rewritten.

**Instrumentation points** (existing call sites, one line each)

| Stage | Where |
|---|---|
| `visitor` | global middleware, first hit per session |
| `registration` | `RegisterController` on success |
| `profile_completion` | `ProfileController`, first time the completeness rule in §7.5 holds |
| `search` | `SearchController::index` and `ListingController::index` — page loads only; AJAX `/api/search` is excluded so autocomplete does not inflate hits |
| `listing_view` | `ListingController` show, beside the existing view counter |
| `favorite` | `FavoriteController` store |
| `contact_attempt` | `ConversationController::start` (the Phase 04 message-to-owner composer) |
| `contact_unlock` | `ContactUnlock` creation |
| `owner_response` | `ConversationController` first reply from the owner |
| `visit` | dormant — Phase 06/07 |
| `rental` | dormant — Phase 06/07 |
| `repeat_engagement` | a returning user whose prior `funnel_events` row for this `user_id` (or `session_hash`) falls on an earlier calendar day |

**Analytics** — `GET /dashboard/analytics` plus an admin view. Reports per stage: total hits, distinct sessions, distinct users, and stage-to-stage conversion rate over a selected range. Anonymous and known are separate columns so pre-signup loss is visible rather than hidden.

### 7.3 Verification module

**Migration — `verification_types` gains two columns**

- `price` decimal(10,2) not null default 0
- `kind` enum(`tier`,`document`) not null default `document`

**Seeder — five tiers**

| name | slug | kind | price | required_documents |
|---|---|---|---:|---|
| Phone Verified | `phone` | tier | 0 | `[]` (OTP only) |
| Tenant Verified | `tenant` | tier | 149 | `['nid','phone','geo_location','selfie','address_proof','trade_license?']` |
| Owner Verified | `owner` | tier | 149 | `['nid','phone','geo_location','selfie','address_proof','trade_license?']` |
| Property Verified | `property` | tier | 399 | `['owner_nid','trade_license?','property_tax_receipt','property_photos']` |
| Physical Verification | `physical` | tier | 699 | `['nid']` + offline agent visit (Phase 06/07) |

Existing `nid`, `passport`, `trade_license`, `tin` rows are updated to `kind = document`, `price = 0`.

Seeder comment records the spec's ৳699–999 band as operator guidance for the `physical` row.

`?` suffix means optional evidence — accepted when present, not required for submission.

**Evidence handling**

- `geo_location` — captured client-side via the browser Geolocation API, stored as lat/lng plus a human-readable address string.
- `selfie` — a photo upload. No video liveness SDK.
- `property_photos` — **multi-file upload**. Today's form accepts exactly one file per submission; this changes to accept many for photo evidence.
- `address_proof` — a document upload.
- All evidence attaches to the already-paid `Verification` row. **Upload happens after payment, never before** — otherwise an admin could approve an unpaid verification.

**Payment integration**

- `PaymentTransaction::TYPE_VERIFICATION = 'verification'`
- `PaymentService::checkoutVerification(User $user, VerificationType $type, string $gatewayKey, ?string $ip = null)` — same shape as `checkoutPromotion()`; aborts if `$type->kind !== 'tier'` or price is 0 (free tiers skip checkout entirely).
- `fulfillVerification(PaymentTransaction $payment)` — idempotent by `Verification::where('payment_transaction_id', $payment->id)->exists()`, mirroring `fulfillPromotion()` (`PaymentService.php:447`). Creates the `Verification` row in `pending` with `metadata.payment_order_id`.
- `PaymentService::revenueSource()` gains `PaymentTransaction::TYPE_VERIFICATION => RevenueEntry::VERIFICATION`.
- `RevenueEntry::VERIFICATION = 'verification'` constant added.
- `fulfill()` match arm added.
- **Refund policy:** refunding a pending verification sets it `expired` so it cannot be approved. Refunding an already-approved verification does not auto-revoke — the admin already performed review work — but writes an `AuditLog` entry for follow-up.

**Flow**

- **Free tier (`phone`, price 0):** no payment transaction. The flow is the OTP flow in §5.4.
- **Paid tier:** user selects tier → `checkoutVerification()` → gateway → signed callback → `fulfillVerification()` creates `pending` Verification → user attaches evidence → admin reviews in the existing `/admin/verifications` queue → approve/reject as today.
- **Document kind rows:** current free behaviour preserved exactly. Approving `nid` still sets `profile.nid_verified_at` (`AdminVerificationController.php:66`).

**Self-declaration** — `self_declarations` table

- `id`, `user_id` unique → users, `document_path`, `status` enum `pending|approved|rejected`, `rejection_reason`, `reviewed_by` nullable → users, `reviewed_at`, `created_at`, `updated_at`.
- One per user. Submitted from the Invitations/verification area. Admin reviews it in the existing verification queue.
- Approval grants the user's role badge (owner/tenant/agent/provider) until revoked.

**Verified badge**

- One Blade component `<x-verified-badge :user="$user" />` showing the user's **highest** approved tier: `physical` > `property` > `owner` > `tenant` > `phone`.
- Rendered beside the name on listings, profiles, dashboards and message threads.
- Derived from approved `Verification` rows plus an approved `self_declarations` record; never stored denormalised, so a revocation takes effect immediately.

**Admin price editing**

- Routes under the existing admin group:
  - `GET /admin/verification-types` — list, grouped by `kind`
  - `PATCH /admin/verification-types/{verificationType}` — update `price` and `is_active`
- New permission `manage verification pricing`, created in `RoleSeeder` alongside `manage credit packages`.
- Grant to **Super Admin** unconditionally, and to **Admin** — satisfying "Super Admin & special role given Admins." Any role may be granted the permission through the existing role/permission UI, so "special role given Admins" is configurable rather than hardcoded.
- Route-level: `can:manage verification pricing` on the PATCH, with the GET view readable by the existing `role:Admin|Super Admin` group.
- `VerificationType` model gains `price` and `kind` to `$fillable` and `price` to casts.
- Editing price does not alter any already-pending or already-completed verification; the price is captured on `PaymentTransaction.amount` at checkout.

**Promo code CRUD** — `manage promo codes` permission

- `GET /admin/promo-codes` — list with redemption counts and status
- `POST /admin/promo-codes` — create
- `PATCH /admin/promo-codes/{promoCode}` — update
- `DELETE /admin/promo-codes/{promoCode}` — soft-disable preferred over hard delete when redemptions exist
- All behind `can:manage promo codes`.

### 7.4 Finance — contribution margin

`AdminFinanceController::index()` already computes gross, fees, refunds, net, revenue-by-source and a daily trend. Add:

- **Referral reward cost** — sum of referral credits issued in range × the effective credit rate. Effective rate = `CreditPackage` price ÷ total credits for the cheapest active package, so a reward is valued at what the company would have sold those credits for.
- **Promo discount cost** — sum of `promo_redemptions.discount_amount` in range where `status = applied`. This is revenue that was never booked, so it is a genuine contribution cost.
- **Contribution margin** = `net − referral_reward_cost − promo_discount_cost`, shown as an absolute amount and a percentage of gross.
- Both costs are also broken out as their own tiles so the number is auditable rather than opaque.

`gpm` (existing, `AdminFinanceController.php:34`) stays as-is; contribution margin is a distinct tile, not a replacement.

### 7.5 Profile completeness definition

`profile_completion` needs a durable, unambiguous rule.

**Chosen — a profile is complete when** it has a display name, a verified-or-present phone number, and a division/district/area set (enough to browse meaningfully).

**Durable first-fire marker:** `users.profile_completed_at` timestamp, set once when the rule first holds and never reset. The recorder fires only on the transition to non-null, so the stage counts completions rather than every save.

---

## 8. What's Left to the Builder

Implementation order, each step gated by a failing test first:

1. **Verification pricing foundation** — migration for `price`/`kind`, seeder update with five tiers, model fillable/casts. Test: seeded tiers exist with correct prices and kinds; documents are `kind=document`.
2. **Admin price editing** — controller, routes, view, `manage verification pricing` permission. Test: Super Admin can PATCH; Admin without the permission is denied; Admin with it succeeds; price change is reflected on the next checkout.
3. **Promo code CRUD** — controller, routes, views, `manage promo codes` permission. Test: permission gating on all four verbs; `created_by` recorded; deactivate-instead-of-delete when redemptions exist.
4. **Paid verification checkout** — `checkoutVerification`, `fulfillVerification`, `TYPE_VERIFICATION`, `RevenueEntry::VERIFICATION`, revenue-source mapping. Test: paid tier creates a PENDING transaction; duplicate callback creates exactly one Verification and one RevenueEntry; free tier creates no transaction; refund of a pending verification expires it; document flow still works and `nid` still sets `nid_verified_at`.
5. **SMS driver + phone OTP** — contract, manager, `log`/`fake` drivers, `config/sms.php`, `phone_otps` migration, controller endpoints. Test: code sent through the fake driver; wrong code fails; expired code fails; resend cooldown enforced; attempt limit enforced; success sets `phone_verified_at` and invalidates the code; no plaintext code is stored.
6. **Evidence upload** — multi-file support, geolocation capture, selfie, address proof; attach-to-paid-verification flow. Test: evidence can only attach to a paid (or free-tier) verification owned by the user; multi-file upload stores all files; upload before payment is rejected.
7. **Self-declaration + verified badge** — table, submission, admin review, Blade component. Test: one declaration per user; approval grants the badge; badge shows the highest approved tier; revocation removes it immediately.
8. **Growth tables + referral flow** — migrations, models, config, `/r/{code}` redirect, Invitations page. Test: signup with a code creates a `pending` then `qualified` referral; reward credits issued exactly once on a replayed event; `max_uses` and per-user limits enforced; click increments counter and seeds session; invalid code silently ignored; self-referral blocked; Invitations page shows clicks, referred users, credits earned.
9. **Promo redemption** — reserve/confirm/release lifecycle at checkout. Test: percent and fixed both discount correctly; expired/inactive codes rejected; per-user and global limits enforced; abandoned checkout releases the slot; a replayed callback cannot re-apply; booked gross equals the discounted amount.
10. **UTM capture** — middleware writing to session, persisted to `users` at registration as first-touch, stamped per-event as last-touch. Test: first-touch is not overwritten by a later visit; untagged visits leave attribution null.
11. **Funnel events** — migration, `FunnelRecorder`, instrumentation at the ten active stages. Test: each active stage writes one row with the expected `session_hash`/`user_id`; the stage enum contains all twelve; a recorder failure does not break the host request; anonymous events carry no `user_id`.
12. **Funnel analytics** — query layer + views. Test: conversion rates computed over distinct users; anonymous and known columns both present; range filter respected; dormant stages render zero.
13. **Contribution margin** — controller computation + finance view tiles. Test: known gross/fees/refunds/net plus seeded referral and promo costs produce the expected margin.
14. **Profile completeness** — `profile_completed_at` marker + `profile_completion` instrumentation. Test: fires exactly once on first satisfaction of the rule; does not re-fire on later saves.
15. **Docs + verification** — update `PROJECT_STATUS.md`, `PROJECT_NEXT_TASK.md`, `PROJECT_TESTS.md`, `PROJECT_CHANGELOG.md`, `PROJECT_FEATURE_MATRIX.md`, `PROJECT_DECISIONS.md`. Full suite green, Pint clean, browser QA of admin pricing, promo CRUD, paid checkout, phone OTP, evidence upload, badge, Invitations page, funnel analytics and finance margin.

**Cross-cutting requirements for every step**

- Tests follow the existing `tests/Feature/*` style with the `CreatesDashboardFixtures` concern where fixtures overlap.
- `php artisan test` must stay green at every commit; the final count will exceed 293.
- `vendor\bin\pint --test` must pass.
- Nothing in `activity_logs` receives funnel events.
- Free document verification behaviour is preserved bit-for-bit.
