# Phase 05 — Payments, Credits, Subscriptions & Promotions

**Date:** 2026-12-10
**Status:** Approved
**Scope decision:** Payments + products + financials. Growth (referrals, promo codes, campaigns, UTM/funnel) and paid verification are deferred.

## Intent

Turn the existing credit/subscription placeholders into a working commercial engine:

- Users can buy credit packages and see the credits land exactly once.
- Users can subscribe to tenant or owner plans (monthly/yearly where offered).
- Owners can pay to promote published listings.
- Every payment is auditable, idempotent, and produces a revenue record.
- Admins can confirm manual payments, issue refunds, and view a financial dashboard.

Real gateways cannot be live-tested in this environment (no credentials, no public HTTPS callback), so the first pass ships a gateway abstraction, a manual gateway, and a local test gateway. SSLCommerz is implemented behind config and stays disabled until credentials exist.

## Goals

- Gateway abstraction with server-side initiation, callback verification and idempotent fulfilment.
- Credit package flow, exact Phase 05 seed prices, registration bonus written to the credit ledger.
- Tenant/owner subscription plans with monthly/yearly cycles, checkout, activation and cancellation.
- Core plan entitlements enforced: monthly contact-unlock allowance, listing count and images per listing.
- Listing boost/featured/premium promotions with server-side pricing and duration.
- Revenue ledger separated from payment and credit ledgers.
- Admin financial dashboard: gross payment volume, gateway fees, refunds, net revenue, revenue by source, 30-day trend, transaction list.
- Admin manual confirmation and refund controls.
- Tests for allowed/denied access, duplicate callbacks, fulfilment once, revenue once, and admin controls.

## Non-goals (deferred)

- Live SSLCommerz/bKash/Nagad credentials and production callback verification testing.
- Auto-recurring renewal/rebilling and subscription dunning.
- Credit expiry/lots and refund clawback of spent credits.
- Referral codes/rewards, promo codes, campaign attribution, UTM/funnel analytics.
- Paid verification pricing and KoiFind/agreement/rent/service revenue.
- Paid ranking changes that alter search relevance; promotions control badges/featured scopes only.
- Refund gateway automation; refunds are recorded by admin manually.

## Approaches considered

1. **Service + gateway drivers (selected).** `PaymentService` owns checkout, callback and fulfilment; `PaymentGateway` contract has manual, fake and SSLCommerz drivers. Payment, revenue and credit ledgers stay separate. Idempotency is enforced by a transaction row lock plus terminal-status guard.
2. **Controller-centric gateway switch.** Faster initially, but scatters financial rules across controllers, makes duplicate callbacks and revenue accounting error-prone, and contradicts the master rule that business logic must not be gateway-specific. Rejected.
3. **Third-party payment package.** No suitable SSLCommerz/bKash package is installed; adding one increases dependency/security surface and still needs the same fulfilment/idempotency layer. Rejected.

## Architecture

### Payment flow

1. Checkout request validates ownership, product active state, gateway availability and server-side price. The client never supplies amount, credits, duration or status.
2. `PaymentService::checkout()` creates a `PaymentTransaction` (`CREATED` → `PENDING`/`PROCESSING`) with a unique order id, payable reference and metadata.
3. Gateway driver returns either a redirect URL, a manual-instructions response, or a fake callback URL.
4. Callback/IPN goes through `PaymentCallbackController` → `PaymentService::handleCallback()`.
5. Callback verification happens inside the driver. `handleCallback()` locks the payment row, maps the gateway status, and records the terminal state.
6. On first `SUCCESS`, `fulfil()` runs inside the same DB transaction:
   - `CREDIT` → wallet credit + credit transaction (`purchase`, `total_purchased`).
   - `SUBSCRIPTION` → cancel previous active subscription, create new active subscription + subscription transaction.
   - `PROMOTION` → create `ListingPromotion`, set listing flags/dates.
7. `recordRevenue()` inserts one `RevenueEntry` per successful payment, computing gateway fee from config.
8. Duplicate `SUCCESS` callbacks return the same result without repeating fulfilment or revenue.

### Status model

`PaymentTransaction` constants: `CREATED`, `PENDING`, `PROCESSING`, `SUCCESS`, `FAILED`, `CANCELLED`, `REFUNDED`, `PARTIALLY_REFUNDED`.
Existing `status` is a string column, so no enum migration is needed. Views map these to badges.

### Data changes

1. Extend `payment_transactions`: `payable_type`, `payable_id`, `payment_method`, `gateway_fee`, `net_amount`, `refunded_amount`, `paid_at`, `metadata`, `failure_reason`, indexes on `payable`, `gateway_transaction_id`.
2. New `revenue_entries`: `payment_transaction_id` (unique), `user_id`, `source`, `gross_amount`, `gateway_fee`, `refund_amount`, `net_amount`, `currency`, `recognized_at`, `metadata`, timestamps.
3. New `listing_promotions`: `listing_id`, `user_id`, `payment_transaction_id` (unique nullable), `type` (`boost`, `featured`, `premium`), `price`, `starts_at`, `ends_at`, `status`, `metadata`.
4. Add `audience` (`tenant`, `owner`) to `subscription_plans`.
5. Seeders: exact credit packages; tenant/owner subscription plans; promotion prices live in `config/promotions.php`.
6. Entitlements read the active subscription plan (`max_listings`, `max_images_per_listing`, `features.contact_unlocks_per_month`); free/default limits apply when no paid subscription is active.

