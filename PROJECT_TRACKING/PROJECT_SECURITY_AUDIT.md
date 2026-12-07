# ToLetKoi — Security Audit Report (Phase 0)

**Audit Date:** 2026-12-08
**Scope:** Full source audit across routes, controllers, models, middleware, views, storage, and configuration.

---

## Summary of Findings

| ID | Severity | Area | Status | Summary |
|---|---|---|---|---|
| `SEC-001` | **CRITICAL** | Contact Unlock Paywall / API | **Open (Fix in Phase 0)** | `GET /api/search` & `/api/search/ajax` serialize raw `Listing` & `User` models exposing `contact_phone`, `contact_email`, `contact_name`, and `user.email` publicly. |
| `SEC-002` | **HIGH** | Secrets / Third-Party API | **Open (Fix in Phase 0)** | `BARIKOI_API_KEY` exposed in `window.BARIKOI_CONFIG` and `GET /api/maps/config` despite raster tiles being disabled and proxy routes handling API calls server-side. |
| `SEC-003` | **HIGH** | XSS (Stored) | **Open (Fix in Phase 0)** | Unescaped `listing.title`, `listing.address`, `property_type_name` interpolated into HTML strings in Leaflet `.bindPopup()` (`listings/show.blade.php`, `search/map.blade.php`) and `card.innerHTML` (`search/map.blade.php`). |
| `SEC-004` | **HIGH** | Auth / Email Verification | **Open (Fix in Phase 0)** | `verified` middleware active on `/dashboard/*` and contact unlock, but `verification.notice` route does not exist — newly registered users hit HTTP 500 on redirect to `/dashboard/profile`. |
| `SEC-005` | **HIGH** | Monetization / Payments | **Open (Fix in Phase 0)** | `CreditController::purchase()` and `SubscriptionController::subscribe()` grant credits/subscriptions without payment gateway verification (plus broken route parameters). |
| `SEC-006` | **MEDIUM** | PII / Data Protection | **Open (Fix in Phase 0)** | `user_profiles.nid_number` is stored in plaintext instead of encrypted at rest. |
| `SEC-007` | **MEDIUM** | Production Dependencies / Config | **Open** | `barryvdh/laravel-debugbar` is in `require` (not `require-dev`); `composer.lock` is out of sync; `trustProxies(at: '*')` accepts forwarded headers from any client unless scoped behind a trusted proxy. |
| `SEC-008` | **MEDIUM** | Authorization Consistency | **Open** | `ListingManageController` duplicates inline ownership checks instead of `ListingPolicy`; `AdminUserController` reads `user_roles` while `RegisterController`/seeders only write `model_has_roles`. |
| `SEC-009` | **LOW** | Password Reset Validation | **Open** | `ResetPasswordController` uses `min:8` rather than `Password::defaults()` and should ensure `Session::flush()` / token invalidation conventions are consistent. |

---

## Detailed Controls Verification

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
- `.env` is gitignored and not exposed in `PROJECT_TRACKING/`.
- **Gap (`SEC-002`):** `BARIKOI_API_KEY` is currently serialized into every Blade HTML response via `window.BARIKOI_CONFIG` and `GET /api/maps/config`.
- **Gap (`SEC-007`):** `barryvdh/laravel-debugbar` should be in `require-dev` so `composer install --no-dev` excludes it in production.
