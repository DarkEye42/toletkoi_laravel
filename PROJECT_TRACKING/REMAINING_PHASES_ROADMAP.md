# ToLetKoi — Remaining Phases Roadmap (step-by-step development plan)

> Status at creation: Phases 01–05 complete locally (see `AUDIT_AND_COMPLETION_NOTES.md`).
> These phases are **future work** — do not start until explicitly scheduled.
>
> **Execution gate (enforced 2026-12-20):** Phase 07 must not start until every Phase 06 exit criterion below is met and verified. Phase 08 and Phase 09 follow the same rule — complete the previous phase first.

---

## Phase 06 — Trust, AI, KoiFind & Rental Workflow

1. **KoiFind stabilization (first)** — completed 2026-12-20
   - Done: `KoifindRequest` / `KoifindCandidate` / `KoifindShortlist` aligned with the canonical `koifind_*` schema (`criteria` JSON, enum statuses, `budget_min/max`, `preferred_area`, `preferred_date`, `notes`; candidates with `description/price/address/lat/lng/images/status`; shortlists with `name/notes`).
   - Done: `KoiFindController`, `KoiFindRequest`, and dashboard index/show views updated; ownership enforced (403); conditional `budget_max >= budget_min` validation; schema guard (`Schema::hasTable`).
   - Done: `tests/Feature/KoiFindTest.php` (9 tests, 40 assertions) covers create, validation, index scoping, show/IDOR, candidate rendering, scopes, and shortlists.
   - Completed for Job Feed: hunter assignment/application handling, candidate submission UI/API, and status-transition workflow (`pending → assigned → in_progress → completed/cancelled`).
   - Remaining for assisted-search scope: separate customer shortlist approval UX, 7-day SLA/refunds, and payout ledger.
2. **Order Home / assisted search hardening**
   - Agent assignment queue, candidate submission, customer shortlist approval.
   - 7-day SLA tracking, SMS updates (reuse `PhoneVerificationService` patterns / SMS drivers).
   - Refund flow if no suitable property found in 7 days.
3. **Physical verification workflow**
   - Agent visit scheduling, visit report (room condition, ventilation, gas, water), photos.
   - `physical` tier completion tied to visit report + admin approval.
4. **Funnel completion**
   - Instrument dormant stages `visit` (scheduled visit attended) and `rental` (agreement signed).
   - Agent earnings/payout ledger for fulfilled KoiFind jobs (Job Feed “500 BDT/job”).
5. **Rental applications & agreements**
   - Tenant application flow, landlord review, agreement generation/signing records.
   - Verification prerequisites (paid tiers + self-declaration) enforced where required.

### Phase 06 exit criteria (blocking gate for Phase 07)

- [x] KoiFind models/controller/views aligned to `koifind_*` schema with feature tests (`tests/Feature/KoiFindTest.php`).
- [x] Agent assignment, hunter candidate submission, bounty/contact gating, and status-transition workflow (`KoiFindTest` + `JobFeedTest`).
- [ ] Customer shortlist approval UX and 7-day SLA/refunds.
- [ ] Physical verification workflow (visit scheduling, report, photos, admin approval).
- [ ] Funnel stages `visit` and `rental` instrumented and tested.
- [ ] Rental application + agreement flow with authorization tests.
- [ ] Agent earnings/payout ledger for fulfilled KoiFind jobs.
- [ ] Every new optional-module query guarded with `Schema::hasTable` (homepage, careers, admin modules).
- [ ] Full test suite green and touched files Pint-clean.

**Do not begin Phase 07 until all boxes above are checked.** Update this section when each criterion lands.

## Phase 07 — Property Management SaaS (BLOCKED until Phase 06 exit criteria pass)

1. Organizations/buildings/units/tenants management UI (schema/demo data exist).
2. Rent collection: schedules, payments, receipts, due reminders (SMS/email).
3. Maintenance request workflow (create → assign → resolve) for landlords/tenants.
4. Billing: invoices (PDF), subscription dunning/failed-payment retry.
5. Owner/agent portfolio analytics and payouts.

## Phase 08 — Mobile App

1. Flutter/Dart app (Android first): search, listing detail, favorites, messaging.
2. Deep links to web checkout/verification; push notifications.
3. App-store release process, screenshots, privacy policy URL.

## Phase 09 — QA, Security & Deployment

1. Live SSLCommerz credentials + verified callback round-trip (currently fake/manual/config-gated). Production stays force-disabled until `SSLCOMMERZ_VERIFIED=true` and `SSLCOMMERZ_SANDBOX=false`.
2. Social login (requires `laravel/socialite` + provider credentials).
3. Production hardening: CSP, rate-limit tuning, backups, monitoring/error tracking.
4. Performance: trim FontAwesome icon fonts, image CDN/srcset strategy, caching (config/route/view + HTTP cache).
5. Accessibility pass (ARIA/focus states), full browser QA at mobile + desktop widths.

## Carry-overs / known small gaps

- Rotate secrets from the historically committed `.env.bak` (deleted from tree; still in old git history `2d33fc4`, `e995816`, `37d2e8a`). Tooling and runbook are ready in `scripts/audit-git-secrets.ps1` and `PROJECT_TRACKING/SECRET_ROTATION.md`; owner must rotate `APP_KEY`/`BARIKOI_API_KEY` and purge history.
- Curated commit/push of Phase 05 remainder + audit fixes — prior work committed in `37d2e8a`; the 2026-12-20 fixes are committed in curated batches.
- Admin category/property-type CRUD; top-nav category chip mapping (`family`, `bachelor`, `office`, `sublet`, `hostel`).
- Owner listing preview page.
- Listing feature filters UI (DB flags exist; search exposure incomplete).
- Organization management UI (Phase 07).
- Full-repo Pint clean-up pass.


## 2026-12-20 - KoiFind implementation status

- KoiFind Job Feed is implemented end-to-end: public /jobs, authenticated application/candidate flow, dashboard owner actions, bounty checkout/contact gating, and permission-gated admin controls.
- Migration: 2026_12_20_000001_add_koifind_job_feed_workflow_tables.php adds bounty fields to koifind_requests and creates koifind_applications.
- Verification: **442 tests passed / 1900 assertions**; `vendor\bin\pint --test` passes.
- Deferred: hunter payout/escrow ledger; secret rotation and .env.bak history purge.