### Products

- **Credits:** Starter 50/৳49, Standard 150/৳129, Plus 400/৳299, Pro 1,000/৳649, Business 3,000/৳1,499. Unlock cost remains 5. Registration bonus of 50 credits is written as a `bonus` ledger entry.
- **Subscriptions:** tenant Free/Basic 99/999/Pro 199/1999/Pro+ 399/3999; owner Free/Plus 299/Pro 799/Property Manager 1999/Enterprise 4999. Owner plans are monthly; tenant plans support monthly/yearly.
- **Plan benefits (enforced):** monthly contact unlocks: tenant Free 5, Basic 15, Pro 50, Pro+ 200; owner Free 5, Plus 20, Pro 50, Property Manager 200, Enterprise 500. Listing limits: owner Free 2, Plus 10, Pro 50, Property Manager 200, Enterprise unlimited. Images per listing: tenant and owner plans use the existing `max_images_per_listing` field. The displayed contact-unlock allowance is enforced by `CreditService::hasSubscriptionAllowance()`; listing count is enforced on create; image count on upload. Featured/promoted inclusion is deferred.
- **Promotions:** boost 3/7/14/30 days at 49/99/169/299; featured 7/14/30 at 149/249/449; premium 7/14/30 at 299/499/799. Boost sets `is_promoted`; featured sets `is_featured`; premium sets both. Search ordering remains relevance-first; promotions drive badges/featured scopes.
- **Free plans:** activate immediately without a gateway transaction.

### Gateways

- `manual`: creates a pending manual payment with order instructions; admin marks it paid.
- `fake`: local/testing only; generates a signed callback URL that completes the payment. Not available in production.
- `sslcommerz`: driver built against sandbox/live config (`SSLCOMMERZ_STORE_ID`, `SSLCOMMERZ_STORE_PASSWORD`, `SSLCOMMERZ_SANDBOX`); unavailable until configured.
- `GatewayManager` resolves drivers; `PaymentService` never checks a gateway name for business rules.

### Admin

- `/admin/finance`: 7/30/90-day filter, GPM, gateway fees, refunds, net revenue, revenue by source, daily trend, recent payments.
- Manual “Mark paid” action on pending manual payments.
- Refund action records `REFUNDED` or `PARTIALLY_REFUNDED`, updates `refunded_amount`, and adjusts the revenue entry. No credit clawback.
- Admin payment actions are permission-protected and logged.

### Routes

- Dashboard: credit checkout, subscription checkout, listing promote page/checkout, payment status page.
- Public callbacks: `GET|POST /payments/callback/{gateway}` (CSRF-exempt POST; signature verified in driver).
- Admin: finance dashboard, mark-paid, refund.

### Security

- Server-side prices, durations, eligibility and order ids.
- Callback signature/secret verification; fake callbacks use signed URLs.
- `lockForUpdate` + terminal-status guard for idempotency.
- Callback throttling; no secret or raw credential logging.
- Ownership checks for promotions and payment status pages; admin middleware/permission for finance actions.

## Verification plan

- TDD feature tests:
  - manual/fake gateway availability and unauthorized/invalid callback rejection;
  - credit checkout → callback adds credits once; duplicate callback is a no-op; ledger/totals correct;
  - subscription checkout → activation once, previous subscription cancelled, duplicate no-op; free plan immediate; cancel;
  - promotion checkout → owner only, published listing only, server-side price, activation once, duplicate no-op;
  - failed/cancelled callbacks never fulfil;
  - admin finance totals, mark-paid fulfilment, refund accounting, non-admin 403;
  - plan entitlements: unlock allowance, listing count, image count;
  - registration bonus ledger entry and wallet backfill.
- Full suite must stay green; Pint clean.
- Browser QA: credits checkout/manual instructions, subscription plans/checkout, promote listing, payment status, admin finance.
- Update PROJECT_TRACKING docs with final counts and actual verification evidence.

## Rollout

- Default gateway: `manual`; `PAYMENT_FAKE_GATEWAY=true` only in local/testing.
- SSLCommerz remains selectable only when configured.
- All new tables are additive migrations; existing payment rows remain readable via status mapping.
- Decision recorded in PROJECT_DECISIONS (new DEC for Phase 05 payment architecture).

## Settled builder calls

- **One active subscription per user.** The plan list is filtered by audience (tenant vs owner perspective), but buying any plan replaces the current active subscription immediately; the new term starts now and there is no proration.
- **One active promotion per listing.** Checkout is rejected while a promotion is active. A refund of an active promotion revokes it and clears the promotion flags.
- **Entitlements are enforced** from the active plan: monthly contact unlocks, listing count on create, image count on upload. Free/default plan values apply when no paid plan is active.
- **Existing wallet balances are backfilled** with a one-time `bonus` ledger entry when a wallet has a positive balance and no transactions, so balances reconcile with the ledger.
- **Gateway fee defaults:** SSLCommerz 2.5% + ৳0 (config), manual 0%, fake 0%; editable via config/env only in this pass.
- **Subscription annual cycles** are one-time 365-day purchases; auto-renewal is deferred.
- **Manual refunds do not reverse credits or subscriptions.** Promotions are the exception and are revoked when active.
- **Promotion audit:** the `listing_promotions` row is the activation/audit record; existing listing flags drive display.

