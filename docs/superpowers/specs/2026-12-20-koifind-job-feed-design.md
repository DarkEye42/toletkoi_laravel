# KoiFind Job Feed — Public Job Pages, Applications, Bounty & Dashboard/Admin Controls

**Date:** 2026-12-20
**Status:** Draft (revised after owner feedback; awaiting approval)
**Scope:** KoiFind Job Feed cards/URLs, `/jobs` index, login-gated job detail with apply/candidate workflow, bounty field, separate dashboard KoiFind pages (Post Request, My Posts, Manage Offers), and admin control system for KoiFind requests.

## Intent

Turn the homepage Job Feed from a dead-end link into a working job board:

- Homepage Job Feed cards and `/jobs` cards open `/jobs/{slug}/{job_id}` for logged-in users; guests are sent to `/login`.
- "See More Jobs" opens `/jobs`, a public browse/search page modeled on `/search` and `/listings`.
- Verified logged-in hunters can apply to a pending job from the job detail page; the seeker (or admin) accepts one applicant, who becomes the assigned hunter and can submit property candidates.
- Posting a request requires a **bounty of at least ৳600**, shown across Job Feed, detail, dashboard, and admin views.
- The user dashboard has three separate KoiFind pages under the sidebar: **Post Request**, **My Posts**, and **Manage Offers**.
- Admins have real controls over requests: review applicants, accept/reject offers, assign/reassign a hunter, change status, adjust bounty, and delete requests.

## Why

The current homepage Job Feed links every card and "See More Jobs" to `dashboard.koifind.index`, which is an owner-only page combining the create form and own-request list. Visitors cannot see job details, hunters cannot apply, there is no bounty, dashboard KoiFind is one mixed page, and admin KoiFind is read-only. The schema already anticipates assignment (`agent_id`, `assigned_at`, `assigned`/`in_progress`) and candidates (`koifind_candidates`), but there is no public entry point or application/offer layer.

## Goals

- Job card URLs: `/jobs/{slug}/{koifindRequest}` for authenticated users; `/login` for guests.
- Public `/jobs` page with search/filter/sort parity with `/search` and `/listings`, showing pending jobs only.
- Job detail page (auth + verified only) styled like `resources/views/listings/show.blade.php`, including Similar Job Posts recommendations and action sidebar (apply, candidate submission, owner manage link).
- Required bounty on new requests: numeric, `min:600`, max 1,000,000; legacy rows without bounty show "Negotiable".
- Application → accept → assignment → candidate submission → complete/cancel workflow.
- Dashboard pages: Post Request (`dashboard.koifind.create`), My Posts (`dashboard.koifind.posts`), Manage Offers (`dashboard.koifind.offers`), plus existing owner detail (`dashboard.koifind.show`).
- Admin controls: applications accept/reject, manual assign/reassign hunter, status update, bounty update, delete request, all permission-gated.
- Preserve legacy homepage test behavior: `criteria` without `title` renders `3 Room For Family`.

## Non-goals (this pass)

- No escrow, wallet deduction, payout ledger, or payment checkout for bounties; bounty is recorded and displayed only.
- No hunter role/dashboard or "My Applications" page; any verified non-owner user may apply, and a hunter tracks their assignment via the job detail page.
- No candidate shortlist approval UI or file uploads (existing `koifind_shortlists` remains as-is).
- No public exposure of applicant identities, applicant counts, seeker email/phone, or private admin data.
- No listing search/detail changes.

## Constraints

- Laravel 12 / PHP 8.2+, SQLite in tests, Tailwind 4 + Vite, existing Blade component/style conventions.
- Existing tests must keep passing after intentional updates to KoiFind tests; `HomepageDynamicSectionsTest` still expects `3 Room For Family`.
- Optional-module queries guarded with `Schema::hasTable(...)` → 404 (`koifind_requests`, `koifind_applications`).
- `verified` middleware for job detail, apply/candidate, dashboard, and admin actions per existing patterns.
- No new Composer/npm dependencies.

## Approaches considered

1. **Application → owner/admin accept → assigned hunter submits candidates (selected).** Uses existing `agent_id`/`assigned` status and `koifind_candidates` pipeline; adds one table (`koifind_applications`) and a shared workflow service.
2. **Apply = submit a candidate property directly.** Leaner but no explicit assignment step and hunters cannot apply before finding a property. Rejected.
3. **Simple pitch only.** No way to receive found properties in-app; workflow stalls. Rejected.

