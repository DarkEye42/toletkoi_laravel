# SDD ledger — plan: docs/superpowers/plans/2026-12-10-phase-05-payments.md
Spec: docs/superpowers/specs/2026-12-10-phase-05-payments-design.md (Approved)
Ruling: Execute inline on main without a separate worktree — all prior phases used main and the user has a standing directive to commit/push autonomously — cost if wrong: no isolated branch before push.
Ruling: WSL bash is unavailable, so plan scripts (sdd-workspace/task-start/task-done) cannot run; ledger and verification are maintained manually with PowerShell — cost if wrong: no automated brief extraction/task-done recording; plan text is read directly.

## Pre-flight shared interfaces
Task 1 → Tasks 2–7: PaymentTransaction constants/fillable/migrations and config keys; checked plan references consistent.
Task 2 → Tasks 3–6: GatewayManager/driver/initiation/result contracts; Task 3 says PaymentService full, later tasks extend it; no conflicts.
Task 3 → Tasks 4–7: PaymentService checkout/handleCallback/fulfil/markPaid/refund and CreditService purchase method; later tasks consume the same signatures; no conflicts.
Task 4 → Tasks 5–6: PlanEntitlementService and Subscription nullable ends_at; Task 5 promo entitlements deferred; no conflicts.
Task 5 → Task 6: ListingPromotion status/flags used by refund revocation; consistent.
Task 6 → Task 8: finance routes/nav and revenue metrics; consistent.

## Progress
Task 1: Ruling: listing_promotions starts_at/ends_at made nullable because MariaDB rejects NOT NULL TIMESTAMP without a default (Invalid default value for ends_at); application always supplies both on activation and scopes require ends_at > now() � cost if wrong: a malformed row could lack dates, but scopes exclude NULL ends_at.
Task 1: complete (commits a72b806..309929a, tests: php artisan test -> 239 passed / 719 assertions; targeted PaymentGatewayTest 3 passed)
Task 2: complete (commits 309929a..f999106, tests: php artisan test -> 244 passed / 729 assertions)
Task 3: complete (commits f999106..396eff0, tests: php artisan test -> 248 passed / 754 assertions); PaymentService/Pint kept PaymentGateway import for availableGateway return type
Task 4: complete (tests: php artisan test -> 257 passed / 791 assertions; SubscriptionCheckoutTest and PlanEntitlementTest green; Pint passed); added SubscriptionTransaction model because the schema existed but no Eloquent model did; free-plan activation creates a null-ends_at subscription, paid activation through FakeGateway callback cancels prior active plan
Task 5: complete (tests: php artisan test -> 264 passed / 834 assertions; PromotionCheckoutTest 7 passed / 43 assertions; Pint passed after formatting app/Models/Listing.php); added listing promotions relation, checkout/fulfilment, owner-only promote pages, promote action on active listings, and promotions:expire scheduled daily; fake callback used for paid activation, manual checkout covered by pending price test
Task 6: complete (tests: php artisan test -> 272 passed / 875 assertions; AdminFinanceTest 8 passed / 41 assertions; Pint passed); added admin finance dashboard with 7/30/90 filters and source/daily breakdown, manual mark-paid idempotent fulfilment, full/partial refunds with revenue adjustment and audit logs; promotion refunds cancel active promotion and clear only its flags (partial refund also revokes, per approved design); finance nav added
Task 7: complete (tests: php artisan test -> 275 passed / 887 assertions; CreditLedgerTest 2 passed / 8 assertions; PaymentHistoryTest 1 passed / 4 assertions; Pint passed); registration now creates auditable bonus transaction through addCredits type support, credits:backfill-ledger is idempotent for unledgered positive wallets, payment history eager loads payable and uses status label/badge helpers with receipt links; DashboardPagesTest aligned to PaymentTransaction::SUCCESS
Task 8: complete (final: php artisan test -> 275 passed / 887 assertions; Pint passed; migrate:fresh --seed green; smoke 5 packages / 9 plans / 0 generic; browser QA at 1440px covered admin finance, fake credit 49, fake subscription 99, fake boost promotion 49, manual credit 129 -> admin mark-paid, revenue total 326 with source split; only expected error was repeat-promotion 422; docs updated and phase 05 marked complete)
