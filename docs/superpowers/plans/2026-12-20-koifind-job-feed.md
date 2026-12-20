# KoiFind Job Feed Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:test-driven-development for every code task: write the failing test, run it and confirm the expected failure, implement the minimal code, rerun until green. Use superpowers:verification-before-completion before claiming done. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Implement the approved KoiFind Job Feed design (spec: `docs/superpowers/specs/2026-12-20-koifind-job-feed-design.md`, Rev 3): public `/jobs` index, auth-gated `/jobs/{slug}/{id}` detail, applications with completion date and negotiable bounty offers, auto-cancel on overdue completion, bounty payment + owner-contact gating, contact-via-hunter messaging, three dashboard pages, and full admin controls.

**Architecture:** New `koifind_applications` table + bounty/payment columns on `koifind_requests`; shared `KoifindWorkflowService` enforcing application/assignment invariants; `JobFeedController` for public/detail/apply/candidate actions; `User\KoiFindController` + `User\KoiFindApplicationController` + `User\KoiFindBountyController` for dashboard; `AdminKoiFindController` mutation methods; bounty type added to `PaymentService`/`PaymentTransaction`/`RevenueEntry`; `ListingController` + `ConversationController` contact gate; scheduled `koifind:auto-cancel-overdue` command.

**Tech Stack:** Laravel 12, PHP 8.2+, SQLite tests, PHPUnit, Blade + Tailwind 4 + Alpine, existing payment gateway spine (`GatewayManager`, `PaymentService`, `HandlesPaymentInitiation`, `FakeGateway` in tests).

**Conventions:** No code comments unless required. Follow neighboring controller/view/test style. Run `php artisan test --filter=...` for targeted runs; `php artisan test` for full suite; `vendor\bin\pint` on changed PHP files. Commit after each green task (no push).

**Existing baseline:** `KoiFindTest` 15 passed; full suite 390 passed. `routes/console.php` uses Laravel 12 `Schedule::command(...)`. `CreatesDashboardFixtures` has `verifiedUser()`, `makeAdmin()`, `makeAdminWithPermission()`, `publishedListing()`; `makeAdmin()` without permission has no permissions — use `makeAdminWithPermission('manage koifind requests')` / `'assign agents'` for mutation tests. Permissions already seeded in `RoleSeeder` lines 67–68.

---

## File Structure

**Create:**
- `database/migrations/2026_12_20_000001_add_koifind_job_feed_workflow_tables.php`
- `app/Models/KoifindApplication.php`
- `app/Services/KoifindWorkflowService.php`
- `app/Console/Commands/AutoCancelOverdueKoifindRequests.php`
- `app/Http/Controllers/JobFeedController.php`
- `app/Http/Controllers/User/KoiFindApplicationController.php`
- `app/Http/Controllers/User/KoiFindBountyController.php`
- `resources/views/jobs/index.blade.php`
- `resources/views/jobs/show.blade.php`
- `resources/views/components/jobs/card.blade.php`
- `resources/views/dashboard/koifind/create.blade.php`
- `resources/views/dashboard/koifind/posts.blade.php`
- `resources/views/dashboard/koifind/offers.blade.php`
- `tests/Feature/JobFeedTest.php`

**Modify:**
- `app/Models/KoifindRequest.php`, `app/Models/User.php`, `app/Models/PaymentTransaction.php`, `app/Models/RevenueEntry.php`
- `app/Http/Requests/KoiFindRequest.php`
- `app/Http/Controllers/User/KoiFindController.php`, `app/Http/Controllers/Admin/AdminKoiFindController.php`
- `app/Http/Controllers/HomeController.php`, `app/Http/Controllers/ListingController.php`, `app/Http/Controllers/User/ConversationController.php`
- `app/Services/PaymentService.php`
- `routes/web.php`, `routes/console.php`
- `resources/views/home.blade.php`, `resources/views/layouts/dashboard.blade.php`, `resources/views/layouts/admin.blade.php`, `resources/views/dashboard/index.blade.php`, `resources/views/dashboard/koifind/index.blade.php`, `resources/views/dashboard/koifind/show.blade.php`, `resources/views/dashboard/messages/show.blade.php` (only if nullable-listing breaks), `resources/views/listings/show.blade.php`, `resources/views/admin/koifind/index.blade.php`, `resources/views/admin/koifind/show.blade.php`
- `tests/Feature/KoiFindTest.php`
- `project_info.md`, `PROJECT_TRACKING/*`, `AI_PHASES/*` (final task)

---

## Task 1: Schema + models

**Files:** create migration + `app/Models/KoifindApplication.php`; modify `KoifindRequest.php`, `User.php`, `PaymentTransaction.php`, `RevenueEntry.php`; test in new `tests/Feature/JobFeedTest.php`.

