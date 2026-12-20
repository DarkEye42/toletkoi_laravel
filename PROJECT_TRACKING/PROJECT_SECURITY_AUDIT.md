# ToLetKoi — Security Audit Report (Phase 0)

**Audit Date:** 2026-12-08
**Scope:** Full source audit across routes, controllers, models, middleware, views, storage, and configuration.

---

## Summary of Findings

| ID | Severity | Area | Status | Summary |
|---|---|---|---|---|
| `SEC-001` | **CRITICAL** | Contact Unlock Paywall / API | **Fixed (2026-12-08)** | `/api/search` now returns a whitelisted payload (no `contact_*`, no user email). Regression: `ApiSearchPrivacyTest`. |
| `SEC-002` | **HIGH** | Secrets / Third-Party API | **Fixed (2026-12-08)** | `getTileUrl()` returns `null` (raster tiles deprecated); the API key is never serialized to the client. |
| `SEC-003` | **HIGH** | XSS (Stored) | **Fixed (2026-12-08)** | Popups/cards use `textContent`/escaped nodes (`search/map.blade.php`, `listings/show.blade.php`). |
| `SEC-004` | **HIGH** | Auth / Email Verification | **Fixed (2026-12-08)** | `verification.notice`/`verify`/`send` routes exist and `User` implements the `MustVerifyEmail` contract. Regression: `EmailVerificationTest`. |
| `SEC-005` | **HIGH** | Monetization / Payments | **Fixed (2026-12-08)** | `purchase()`/`subscribe()` no longer grant credits/subscriptions without a gateway; they return a "temporarily unavailable" error. |
| `SEC-006` | **MEDIUM** | PII / Data Protection | **Fixed (2026-12-08)** | `user_profiles.nid_number` encrypted via `Crypt` with legacy-plaintext fallback. Regression: `UserProfileEncryptionTest`. |
| `SEC-007` | **MEDIUM** | Production Dependencies / Config | **Fixed (2026-12-08)** | Debugbar moved to `require-dev`; `trustProxies` is env-driven (`TRUSTED_PROXIES`) and tests pin it empty. Regression: `TrustedProxiesTest`. |
| `SEC-008` | **MEDIUM** | Authorization Consistency | **Fixed (2026-12-08)** | `ListingManageController` now authorizes through `ListingPolicy` (`view`/`update`/`delete`/`manageImages`); `AdminUserController` and `RoleSwitchController` keep `user_roles` and spatie `model_has_roles` in sync. |
| `SEC-009` | **LOW** | Password Reset Validation | **Fixed (2026-12-08)** | Password policy centralized via `Password::defaults()` in `AppServiceProvider`; used by reset, registration and profile validation. Regression: `PasswordPolicyTest`. |

---

## Remediation Verification (2026-12-08)
- `php artisan test` — **163 passed / 435 assertions**.
- `ApiSearchPrivacyTest` asserts the public search payload omits `contact_name`, `contact_phone`, `contact_email`.
- `EmailVerificationTest` covers the full verify/resend/signed-link flow.
- `UserProfileEncryptionTest` asserts the raw column differs from plaintext and decrypts with `Crypt::decryptString`.
- `TrustedProxiesTest` asserts a spoofed `X-Forwarded-For` does not change the client IP when `TRUSTED_PROXIES` is unset.
- `PasswordPolicyTest` asserts the reset flow honours `Password::defaults()` (rejects below, accepts compliant).
- `NotificationDeliveryTest` asserts registration, listing approval and verification review write database notifications.
- `RoleSwitchTest` asserts the profile page shows the account-mode switch for consumers and hides it for privileged roles.
- `composer validate` — valid; `barryvdh/laravel-debugbar` now under `packages-dev` in `composer.lock`.

---

## Detailed Controls Verification
> Original audit snapshot — the status table and remediation verification above are authoritative for current state.

### 1. Authentication & Session Security
- `LoginController` calls `$request->session()->regenerate()` on login and `$request->session()->invalidate(); $request->session()->regenerateToken();` on logout.
- Login (`throttle:5,1`), Register (`throttle:10,1`), Forgot Password (`throttle:3,1`), Contact (`throttle:5,1`), Unlock Contact (`throttle:10,1`), Maps Proxy (`throttle:120,1`) are rate-limited.
- `RegisterRequest` restricts `role` to `in:landlord,tenant,agent`, preventing self-assignment of `Admin` or `Super Admin`.
- **Gap (`SEC-004`):** Missing `verification.notice` / `verification.verify` / `verification.send` routes breaks the `verified` middleware loop for unverified registrations.

