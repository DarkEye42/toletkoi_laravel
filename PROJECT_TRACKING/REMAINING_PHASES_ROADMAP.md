# ToLetKoi — Remaining Phases Roadmap (step-by-step development plan)

> Status at creation: Phases 01–05 complete locally (see `AUDIT_AND_COMPLETION_NOTES.md`).
> These phases are **future work** — do not start until explicitly scheduled.

---

## Phase 06 — Trust, AI, KoiFind & Rental Workflow

1. **KoiFind stabilization (first)**
   - Align `KoifindRequest` / `KoifindCandidate` / `KoifindShortlist` models with the real `koifind_*` migration schema (or migrate schema to models — decide one canonical shape).
   - Fix `KoiFindController` fields/status values to match schema.
   - Add feature tests: create request → agent submits candidate → shortlist → status transitions.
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

## Phase 07 — Property Management SaaS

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

1. Live SSLCommerz credentials + verified callback round-trip (currently fake/manual/config-gated).
2. Social login (requires `laravel/socialite` + provider credentials).
3. Production hardening: CSP, rate-limit tuning, backups, monitoring/error tracking.
4. Performance: trim FontAwesome icon fonts, image CDN/srcset strategy, caching (config/route/view + HTTP cache).
5. Accessibility pass (ARIA/focus states), full browser QA at mobile + desktop widths.

## Carry-overs / known small gaps

- Rotate secrets from the historically committed `.env.bak` (deleted from tree; still in old git history).
- Curated commit/push of Phase 05 remainder + audit fixes (tree mixes concurrent styling work).
- Admin category/property-type CRUD; top-nav category chip mapping (`family`, `bachelor`, `office`, `sublet`, `hostel`).
- Owner listing preview page.
- Listing feature filters UI (DB flags exist; search exposure incomplete).
- Organization management UI (Phase 07).
- Full-repo Pint clean-up pass.