- [ ] **1.1 Write failing model/schema tests** in `JobFeedTest` (use `RefreshDatabase`; check `KoiFindTest` for base setup):
  - `test_koifind_request_supports_bounty_application_fields_and_job_url`: create request with `bounty => 1500, bounty_negotiable => false`; assert casts (`bounty` decimal string `'1500.00'`, `bounty_negotiable` bool), `$request->slug` equals `Str::slug($request->title)`, `getUrl()` equals `route('jobs.show', ['slug' => $request->slug, 'koifindRequest' => $request->id])`; create `KoifindApplication` for it; assert `applications` relation count 1 and `status === 'pending'`, `completion_date` is date cast.
  - `test_koifind_request_title_falls_back_to_bedrooms_and_type`: request with `criteria => ['bedrooms' => 3, 'listing_type' => 'family']` and no title; assert title `'3 Room For Family'`; empty title falls back; no criteria → `'KoiFind Request'`; explicit title wins.
  - `test_koifind_request_bounty_negotiable_defaults_to_false`: create without flag; assert false.
  - `test_application_status_scopes_and_unique_user_per_request`: two apps pending/accepted; scopes return expected; duplicate `[request_id,user_id]` throws `QueryException`.
- [ ] **1.2 Run** `php artisan test --filter=JobFeedTest` → confirm failures (missing columns/table/model).
- [ ] **1.3 Create migration** `2026_12_20_000001_add_koifind_job_feed_workflow_tables.php`:
  - `Schema::hasTable` guards for `koifind_requests`/`payment_transactions`/`users` as needed.
  - `koifind_requests`: add `bounty` decimal(12,2) nullable after `budget_max`; `bounty_negotiable` boolean default false after `bounty`; `bounty_paid_at` timestamp nullable; `paid_bounty_amount` decimal(12,2) nullable; `bounty_payment_id` unsignedBigInteger nullable + FK `payment_transactions.id` nullOnDelete; `cancelled_at` timestamp nullable.
  - `koifind_applications`: id; `koifind_request_id` FK cascade; `user_id` FK cascade; `message` text nullable; `offered_bounty` decimal(12,2) nullable; `completion_date` date; `status` string(20) default `'pending'`; timestamps; unique `['koifind_request_id','user_id']`; index `['koifind_request_id','status']`.
  - `down()`: drop `koifind_applications`; drop FK + columns on `koifind_requests` (check `Schema::hasColumn`/`hasTable`).
- [ ] **1.4 Implement models:**
  - `KoifindApplication`: `STATUS_PENDING/ACCEPTED/REJECTED`, `STATUSES`; fillable; casts; scopes `pending/accepted/rejected`; `koifindRequest()`, `user()`.
  - `KoifindRequest`: add fields to fillable/casts; `applications()`; `getSlugAttribute()`; `getUrl()`; keep/implement title fallback exactly per spec; keep existing `candidates()`, `shortlists()`, `user()`, `agent()`.
  - `User`: `koifindApplications()`.
  - `PaymentTransaction::TYPE_BOUNTY = 'bounty'`; `RevenueEntry::BOUNTY = 'bounty'`; verify `PaymentTransaction` fillable/casts accept payable/metadata fields.
- [ ] **1.5 Run** `php artisan test --filter=JobFeedTest` → green. Run `vendor\bin\pint` on touched PHP files. Commit `feat(koifind): add applications and bounty schema`.

## Task 2: Workflow service, overdue command, schedule

**Files:** create `app/Services/KoifindWorkflowService.php`, `app/Console/Commands/AutoCancelOverdueKoifindRequests.php`; modify `routes/console.php`; tests appended to `JobFeedTest`.

- [ ] **2.1 Write failing tests** (`RefreshDatabase`, helper `makeRequest(User $owner, array $overrides = [])` + `makeApplication(...)`):
  - accept: two pending apps → accept first → request `assigned`, `agent_id` = applicant, `assigned_at` not null, first `accepted`, second `rejected`; second accept attempt rejected/throws (assert no second accepted).
  - negotiable accept: request `bounty_negotiable=true, bounty=null`; app `offered_bounty=2500` → request `bounty='2500.00'`; fixed request accept does not change bounty.
  - reject: pending → rejected; accepted app cannot be rejected directly (throws/returns unchanged) — assert state.
  - assign: admin assigns pending applicant via `assignAgent($request, $agent, $app)` → accepted, other pending rejected; reassign to another agent → previous accepted rejected, new agent's app accepted, `agent_id` updated; assignment with mismatched app throws `ValidationException`; inactive (`completed`/`cancelled`) throws; owner cannot be agent.
  - cancel: pending + accepted app → `cancelled`, `cancelled_at` set, accepted app and agent retained, pending apps rejected.
  - complete: assigned → `completed`, `completed_at` set, pending rejected.
  - updateStatus: assigned→pending clears agent/assigned_at/completed_at/cancelled_at and accepted app → pending; pending→assigned requires agent (throws `ValidationException`); assigned→completed/cancelled sets timestamps; cancelled→in_progress allowed with agent and rejects pending.
  - addCandidate: assigned request → candidate created `pending`, request moves to `in_progress`; second candidate keeps `in_progress`.
  - autoCancelOverdue: assigned request with accepted app `completion_date = yesterday` → cancelled; in_progress same; assigned with completion today/tomorrow untouched; completed untouched; pending untouched; returns cancelled count.
  - command test: `$this->artisan('koifind:auto-cancel-overdue')->assertSuccessful()` cancels overdue request.
  - `restrictedRequestForListing`: owner seeker with candidate listing, different agent, `bounty_paid_at` null, status assigned/in_progress/completed → returns request; after `bounty_paid_at` set → null; viewer = agent → null; viewer unrelated → null; pending request → null.
