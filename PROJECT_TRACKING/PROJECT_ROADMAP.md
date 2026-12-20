# ToLetKoi — Product & Engineering Roadmap

**Last Updated:** 2026-12-20

> **2026-12-20 update:** This document is the original product roadmap. Use `REMAINING_PHASES_ROADMAP.md` for the current execution gate and `PROJECT_STATUS.md` / `PROJECT_NEXT_TASK.md` for the latest completion and next-task state. Phases 01–05 are complete locally, KoiFind Job Feed is complete, and later phases remain gated.

| Phase | Scope | Status |
|---|---|---|
| **Phase 0** | Complete Codebase Audit & Architecture Stabilization | **IN PROGRESS (Completing)** |
| **Phase 1** | Property Rental MVP (Core Web Platform) | **NEXT / IN PROGRESS** |
| **Phase 2** | Live Payments (bKash/Nagad/SSLCommerz), Social Auth, Verification Enhancements | Planned |
| **Phase 3** | KoiFind AI Assisted Search & Rental Agreements | Planned |
| **Phase 4** | Property Management SaaS (Organizations, Buildings, Units, Rent Collection) | Planned |
| **Phase 5** | REST API v1 (Sanctum) + Flutter Mobile App | Planned |
| **Phase 6** | Separate Domains: Used Goods Marketplace & Job Portal (`job_listings`) | Planned |

## Phase 0 Exit Checklist
- [x] Full repository, DB (MariaDB 10.4.32 / 69 tables / 16 migrations), model, route, auth, security, performance, and test audit completed.
- [x] Baseline test suite verified (`120 passed / 321 assertions`) + Vite production build verified.
- [x] Phase 0 audit deliverables written (`PROJECT_CODEBASE_AUDIT.md`, `.json`, `FEATURE_MATRIX`, `SECURITY_AUDIT`, `DEPLOYMENT_GUIDE`, `ROADMAP`).
- [ ] Apply critical Phase 0 security & stability fixes (`SEC-001` through `SEC-007`, `RoleChangeLog`, `user_roles` sync, `setting()` cache, `CreditService` counters, SQLite radius sort).

## Phase 1 Property Rental MVP Milestones
1. **Auth & Role Transitions:** Complete email verification flow (`verification.notice`/`verify`/`send`) and Tenant -> Landlord role-switching workflow with `RoleChangeLog` audit trail.
2. **Listing Creation & Media Polish:** Feature checkboxes in create/edit, Leaflet + `BARIKOI_CONFIG` in dashboard layout, `available_from` formatting, owner listing preview route (`/dashboard/listings/{listing}`), clean action buttons, aligned features display on `listings/show.blade.php`.
3. **Public Search & Barikoi Integration:** Map top category chips (`type=family|bachelor|office|sublet|hostel|shop`), `property_id`, `loc`, and feature filters in `SearchService` + `SearchRequest` + `search/index.blade.php`; eliminate N+1 query in `card.blade.php`.
4. **Admin Settings & Category Management:** Admin UI/controllers/routes for `site_settings` (configurable listing duration, unlock cost, max images, launch geography, site info, SEO) and `property_types` / `property_subtypes` management.
5. **Notifications & Safe Monetization Guards:** Add `'database'` channel to Phase 1 notifications + dashboard notification bell/list; guard mock credit/subscription purchase endpoints cleanly until Phase 2 payment gateways are configured.
6. **Comprehensive Phase 1 Automated Tests & Verification:** Add feature/unit tests covering every Phase 0/1 fix and §36 requirement, run `php artisan test` + `npm run build`, and synchronize all `PROJECT_TRACKING/` files.


## 2026-12-20 - KoiFind implementation status

- KoiFind Job Feed is implemented end-to-end: public /jobs, authenticated application/candidate flow, dashboard owner actions, bounty checkout/contact gating, and permission-gated admin controls.
- Migration: 2026_12_20_000001_add_koifind_job_feed_workflow_tables.php adds bounty fields to koifind_requests and creates koifind_applications.
- Verification: **442 tests passed / 1900 assertions**; `vendor\bin\pint --test` passes.
- Deferred: hunter payout/escrow ledger; secret rotation and .env.bak history purge.