## Design

### 1. URLs, slugs, and access rules

- Add computed slug on `KoifindRequest` (no DB column):
  - `getSlugAttribute(): string` → `Str::slug($this->title)`; fallback `'job'` when empty (e.g., Bengali-only titles).
  - `getUrl(): string` → `route('jobs.show', ['slug' => $this->slug, 'koifindRequest' => $this->id])`.
- Job detail route: `GET /jobs/{slug}/{koifindRequest}` (`jobs.show`), middleware `['auth', 'verified']`.
  - Controller aborts 404 when `$slug !== $koifindRequest->slug`.
  - Guests hitting the URL directly are redirected to `/login` by `auth` middleware.
- Job cards (`x-jobs.card`, homepage Job Feed cards, `/jobs` cards, similar jobs):
  - Authenticated: `route('jobs.show', [$job->slug, $job->id])` → `/jobs/{slug}/{id}`.
  - Guest: `route('login')`.
  - This applies on every surface, including the public `/jobs` page.
- Homepage:
  - Job Feed cards use the rule above (no `dashboard/koifind` links).
  - "See More Jobs" → `route('jobs.index')` (`/jobs`).
  - Job Feed subtitle changes from `[EARN 500 BDT PER JOB]` to `[EARN ৳600+ PER JOB]` (or equivalent clear wording).
  - "Order Home"/"Order Now" CTAs → `route('dashboard.koifind.create')` (auth middleware redirects guests to login).
  - Dashboard quick action KoiFind → `route('dashboard.koifind.create')`.

### 2. Data changes

Migration `2026_12_20_000001_add_bounty_to_koifind_requests_and_create_koifind_applications_table.php`:

1. `koifind_requests`: add `bounty` `decimal(12, 2)` nullable after `budget_max` (legacy rows null → "Negotiable").
2. New `koifind_applications`:
   - `id`
   - `koifind_request_id` foreignId → `koifind_requests.id`, cascade delete
   - `user_id` foreignId → `users.id`, cascade delete (hunter/applicant)
   - `message` text nullable (pitch, max 1000)
   - `status` string(20) default `pending`
   - `timestamps`
   - unique `['koifind_request_id', 'user_id']`
   - index `['koifind_request_id', 'status']`
3. `down()` drops `koifind_applications` and the `bounty` column.

### 3. Models

- New `App\Models\KoifindApplication`: fillable `koifind_request_id`, `user_id`, `message`, `status`; constants/scopes `pending`, `accepted`, `rejected`; `koifindRequest()` and `user()` belongsTo.
- `KoifindRequest`: add `bounty` to fillable and `decimal:2` cast; `applications()` hasMany; `slug` accessor; `getUrl()`.
  - `getTitleAttribute()`: use `criteria['title']` when non-empty; else `"{bedrooms} Room For {ucfirst(type|listing_type|'Family')}"`; else `'KoiFind Request'`.
- `User`: add `koifindApplications()` hasMany.
- `KoifindCandidate`: unchanged.

### 4. Shared workflow service

New `App\Services\KoifindWorkflowService` used by both user and admin controllers (keeps assignment/cancel/complete rules in one place).

**Application/assignment invariants:**
- At most one `accepted` application per request, and when a request is `assigned`/`in_progress`, the accepted application (if any) belongs to `agent_id`; all other pending applications are `rejected`.
- `completed` and `cancelled` requests retain `agent_id` and any `accepted` application as history; pending applications are rejected.
- Resetting a request to `pending` clears `agent_id`/`assigned_at`/`completed_at` and moves the previously `accepted` application back to `pending` so the owner can accept again (other rejected applications stay rejected).
- Reassignment rejects any previously accepted application that does not belong to the new agent.

- `acceptApplication(KoifindRequest $request, KoifindApplication $application): void`
  - DB transaction: mark application `accepted`; mark other `pending` applications for the request `rejected`; update request `agent_id = application.user_id`, `status = assigned`, `assigned_at = now()`.
  - Caller enforces request `pending` and application `pending` first.
- `rejectApplication(KoifindApplication $application): void` → status `rejected` (caller enforces application `pending`).
- `assignAgent(KoifindRequest $request, User $agent, ?KoifindApplication $application = null): void`
  - DB transaction: set `agent_id`, `status = assigned`, `assigned_at = now()`; reject any accepted application not belonging to the new agent; if `$application` given it must belong to the request, belong to `$agent`, and be `pending`, then mark it `accepted`; otherwise mark any pending application by that agent `accepted`; reject all other pending applications.
  - Allowed only when request status is `pending`, `assigned`, or `in_progress`; agent cannot be the request owner.