- [ ] **2.2 Run** tests → fail.
- [ ] **2.3 Implement `KoifindWorkflowService`** per spec Section 4. Wrap mutations in `DB::transaction`. Throw `ValidationException::withMessages([...])` for invalid state/ownership so controllers can surface 422/redirect errors; controllers may also pre-check for 403. Enforce invariants:
  - accept only pending app belonging to request; request status must be `pending` (or if already assigned? owner accept only pending; admin assign handles reassignment).
  - `assignAgent`: validate agent not owner; request status in `pending/assigned/in_progress`; app (if given) belongs to request + agent + pending; reject accepted apps not belonging to new agent; accept chosen or agent's pending app; reject remaining pending; update `agent_id`, `assigned_at = now()`, `status = 'assigned'`; if negotiable and accepted app has `offered_bounty !== null`, set `bounty = offered_bounty`.
  - `cancel`/`complete`/`updateStatus` as spec; resetting to pending moves accepted app back to pending; `assigned`/`in_progress` require `agent_id`; when moving to assigned/in_progress, accept that agent's pending app if any and reject other pending.
  - `addCandidate`: fillable `description, price, address, listing_id`, `status = 'pending'`; move `assigned` → `in_progress`.
  - `autoCancelOverdue`: `whereIn('status',['assigned','in_progress'])->whereHas('applications', fn($q)=>$q->where('status','accepted')->whereDate('completion_date','<',today()))`; cancel each; return count.
  - `restrictedRequestForListing` query per spec.
- [ ] **2.4 Implement command** `koifind:auto-cancel-overdue` (Laravel 12 `Command` with `$signature`/`$description`, `handle(KoifindWorkflowService $workflow): int`, output `Cancelled {n} overdue KoiFind request(s).`). Add to `routes/console.php`: `Schedule::command('koifind:auto-cancel-overdue')->dailyAt('00:10');` following existing pattern.
- [ ] **2.5 Run** `php artisan test --filter=JobFeedTest` → green; Pint; commit `feat(koifind): add workflow service and overdue auto-cancel`.

## Task 3: Dashboard create/posts/offers pages + sidebar

**Files:** modify `app/Http/Requests/KoiFindRequest.php`, `app/Http/Controllers/User/KoiFindController.php`, `routes/web.php`, `resources/views/layouts/dashboard.blade.php`, `resources/views/dashboard/koifind/index.blade.php`, `resources/views/dashboard/index.blade.php`; create `resources/views/dashboard/koifind/create.blade.php`, `posts.blade.php`, `offers.blade.php`; tests in `KoiFindTest`.