### 2. Authorization & IDOR Prevention
- Admin routes (`/admin/*`) are protected by `['auth', 'role:Admin|Super Admin']`.
- Owner listing routes are protected by `listing.owner` (`EnsureListingOwner`) plus controller ownership checks.
- `AdminUserController` prevents self-role-change, self-deletion, and deleting the last Super Admin.
- `VerificationDocument` download checks `$document->verification_id !== $verification->id` and streams from private `local` disk.
- **Gap (`SEC-008`):** `ListingPolicy` exists (`view`, `update`, `delete`, `manageImages`) but is unused; `user_roles` vs `model_has_roles` mismatch breaks role filtering.

### 3. Contact Paywall & PII Protection
- `ListingController::unlockContact()` and `CreditService::deductForUnlock()` properly use `DB::transaction()`, `lockForUpdate()`, unique index `(user_id, lead_id)`, and published-status checks.
- **Critical Gap (`SEC-001`):** `SearchController::apiSearch()` returns `$query->limit(50)->get()` directly as JSON, bypassing the contact-unlock check and exposing `contact_phone`, `contact_email`, `contact_name`, and `user.email`.
- **Gap (`SEC-006`):** `UserProfile::nid_number` is unencrypted. KYC uploaded files in `VerificationController` properly use private `local` storage.

### 4. Injection, CSRF & XSS
- Eloquent parameterized queries are used across services/controllers; `SearchService::applyRadiusFilter()` binds `$lat, $lng, $lat, $radiusKm` via placeholders.
- Session-based forms use `@csrf`.
- **Gap (`SEC-003`):** Client-side DOM/Leaflet popup HTML concatenation in `listings/show.blade.php` and `search/map.blade.php` introduces stored XSS via listing titles/addresses.

### 5. File Upload Security
- `ImageService` validates `isValid()`, MIME whitelist (`jpeg`, `png`, `gif`, `webp`), max 5 MB, header parsing via `getimagesize()`, minimum 200x200 px, decompression bomb guard (`40M` pixels), and re-encodes to WebP (stripping EXIF metadata).
- `VerificationController` validates `jpg,jpeg,png,pdf`, max 10 MB, and stores on private `local` disk.

### 6. Secrets & Environment
- `.env` is gitignored and not exposed in `PROJECT_TRACKING/`. `.gitignore` now covers `.env` and `.env.*` (with `!.env.example`), plus accidental `storage/framework/lsp-*.php` artifacts.
- **Finding (`SEC-008`):** `.env.bak` was committed in history (`2d33fc4`, `e995816`) and deleted in `37d2e8a`. The blob contained a populated `APP_KEY` and `BARIKOI_API_KEY` (plus local DB/mail placeholders). Rotation steps, APP_KEY re-encryption procedure, and history-purge commands are documented in `PROJECT_TRACKING/SECRET_ROTATION.md`. Run `scripts/audit-git-secrets.ps1` to verify.
- `.env.example` now documents `PAYMENT_DEFAULT_GATEWAY`, `SSLCOMMERZ_*` (including `SSLCOMMERZ_VERIFIED`), `BARIKOI_API_KEY`, `SMS_DRIVER`, and `REFERRAL_REWARD_CREDITS`.
- SSLCommerz is force-disabled in production unless `SSLCOMMERZ_VERIFIED=true` and `SSLCOMMERZ_SANDBOX=false`; see `App\Payments\Gateways\SslCommerzGateway::isAvailable()`.
- **Gap (`SEC-002`):** `BARIKOI_API_KEY` is currently serialized into every Blade HTML response via `window.BARIKOI_CONFIG` and `GET /api/maps/config`. Rotate the key first, then move map config to a restricted/proxy endpoint.
- **Gap (`SEC-007`):** `barryvdh/laravel-debugbar` should be in `require-dev` so `composer install --no-dev` excludes it in production.


## 2026-12-20 - KoiFind implementation status

- KoiFind Job Feed is implemented end-to-end: public /jobs, authenticated application/candidate flow, dashboard owner actions, bounty checkout/contact gating, and permission-gated admin controls.
- Migration: 2026_12_20_000001_add_koifind_job_feed_workflow_tables.php adds bounty fields to koifind_requests and creates koifind_applications.
- Verification: **442 tests passed / 1900 assertions**; `vendor\bin\pint --test` passes.
- Deferred: hunter payout/escrow ledger; secret rotation and .env.bak history purge.