- `cancel(KoifindRequest $request): void` → status `cancelled`; reject pending applications (keep any accepted application and `agent_id` as history). Allowed from `pending`/`assigned`/`in_progress`.
- `complete(KoifindRequest $request): void` → status `completed`, `completed_at = now()`; reject any pending applications (keep accepted application/agent). Allowed from `assigned`/`in_progress`.
- `updateStatus(KoifindRequest $request, string $status): void` (admin, intentional override from any status to any status, with side effects):
  - `pending`: clear `agent_id`, `assigned_at`, `completed_at`; move the `accepted` application (if any) back to `pending`.
  - `assigned`/`in_progress`: require `agent_id`; set `assigned_at` if null; if that agent has an application, ensure it is `accepted`, and reject other pending applications.
  - `completed`: set `completed_at` if null; reject pending applications.
  - `cancelled`: reject pending applications.
- `addCandidate(KoifindRequest $request, array $data): KoifindCandidate` → create candidate (`status = pending`); if request is `assigned`, move to `in_progress`.
- Controllers handle validation, authorization, redirects, and messages.

### 5. Validation

- `App\Http\Requests\KoiFindRequest`: add `'bounty' => ['required', 'numeric', 'min:600', 'max:1000000']`; message `bounty.min` = "Bounty must be at least ৳600." Store persists `bounty`.
- `JobFeedController@apply`: `message` nullable|string|max:1000.
- `JobFeedController@storeCandidate`: `description` required|string|max:2000; `price` nullable|numeric|min:0|max:999999999; `address` nullable|string|max:255; `listing_id` nullable|integer|exists:listings,id and must be active (`status = active`) and owned by the hunter (validation error otherwise).
- Admin bounty update: `bounty` required|numeric|min:600|max:1000000.
- Admin assign: `agent_id` required|exists:users,id and not the request owner; optional `application_id` must belong to the request, have `user_id === agent_id`, and be `pending` (validation error otherwise). Request must be `pending`/`assigned`/`in_progress`.
- Admin status update: `status` in `KoifindRequest::STATUSES`; `assigned`/`in_progress` require existing `agent_id` (from `pending`, use Assign first).

### 6. Routes

Public (no auth):

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/jobs` | `jobs.index` | `JobFeedController@index` |
| GET | `/jobs/{slug}/{koifindRequest}` | `jobs.show` | `JobFeedController@show` — middleware `auth`, `verified` |

Auth + verified (`auth`, `verified`):

| Method | URI | Name | Action |
|---|---|---|---|
| POST | `/jobs/{koifindRequest}/apply` | `jobs.apply` | `JobFeedController@apply` |
| POST | `/jobs/{koifindRequest}/candidates` | `jobs.candidates.store` | `JobFeedController@storeCandidate` |

Dashboard group (`auth`, `verified`, prefix `dashboard`, name `dashboard.`):

| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/dashboard/koifind` | `dashboard.koifind.index` | redirect to `dashboard.koifind.posts` |
| GET | `/dashboard/koifind/post` | `dashboard.koifind.create` | `User\KoiFindController@create` |
| POST | `/dashboard/koifind` | `dashboard.koifind.store` | `User\KoiFindController@store` (keep for existing form/action) |
| GET | `/dashboard/koifind/posts` | `dashboard.koifind.posts` | `User\KoiFindController@posts` |
| GET | `/dashboard/koifind/offers` | `dashboard.koifind.offers` | `User\KoiFindController@offers` |
| GET | `/dashboard/koifind/{koifindRequest}` | `dashboard.koifind.show` | `User\KoiFindController@show` |
| POST | `/dashboard/koifind/{koifindRequest}/applications/{application}/accept` | `dashboard.koifind.applications.accept` | `User\KoiFindApplicationController@accept` |
| POST | `/dashboard/koifind/{koifindRequest}/applications/{application}/reject` | `dashboard.koifind.applications.reject` | `User\KoiFindApplicationController@reject` |
| POST | `/dashboard/koifind/{koifindRequest}/cancel` | `dashboard.koifind.cancel` | `User\KoiFindController@cancel` |
| POST | `/dashboard/koifind/{koifindRequest}/complete` | `dashboard.koifind.complete` | `User\KoiFindController@complete` |