- [ ] **3.1 Write failing tests** in `KoiFindTest` (update existing store tests' payloads to include `bounty_negotiable`/`bounty`):
  - store fixed: valid with `bounty_negotiable => '0', bounty => 1500` → request created with bounty `1500.00`, `bounty_negotiable` false; redirects `dashboard.koifind.show`.
  - store negotiable: `bounty_negotiable => '1', bounty => ''` → created with `bounty` null, negotiable true.
  - validation: fixed without bounty fails `bounty`; fixed bounty 500 fails `bounty`; fixed bounty 1000001 fails; negotiable with bounty 500 succeeds and stores null; invalid `bounty_negotiable` fails.
  - index redirect: `GET route('dashboard.koifind.index')` → redirect `dashboard.koifind.posts` (update old test that expected view).
  - create page: `GET route('dashboard.koifind.create')` shows form/heading Post Request, inputs `bounty_negotiable`, `bounty`; redirects guest.
  - posts page: shows only own requests with title/status/bounty, applications count, candidate count; `?status=pending` filters.
  - offers page: shows applications on own requests (hunter name, offered bounty, completion date, status); hides applications on other users' requests; `?status=pending` filters.
  - sidebar: dashboard HTML contains `route('dashboard.koifind.create')`, `route('dashboard.koifind.posts')`, `route('dashboard.koifind.offers')` and labels Post Request, My Posts, Manage Offers.
  - `dashboard/index.blade.php` quick action links `dashboard.koifind.create`.
- [ ] **3.2 Run** `php artisan test --filter=KoiFindTest` → confirm failures.
- [ ] **3.3 Update `KoiFindRequest` form request** per spec Section 5 (read current file first; keep existing rules/messages; add bounty rules; `bounty_negotiable` boolean; `bounty` `required_unless:bounty_negotiable,1` + `nullable` + numeric + min 600 + max 1000000; note checkbox value `'1'`/`'0'`). Add `messages()` entries for `bounty.required`, `bounty.min`, `bounty.max`, `bounty.numeric`.
- [ ] **3.4 Update `User\KoiFindController`:**
  - `index(): RedirectResponse` → `redirect()->route('dashboard.koifind.posts')` (keep schema guard or drop; use guard helper if existing).
  - `create(): View` → property types via existing query (check how current index builds `$propertyTypes`); view `dashboard.koifind.create`.
  - `store(KoiFindRequest $request)` → keep logic; normalize `bounty_negotiable = $request->boolean('bounty_negotiable')`; `bounty = $negotiable ? null : $request->input('bounty')`; redirect `dashboard.koifind.show`.
  - `posts(Request $request)`: schema guard; own requests withCount `applications`/`candidates`; optional status filter validated in `STATUSES`; paginate 10; view `dashboard.koifind.posts`.
  - `offers(Request $request)`: schema guard; query `KoifindApplication::whereHas('koifindRequest', fn($q)=>$q->where('user_id', Auth::id()))->with(['koifindRequest','user'])`; optional status filter; paginate 15; view `dashboard.koifind.offers`.
  - `show` stays (updated in Task 4).
- [ ] **3.5 Routes** in `routes/web.php` dashboard group: replace old combined `GET /koifind` mapping with `index` redirect + add static `post`, `posts`, `offers` before dynamic show route; keep `POST /koifind` store. Ensure names `dashboard.koifind.index/create/store/posts/offers/show` match.
- [ ] **3.6 Views:**
  - `create.blade.php`: standalone page in dashboard layout; fields matching current form (read `index.blade.php`) + bounty radio/toggle; use Alpine `x-data="{ negotiable: @js((bool) old('bounty_negotiable', false)) }"`; fixed input `x-show="!negotiable"` `required` when visible; negotiable hint "Hunters will offer ৳600–৳10,000 with their application."; show validation errors.
  - `posts.blade.php`: header + Post a New Request CTA + Manage Offers link; status filter tabs/select; cards/table with title, status badge, bounty label (fixed ৳, Negotiable, agreed, Paid), budget, counts, created date, Manage link; pagination; empty state.
  - `offers.blade.php`: header + link to My Posts; status filter; list/table rows (job title link to owner show, hunter name/email, message, offered bounty if not null, completion date, status, applied date, Accept/Reject forms when request pending and app pending); pagination; empty state.
  - `dashboard/koifind/index.blade.php`: repurpose or delete; ensure no route renders it. (Delete file if unused.)
  - `layouts/dashboard.blade.php`: add `'child' => true` support to sidebar nav loop and active pattern matching (inspect existing structure around line 55); KoiFind children Post Request/My Posts/Manage Offers.
  - `dashboard/index.blade.php` line 33 quick action → `route('dashboard.koifind.create')`.
- [ ] **3.7 Run** `php artisan test --filter=KoiFindTest` → green; fix old tests asserting old index view/redirect; Pint; commit `feat(koifind): split dashboard into post, posts, and offers pages`.

## Task 4: Owner detail, accept/reject/cancel/complete, contact hunter

**Files:** create `app/Http/Controllers/User/KoiFindApplicationController.php`; modify `User\KoiFindController.php`, `app/Http/Controllers/User/ConversationController.php`, `routes/web.php`, `resources/views/dashboard/koifind/show.blade.php`; tests in `KoiFindTest` (or JobFeedTest for messaging).

- [ ] **4.1 Write failing tests:**
  - owner show displays applications (hunter, offered_bounty, completion_date, status), candidates with listing links, bounty/paid state; non-owner gets 403.
  - owner accept: accept route → app accepted, request assigned, agent set; negotiable request bounty becomes offered_bounty; second pending app rejected; non-owner accept 403; accept on non-pending request or already-processed app redirects back with error and state unchanged.
  - owner reject: pending app → rejected; non-owner 403; accepted app reject error.
  - owner cancel: pending/assigned → cancelled, `cancelled_at` set; non-owner 403; cannot cancel completed (error).
  - owner complete: assigned/in_progress → completed, `completed_at` set; non-owner 403; pending request error.
  - contact hunter: owner with agent posts `body` → Conversation created between owner and agent (listing_id = candidate listing id when `candidate_id` given, else null), Message created, redirect to `dashboard.messages.show`; no-agent request fails validation; non-owner 403; missing body fails validation.
  - conversation store with null listing doesn't crash (regression test for `ConversationController@store`).
- [ ] **4.2 Run** tests → fail.
- [ ] **4.3 Implement `KoiFindApplicationController`** (`accept`, `reject`): owner check via `abort_unless($request->user_id === Auth::id(), 403)`; app belongs to request (`abort_unless($application->koifind_request_id === $koifindRequest->id, 404)`); catch `ValidationException` → redirect back with errors; call workflow; redirect `dashboard.koifind.show` (or `back()`) with success status.
- [ ] **4.4 Update `User\KoiFindController`:**
  - `show`: schema guard; owner only 403; load `applications.user`, `candidates.listing`, `agent`; pass available gateways (via `GatewayManager::available()`) and `$candidateListings`.
  - `cancel`: owner only; call workflow `cancel`; catch validation errors → back with errors; redirect back success.
  - `complete`: owner only; call workflow `complete`; same handling.
  - `contactHunter(Request $request, KoifindRequest $koifindRequest)`: schema guard; owner 403; require `agent_id` (validation error if none); validate `body` required|string|max:2000, `candidate_id` nullable|integer; if `candidate_id`, must be candidate on request; find candidate listing id; find existing conversation between owner/agent (`Conversation::forUser(Auth::id())` + `includesUser($agent->id)` + listing match) or create with `participant_one_id = Auth::id()`, `participant_two_id = agent_id`, `listing_id = listingId`; create `Message` with sender Auth::id(), body; redirect `route('dashboard.messages.show', $conversation)`.
  - Fix `ConversationController@store`: use `$conversation->listing?->user_id` (read file first; make null-safe wherever listing is assumed).
- [ ] **4.5 Routes** dashboard group: add accept/reject (POST), cancel/complete (POST), contact-hunter (POST) before dynamic show route.
- [ ] **4.6 Update `dashboard/koifind/show.blade.php`:** summary + bounty (fixed/negotiable/agreed/paid) + status; applications table/cards with Accept/Reject forms (owner, pending request, pending app) showing offered_bounty/completion_date/message; assigned hunter; Cancel/Complete buttons; candidates list (description, price, address, listing link, offered_by) with "Pay Bounty & Unlock Owner Contact" form (gateway select + candidate_id) when `!$koifindRequest->bounty_paid_at` and listing exists, plus "Message Hunter" form (`contact-hunter` with candidate_id + body); contact hunter form even without listing when agent exists.
- [ ] **4.7 Run** `php artisan test --filter=KoiFindTest` and `--filter=JobFeedTest` → green; Pint; commit `feat(koifind): add owner application review, lifecycle actions, and hunter messaging`.

## Task 5: Public `/jobs` index, card component, homepage links

**Files:** create `app/Http/Controllers/JobFeedController.php` (index only for now), `resources/views/jobs/index.blade.php`, `resources/views/components/jobs/card.blade.php`; modify `app/Http/Controllers/HomeController.php` (only if needed for card data), `resources/views/home.blade.php`, `routes/web.php`; tests in `JobFeedTest` + `HomepageDynamicSectionsTest` remains.

- [ ] **5.1 Write failing tests:**
  - homepage: guest sees Job Feed cards linking `/login` (not `/jobs/...`), "See More Jobs" links `/jobs`, "Order Home"/"Order Now" link `dashboard.koifind.create` (guest → login via route), subtitle contains `৳600`; authenticated user sees cards linking `/jobs/{slug}/{id}` for their/pending jobs (check HomeController current query: if it scopes to user, test with owner; if public pending, test both); `3 Room For Family` still present (`HomepageDynamicSectionsTest` green).
  - `/jobs` guest: 200; only pending requests shown (assigned/completed/cancelled hidden); cards link `/login`; shows fixed bounty `৳1,500`, negotiable label, and "Negotiable" for legacy null bounty; empty state.
  - `/jobs` filters: `q` matches title/area; `listing_type`; `bedrooms`; `area` LIKE; `min_budget`/`max_budget` overlap; `min_bounty`/`max_bounty` (null bounty excluded when min/max set); `sort=bounty_high`/`bounty_low`/`latest`; pagination 12 + query string; combined filters.
  - `/jobs` authenticated: cards link `/jobs/{slug}/{id}`.
- [ ] **5.2 Run** `php artisan test --filter=JobFeedTest` → fail.
- [ ] **5.3 Implement `JobFeedController@index`** per spec Section 7; schema guard; `KoifindRequest::query()->where('status','pending')` with filter scopes/inline; paginate 12; pass `$jobs`, `$filters`, `$hasFilters`.
- [ ] **5.4 Create `x-jobs.card`** (`resources/views/components/jobs/card.blade.php`): props `job`; URL auth ? `$job->getUrl()` : `route('login')`; title, area, listing type/bedrooms, budget range, bounty label (fixed → `৳` number_format, negotiable/unset → `Negotiable`, paid? not on public), posted date; compact option optional; follow existing `x-listings.card` styling.
- [ ] **5.5 Create `jobs/index.blade.php`:** public page head (Job Feed / Find a home with KoiFind), count, Post a Request CTA; filter sidebar with Alpine mobile toggle (mirror `search/index.blade.php`); grid of `x-jobs.card`; pagination; guest notice; empty state.
- [ ] **5.6 Update `HomeController` + `home.blade.php`:** ensure Job Feed jobs passed with slug-able data (model or array with `slug`/`url`); cards use `x-jobs.card` or matching markup with auth-aware link; line 209 "See More Jobs" → `route('jobs.index')`; lines 109/166 "Order Home"/"Order Now" → `route('dashboard.koifind.create')`; subtitle `[EARN ৳600+ PER JOB]`.
- [ ] **5.7 Add route** `Route::get('/jobs', [JobFeedController::class, 'index'])->name('jobs.index');` (public, before auth-gated job routes). Run tests incl. `HomepageDynamicSectionsTest`; Pint; commit `feat(koifind): add public jobs index and job feed cards`.

## Task 6: Job detail page, apply, candidate submission

**Files:** modify `JobFeedController.php`, `routes/web.php`, `resources/views/jobs/show.blade.php`; tests in `JobFeedTest`.

- [ ] **6.1 Write failing tests:**
  - detail guest redirects to login; authenticated verified user 200; slug mismatch 404; cancelled request 404; shows title, area, budget, bounty (fixed/negotiable/agreed), status, requirements, assigned hunter name; shows Similar Job Posts (other pending, same area first, max 4, excludes self); does not expose applicant names/emails/seeker email/phone to non-owner.
  - apply: guest redirect login; owner 403; duplicate application redirects with error and no second row; non-pending request redirects with error; validation `completion_date` required + before today fails; fixed request ignores/forces null `offered_bounty`; negotiable request requires `offered_bounty` (missing fails, 599 fails, 600 ok, 10000 ok, 10001 fails); legacy null bounty treated as negotiable; success creates pending app and redirects `jobs.show` with success.
  - owner sees candidates + pay/message actions on detail; assigned hunter sees candidate form; unrelated user does not see applicant/candidate details.
  - candidate: guest redirect; non-assigned user 403; assigned hunter valid (description, price, address, listing_id of own active listing) creates candidate and moves request assigned→in_progress; listing owned by someone else fails validation; inactive listing fails; unassigned request fails; validation description required/max 2000.
- [ ] **6.2 Run** tests → fail.
- [ ] **6.3 Implement `JobFeedController`:**
  - `show(string $slug, KoifindRequest $koifindRequest): View` — schema guard; abort 404 if `$koifindRequest->slug !== $slug` or status cancelled; load relations; compute `$isOwner`, `$myApplication`, `$isAssignedHunter`, `$relatedJobs`, `$myListings` (viewer active listings), `$gateways` (`GatewayManager::available()`); view `jobs.show`.
  - `apply(Request $request, KoifindRequest $koifindRequest)`: schema guard; owner 403; status must be pending else redirect back error; duplicate check → redirect back with errors `['application' => 'You have already applied to this job.']`; validate per spec; `$offeredBounty = ($koifindRequest->bounty_negotiable || $koifindRequest->bounty === null) ? $validated['offered_bounty'] : null;`; workflow `apply`; redirect `jobs.show` success.
  - `storeCandidate(Request $request, KoifindRequest $koifindRequest)`: schema guard; abort 403 unless `$koifindRequest->agent_id === Auth::id()`; status in assigned/in_progress else redirect back error; validate; workflow `addCandidate`; redirect `jobs.show` success.
- [ ] **6.4 Routes:** inside `auth`+`verified` group add `GET /jobs/{slug}/{koifindRequest}` name `jobs.show`; `POST /jobs/{koifindRequest}/apply` `jobs.apply`; `POST /jobs/{koifindRequest}/candidates` `jobs.candidates.store`. Keep `/jobs` index public.
- [ ] **6.5 Create `jobs/show.blade.php`** per spec Section 8: breadcrumb; hero; facts; requirements; assigned hunter; candidates (owner/assigned hunter only) with pay-bounty + message-hunter forms for owner; Similar Job Posts; sticky sidebar with bounty box, owner links, apply form / application status, assigned hunter candidate form + own candidates, other states.
- [ ] **6.6 Run** `php artisan test --filter=JobFeedTest` → green; Pint; commit `feat(koifind): add gated job detail, applications, and candidate submissions`.

## Task 7: Bounty payment + contact gating

**Files:** modify `app/Services/PaymentService.php`, `app/Http/Controllers/ListingController.php`, `app/Http/Controllers/User/ConversationController.php`, `resources/views/listings/show.blade.php`; create `app/Http/Controllers/User/KoiFindBountyController.php`; routes; tests in `JobFeedTest`.

- [ ] **7.1 Write failing tests** (inspect `PaymentGatewayTest` for FakeGateway callback pattern):
  - checkout: guest redirect; non-owner 403; no candidate listing fails validation; negotiable with no agreed bounty (null) fails; already paid fails; invalid gateway fails; valid owner POST creates `PaymentTransaction` type `bounty`, payable `KoifindRequest`, amount = agreed bounty, status pending, metadata candidate listing ids, and returns gateway redirect/response per `HandlesPaymentInitiation` (assert redirect/response matches gateway behavior like promotion test).
  - fulfill/callback: simulate successful bounty payment (direct `fulfillBounty` or callback flow used in PaymentGatewayTest) → request `bounty_paid_at` set, `bounty_payment_id` set, `paid_bounty_amount` = amount, `ContactUnlock` rows for each candidate listing (user seeker, credits_used 0, contact_type `koifind_bounty`), `RevenueEntry` source `bounty` amount; second fulfill/callback is idempotent (no duplicate unlock/revenue); paid request checkout fails.
  - contact gating: seeker (request owner) on candidate listing with unpaid bounty: `listings.show` hides unlock/message owner and shows notice + link to job detail; `POST /api/listings/{listing}/unlock-contact` (find actual route/method) returns 403 and does not deduct credits/create unlock; `POST /messages/{listing}/start` redirects back with error and creates no conversation; assigned hunter on same listing can unlock/message owner normally; after bounty payment, seeker's `listings.show` shows contact unlocked and unlock/message allowed; unrelated user unaffected; seeker on non-candidate listing unaffected.
- [ ] **7.2 Run** tests → fail.
- [ ] **7.3 Implement payment:**
  - `PaymentService::checkoutBounty(User $user, KoifindRequest $request, string $gatewayKey, ?string $ip = null): array` per spec Section 10; follow `ListingPromotionController`/existing checkout method patterns (read PaymentService fully first to match return shape, transaction creation, gateway initiation, metadata, status).
  - `PaymentService::fulfillBounty(PaymentTransaction $payment)` per spec; wire into `fulfill()` match on `PaymentTransaction::TYPE_BOUNTY`; map revenue source in `revenueSource()`; verify `recordRevenue` uses transaction amount and description correctly.
  - `KoiFindBountyController` using `HandlesPaymentInitiation`: `checkout(Request $request, KoifindRequest $koifindRequest, PaymentService $payments, GatewayManager $gateways)`; schema guard; owner 403; validate `gateway` Rule::in(array_keys($gateways->available())); `candidate_id` nullable integer exists in candidates for request; call `checkoutBounty`; return `paymentInitiationResponse(...)` (read trait for exact signature).
  - Route `POST /dashboard/koifind/{koifindRequest}/bounty/checkout` name `dashboard.koifind.bounty.checkout` in auth+verified dashboard group.
- [ ] **7.4 Implement contact gating:**
  - `ListingController@show`: compute restriction via `KoifindWorkflowService::restrictedRequestForListing` when authenticated; pass `$koifindRestriction` to view (schema guard optional via service `Schema::hasTable('koifind_requests')` returning null).
  - `ListingController@unlockContact`: before credit deduction, if restriction exists and no existing ContactUnlock → return 403 JSON (match existing JSON shape) with spec message.
  - `ConversationController@start`: if restriction exists → redirect back with errors `['message' => spec message]`.
  - `listings/show.blade.php`: when `!empty($koifindRestriction) && !$contactUnlocked`, show notice card with link to `route('jobs.show', ['slug' => $koifindRestriction->slug, 'koifindRequest' => $koifindRestriction->id])` and hide/disable unlock button + Message Owner form; keep hunter/others unchanged.
- [ ] **7.5 Run** targeted + `PaymentGatewayTest` + `KoiFindTest`; fix regressions; Pint; commit `feat(koifind): add bounty payments and property contact gating`.

## Task 8: Admin controls

**Files:** modify `app/Http/Controllers/Admin/AdminKoiFindController.php`, `routes/web.php`, `resources/views/admin/koifind/index.blade.php`, `resources/views/admin/koifind/show.blade.php`, `resources/views/layouts/admin.blade.php` (only if needed); tests in `KoiFindTest` or `JobFeedTest` (pick `KoiFindTest` admin section; read existing admin tests first).

- [ ] **8.1 Write failing tests** using `makeAdminWithPermission('manage koifind requests')` / `'assign agents'`:
  - admin index shows bounty and applications count; show displays applications (hunter, offered bounty, completion date, status), candidates, bounty/paid, controls.
  - accept/reject: admin with permission accepts pending app → assigned/agent/bounty agreed (negotiable); rejects pending app → rejected; admin without permission gets 403; non-admin 403; app from another request 404.
  - assign: admin with `assign agents` assigns pending applicant (optional application_id) → accepted, others rejected, agent set; assigns Agent-role user without app → agent set, no accepted required; application_id mismatch agent/request → validation error; assigning owner → validation error; completed/cancelled request → error; admin without permission 403.
  - status: PATCH to completed sets `completed_at` + rejects pending; PATCH to pending clears agent/assigned/completed/cancelled and resets accepted app to pending; PATCH to assigned without agent fails validation; invalid status fails; permission required.
  - bounty: PATCH fixed request 1500 ok, 500 fails, 1000001 fails; negotiable request 10000 ok, 10001 fails; permission required.
  - destroy: deletes request + cascades candidates/applications/shortlists; permission required; redirect index.
- [ ] **8.2 Run** tests → fail.
- [ ] **8.3 Implement controller methods** per spec Section 11; use `KoifindWorkflowService`; owner/request/app ownership checks; validation via `$request->validate` / `ValidationException`; redirects: mutations back to `admin.koifind.show` (destroy → `admin.koifind.index`) with success status; catch workflow `ValidationException` → back with errors.
- [ ] **8.4 Routes** admin group: add mutations with permission middleware `can:manage koifind requests` / `can:assign agents` per spec Section 6 (verify middleware string matches existing `permission:` or `can:` usage in routes; use existing convention in repo — inspect admin routes first and mirror it, e.g. `->middleware('can:manage koifind requests')`).
- [ ] **8.5 Views:** index add bounty + applications count columns; show add Bounty/Paid summary, Applications/Offers section with accept/reject forms, Admin Controls card with assign form (applicants pending + Agent-role users), status PATCH form, bounty PATCH form, delete form (confirm), keep candidates/shortlists read-only.
- [ ] **8.6 Run** admin/KoiFind tests → green; Pint; commit `feat(koifind): add admin controls for applications, assignment, status, bounty, and deletion`.

## Task 9: Documentation, full verification, final commit

**Files:** `project_info.md`, all `PROJECT_TRACKING/*.md`/`.json`, relevant `AI_PHASES/*.md`.

- [ ] **9.1 Run full suite** `php artisan test` and `vendor\bin\pint --test` (or run Pint on changed files); fix anything failing.
- [ ] **9.2 Update docs** (read each file first; append a new dated section rather than rewriting history):
  - `project_info.md`: KoiFind job feed, routes, payment type, schedule, tests count.
  - `PROJECT_TRACKING/PROJECT_STATUS.md`: current status + test counts.
  - `PROJECT_TRACKING/PROJECT_CHANGELOG.md`: new top entry listing feature changes/commits.
  - `PROJECT_TRACKING/PROJECT_FEATURE_MATRIX.md`: mark KoiFind Job Feed/applications/bounty/contact-gating/admin controls implemented.
  - `PROJECT_TRACKING/PROJECT_DATABASE.md`: new migration/table/columns.
  - `PROJECT_TRACKING/PROJECT_API.md`: new public/dashboard/admin routes + payment type.
  - `PROJECT_TRACKING/PROJECT_TESTS.md`: new test counts and JobFeedTest coverage.
  - `PROJECT_TRACKING/PROJECT_DECISIONS.md`: workflow invariants, negotiable bounty, contact gating, payment-as-revenue, auto-cancel.
  - `PROJECT_TRACKING/PROJECT_ISSUES.md`: remaining/known (hunter payout/escrow future, secret rotation deferred).
  - `PROJECT_TRACKING/PROJECT_NEXT_TASK.md`: next priorities.
  - `PROJECT_TRACKING/PROJECT_ROADMAP.md`, `REMAINING_PHASES_ROADMAP.md`, `AUDIT_AND_COMPLETION_NOTES.md`, `PROJECT_ARCHITECTURE.md`, `PROJECT_CODEBASE_AUDIT.md` + `.json`, `PROJECT_SECURITY_AUDIT.md`, `PROJECT_ENVIRONMENT.md` / `PROJECT_DEPLOYMENT_GUIDE.md` (scheduler entry `koifind:auto-cancel-overdue`): update counts, features, architecture, audit notes.
  - `AI_PHASES`: update every file that mentions KoiFind/jobs/payments/dashboards/admin (at minimum PHASE-01, 02, 03, 04, 05, 06; grep for `KoiFind`/`koifind`/`Job Feed` to catch others).
- [ ] **9.3 Final full suite + Pint clean**; `git status` review; curated commit `docs: update project tracking and AI phases for KoiFind job feed` (include code + docs in sensible commits; no push).

---

## Self-review checklist (before execution)

- Spec coverage: every Section 1–13 item maps to a task (schema→1, workflow/auto-cancel→2, dashboard create/posts/offers→3, owner detail/review/contact-hunter→4, `/jobs`+homepage→5, detail/apply/candidate→6, payment/gating→7, admin→8, docs→9).
- Route ordering: static `/dashboard/koifind/post|posts|offers` and `/jobs` before dynamic routes.
- Invariants in Task 2 tests cover single accepted app, assignment history, reset-to-pending, negotiable bounty agreement, overdue cancellation.
- Legacy title fallback (`3 Room For Family`) preserved and tested.
- No hunter payout ledger, no public applicant exposure, no secret rotation.