Static routes (`/post`, `/posts`, `/offers`) must be registered **before** `/dashboard/koifind/{koifindRequest}`.

Admin group (`auth`, verified, role Admin/Super Admin as existing; mutations additionally permission-gated):

| Method | URI | Name | Middleware | Action |
|---|---|---|---|---|
| GET | `/admin/koifind` | `admin.koifind.index` | existing role gate | `AdminKoiFindController@index` |
| GET | `/admin/koifind/{koifindRequest}` | `admin.koifind.show` | existing role gate | `AdminKoiFindController@show` |
| POST | `/admin/koifind/{koifindRequest}/applications/{application}/accept` | `admin.koifind.applications.accept` | `can:manage koifind requests` | `AdminKoiFindController@acceptApplication` |
| POST | `/admin/koifind/{koifindRequest}/applications/{application}/reject` | `admin.koifind.applications.reject` | `can:manage koifind requests` | `AdminKoiFindController@rejectApplication` |
| POST | `/admin/koifind/{koifindRequest}/assign` | `admin.koifind.assign` | `can:assign agents` | `AdminKoiFindController@assign` |
| PATCH | `/admin/koifind/{koifindRequest}/status` | `admin.koifind.status` | `can:manage koifind requests` | `AdminKoiFindController@updateStatus` |
| PATCH | `/admin/koifind/{koifindRequest}/bounty` | `admin.koifind.bounty` | `can:manage koifind requests` | `AdminKoiFindController@updateBounty` |
| DELETE | `/admin/koifind/{koifindRequest}` | `admin.koifind.destroy` | `can:manage koifind requests` | `AdminKoiFindController@destroy` |

Admin routes use existing role-only read access to avoid breaking current admin tests; mutating routes require the permissions above (Admin/Super Admin roles already hold both in `RoleSeeder`).

### 7. Public `/jobs` index

- `JobFeedController@index`: schema guard; only `status = pending`; `withCount('applications')`; paginate 12 with query string.
- Filters (GET, mirroring `/search` sidebar):
  - `q` — title, `preferred_area`, `notes` (and user name? no, keep private-ish; just job fields).
  - `listing_type` — rent/sale/sublet/shared from `criteria->listing_type`.
  - `bedrooms` — exact `criteria->bedrooms`.
  - `area` — `preferred_area` LIKE.
  - `min_budget` / `max_budget` — overlap against `budget_min`/`budget_max` (null-safe).
  - `min_bounty` / `max_bounty` — against `bounty` (null bounty excluded when filter set).
  - `sort` — `latest` (default), `bounty_high`, `bounty_low`.
- View `resources/views/jobs/index.blade.php` (extends `layouts.app`): page head with count + "Post a Request" CTA (auth → create, guest → login); filter sidebar/collapsible on mobile; card grid using `x-jobs.card`; pagination; empty state; guest notice "Login to view job details and apply."
- Cards show title, preferred area, listing type/bedrooms, budget range, bounty badge (`৳` formatted, or "Negotiable"), posted date. Link per Section 1.

### 8. Job detail page (`jobs.show`, auth + verified)

`JobFeedController@show`: schema guard; 404 for `cancelled`; slug mismatch 404; loads `user`, `agent`, `candidates.listing`, `applications`; computes:
- `$isOwner = $koifindRequest->user_id === Auth::id()`
- `$myApplication` = viewer's application on this request (if any)
- `$isAssignedHunter = $koifindRequest->agent_id === Auth::id()`
- `$relatedJobs` = other pending requests excluding current, same `preferred_area` first, latest, limit 4
- `$myListings` = active listings owned by viewer (for candidate form, only when assigned hunter)

View `resources/views/jobs/show.blade.php` (extends `layouts.app`), mirroring `listings/show.blade.php`:
- Breadcrumb: Home / Job Feed / title.
- Hero header (gradient, no gallery) with status/type badges, title, posted date.
- Key facts: Listing Type, Bedrooms, Preferred Area, Preferred Move-in Date, Budget, Bounty.
- Requirements/Description (`notes`), Assigned Hunter (name only), Similar Job Posts grid (`x-jobs.card`, hidden if empty).
- Sticky sidebar action card:
  - Bounty box (`৳` amount or "Negotiable", "Hunter's bounty").
  - Owner: "This is your request" + "Manage applicants" (`dashboard.koifind.show`) and "Manage offers" (`dashboard.koifind.offers`) links.
  - Other logged-in user:
    - `pending` and no application: Apply form (optional message textarea max 1000 + "Apply for this job").
    - `pending` and already applied: status message/badge (pending/accepted/rejected).
    - `assigned`/`in_progress` and viewer is assigned hunter: "You are assigned to this job" + candidate form (description, price, address, own active listing select) + list of their submitted candidates with status.
    - `assigned`/`in_progress` and viewer is not assigned: "This job has been assigned to another hunter."
    - `completed`: "This job has been completed."
  - Share button + status meta.
- No applicant names/emails or seeker contact details rendered.

`JobFeedController@apply`:
- Schema guard; 403 owner; request must be `pending` (redirect back with error "This job is no longer accepting applications."); duplicate (same request + user) redirect back with validation error "You have already applied to this job."; create `koifind_applications` row `pending`; redirect to `jobs.show` with success.
- `JobFeedController@storeCandidate`: schema guard; 403 unless `agent_id === Auth::id()`; redirect back with error unless status `assigned`/`in_progress`; validate listing ownership/active; call workflow `addCandidate`; redirect to `jobs.show` with success.

### 9. Dashboard pages

- `dashboard.koifind.index` → `redirect()->route('dashboard.koifind.posts')`.
- **Post Request** (`dashboard.koifind.create`, view `dashboard/koifind/create.blade.php`):
  - Standalone create form moved from old index: title, property type, listing type, budget min/max, bedrooms, preferred area, preferred date, requirements, **Hunter Bounty (৳)** required `min="600"` (default 600) with hint "Minimum ৳600. Paid to the hunter who fulfils your request." (recorded only).
  - Submits to `dashboard.koifind.store`; redirects to `dashboard.koifind.show` (existing test) with success.
- **My Posts** (`dashboard.koifind.posts`, view `dashboard/koifind/posts.blade.php`):
  - Own requests `withCount(['applications', 'candidates'])`, optional status filter, newest first, paginate 10.
  - Each row/card: title, status badge, bounty, budget, applicants count, candidates count, created date, "Manage" → `dashboard.koifind.show`, quick actions Cancel/Complete when allowed.
  - Header CTA "Post a New Request" → `dashboard.koifind.create`; link to "Manage Offers" (`dashboard.koifind.offers`).
- **Manage Offers** (`dashboard.koifind.offers`, view `dashboard/koifind/offers.blade.php`):
  - All applications received on the owner's requests (`whereHas('koifindRequest', user_id = Auth::id())`), `with(['koifindRequest', 'user'])`, newest first, paginate 15.
  - Filters: `status` (pending/accepted/rejected), `q` (job title or hunter name/email).
  - Each row: job title (link to owner detail), hunter name/email, pitch, status badge, applied date, Accept/Reject buttons when request is `pending` and application `pending`.
  - Accept/Reject post to existing `dashboard.koifind.applications.accept/reject`, redirect back (works from both detail and offers page).
- **Owner detail** (`dashboard.koifind.show`): keep route/owner-only; add bounty, applications list (applicant name/email, applied date, pitch, status, Accept/Reject for pending when request pending), assigned hunter, Cancel/Complete actions, candidates list.
- `User\KoiFindController@cancel` / `@complete`: owner-only, use workflow service, redirect back with success; invalid state redirects back with error.
- `User\KoiFindApplicationController@accept` / `@reject`: owner-only (403), application must belong to request (404), request/application state checks, workflow service, redirect back with success/error.
- Sidebar (`resources/views/layouts/dashboard.blade.php`): support `'child' => true` indented rows and `'active'` string/array via `request()->routeIs(...)`. KoiFind parent points to `dashboard.koifind.posts` with children:
  - Post Request → `dashboard.koifind.create`
  - My Posts → `dashboard.koifind.posts`
  - Manage Offers → `dashboard.koifind.offers`
  - Parent active on `dashboard.koifind.*`; children active on their own routes (My Posts also on `dashboard.koifind.show`).

### 10. Admin control system

- `AdminKoiFindController@index`: add `withCount('applications')`, bounty in search/list, display bounty + applicant count in `admin/koifind/index.blade.php`; keep status tabs/search/pagination.
- `AdminKoiFindController@show`: load `applications.user`, `candidates.listing`, `shortlists`, `user`, `agent`; pass Agent-role users (`User::role('Agent')->orderBy('name')->get()` guarded for missing role) for manual assignment.
- `admin/koifind/show.blade.php`:
  - Overview with bounty, budget, area, seeker, agent, dates.
  - **Applications / Offers** section: hunter name/email, pitch, status, applied date; Accept/Reject forms for pending applications; empty state.
  - **Admin Controls** card:
    - Assign hunter: select from pending applicants or Agent-role users + "Assign" button (`admin.koifind.assign`).
    - Update status: select of `KoifindRequest::STATUSES` + "Update Status" (`admin.koifind.status`).
    - Update bounty: number input min 600 + "Save Bounty" (`admin.koifind.bounty`).
    - Delete request: button with confirm (`admin.koifind.destroy`).
  - Candidates and shortlists sections remain read-only.
- Admin controller methods:
  - `acceptApplication` / `rejectApplication`: validate application belongs to request; accept requires request `pending` + application `pending`; reject requires application `pending`; use workflow service; redirect back with success/error.
  - `assign`: validate `agent_id` exists and is not owner; optional `application_id` belongs to request, matches `agent_id`, and is pending; request must be active (`pending`/`assigned`/`in_progress`); workflow `assignAgent`; redirect back with success.
  - `updateStatus`: validate status in `STATUSES`; `assigned`/`in_progress` require agent; admin override allowed from any source status with the side effects defined in Section 4 (reopen resets accepted application to pending, cancel/complete reject pending applications); workflow `updateStatus`; redirect back with success.
  - `updateBounty`: validate bounty rules; update; redirect back with success.
  - `destroy`: delete request (cascades); redirect to `admin.koifind.index` with success.
- Permission middleware as in Section 6; tests use `makeAdminWithPermission('manage koifind requests')` / `makeAdminWithPermission('assign agents')`.

### 11. Tests

Update `tests/Feature/KoiFindTest.php`:
- Store payloads include `bounty`; assert persisted bounty.
- Validation: bounty missing, non-numeric, `599` fail; `600` succeeds.
- Sidebar shows links for Post Request, My Posts, Manage Offers.
- `dashboard.koifind.index` redirects to `dashboard.koifind.posts`; posts page lists only own requests with counts; create page renders form with bounty field.
- Offers page lists only applications on owner's requests; accept/reject from offers page; non-owner 403; application from another request 404; accept on non-pending request/app error.
- Owner detail shows applicants and bounty; cancel/complete transitions; cancelled request rejects pending applications.
- Admin: existing index/show tests updated for bounty/applicants; new tests for admin accept/reject, assign (applicant and Agent-role user, owner rejected, mismatched/non-pending application rejected, reassignment rejects previous accepted application), status update (assigned/in_progress require agent, completed sets completed_at and rejects pending, cancelled rejects pending and keeps accepted history, reset to pending clears agent and moves accepted application back to pending), bounty update validation, delete cascade, and permission enforcement (admin without permission forbidden).

New `tests/Feature/JobFeedTest.php`:
- Homepage Job Feed card href is `/jobs/{slug}/{id}` for logged-in user and `/login` for guest; "See More Jobs" href is `/jobs`; card shows criteria title and bounty; subtitle reflects ৳600.
- `/jobs` lists pending only, excludes completed/cancelled, filters by q/listing_type/bedrooms/area/budget/bounty, sorts, paginates; guest cards link to `/login`.
- Job detail: guest redirected to login; authenticated user sees title, bounty, budget, area, requirements, similar pending jobs (same area first, limit 4); cancelled request 404; wrong slug 404.
- Apply: owner 403; verified non-owner creates pending application; duplicate apply validation error; non-pending job rejected; unverified user redirected to verification.
- Assigned hunter sees candidate form, submits candidate (created + request becomes `in_progress`); non-assigned 403; listing must be owned and active; second candidate keeps `in_progress`.
- Owner detail link shown for owner; apply form not shown to owner; public page hides applicant identities.
- `dashboard.koifind.posts` / `offers` / `create` guest redirect to login.

Full suite + Pint; update `project_info.md` (feature, routes, dashboard pages, admin controls, test counts) and `PROJECT_TRACKING/REMAINING_PHASES_ROADMAP.md` (application/assignment/candidate submission done; shortlist approval and earnings ledger remain open).

## What's left to the builder

- Exact Blade markup/classes for new pages and card component (follow existing listing detail, dashboard, admin styles).
- Exact filter SQL null-handling and whether to extract filters into a query scope/service.
- Exact copy/wording for badges, empty states, and success/error messages beyond strings tests assert.
- Whether to keep the create form's `property_type_id`/listing type options exactly as current form.
