# KoiFind Job Feed — Public Job Pages, Applications, Bounty, Payments, Dashboard & Admin Controls

**Date:** 2026-12-20
**Status:** Approved with amendments (owner approved 2026-12-20 and added negotiable bounty, completion deadline, auto-cancel, contact gating/payment and contact-via-hunter criteria)
**Scope:** KoiFind Job Feed cards/URLs, `/jobs` index, login-gated job detail, applications with bounty offers and completion dates, automatic overdue cancellation, bounty payment + owner-contact gating, separate dashboard KoiFind pages, and admin control system.

## Intent

Turn the homepage Job Feed into a working job board for KoiFind requests:

- Homepage Job Feed cards and `/jobs` cards open `/jobs/{slug}/{job_id}` for logged-in users; guests are sent to `/login`.
- "See More Jobs" opens `/jobs`, a public browse/search page modeled on `/search` and `/listings`.
- Verified logged-in hunters apply to pending jobs with a completion date and, when the bounty is negotiable, a bounty offer (৳600–৳10,000).
- The seeker (or admin) accepts one applicant, who becomes the assigned hunter and submits property candidates.
- If the assigned hunter misses the accepted completion date, the job is automatically cancelled.
- If the hunter offers an existing listed property, the seeker cannot contact the property owner directly unless the bounty is paid; the seeker can pay the bounty to unlock the owner's contact or message the hunter/agent.
- Posting a request supports a fixed bounty (min ৳600) or a negotiable bounty.
- The user dashboard has three separate KoiFind pages: **Post Request**, **My Posts**, **Manage Offers**.
- Admins have full controls: review applicants, accept/reject offers, assign/reassign a hunter, change status, adjust bounty, and delete requests.

## Goals

- Job card URLs: `/jobs/{slug}/{koifindRequest}` for authenticated users; `/login` for guests. Detail route requires `auth` + `verified`.
- Public `/jobs` page with search/filter/sort parity with `/search` and `/listings`, showing pending jobs only.
- Job detail page styled like `resources/views/listings/show.blade.php`, with Similar Job Posts and action sidebar.
- Bounty: fixed required min ৳600 max ৳10,00,000, or negotiable (no upfront amount; hunters offer ৳600–৳10,000 with application). Legacy rows with null bounty display "Negotiable".
- Application fields: optional pitch (max 1000), required `completion_date` (`after_or_equal:today`), `offered_bounty` required when request is negotiable/legacy-null (numeric, min 600, max 10000).
- Accepted application's `offered_bounty` becomes the request's agreed bounty when the request is negotiable.
- Auto-cancel assigned/in-progress requests whose accepted application's `completion_date` is before today (scheduled daily).
- Bounty payment: seeker pays the agreed bounty through the existing payment gateway spine; successful payment marks the request paid and unlocks property-owner contact for candidate listings.
- Contact gating: for a seeker on a candidate listing (offered through their KoiFind request by a different hunter) and before bounty payment, block `unlock-contact` and `messages.start` (and hide them on the listing page); allow hunter to contact the owner normally; offer "Message Hunter" via a KoiFind conversation.
- Dashboard pages: Post Request (`dashboard.koifind.create`), My Posts (`dashboard.koifind.posts`), Manage Offers (`dashboard.koifind.offers`), owner detail (`dashboard.koifind.show`); `dashboard.koifind.index` redirects to My Posts.
- Admin controls: accept/reject applications, assign/reassign hunter, update status, update bounty, delete request, all permission-gated; admin views show bounty/applicants/offers.
- Preserve legacy homepage title fallback: `criteria` without `title` renders `3 Room For Family`.

## Non-goals

- No hunter payout/escrow ledger; bounty payment is collected as platform revenue through the existing payment spine (payout to hunter remains future work).
- No hunter role/dashboard or "My Applications" page; hunters track assignments on the job detail page and via conversations.
- No candidate shortlist approval UI or file uploads (existing `koifind_shortlists` remains as-is).
- No public exposure of applicant identities, applicant counts, seeker email/phone, or private admin data.
- No listing search/detail redesign beyond the KoiFind contact gate.
- No secret rotation / git-history purge (explicitly deferred by owner).

## Constraints

- Laravel 12 / PHP 8.2+, SQLite in tests, Tailwind 4 + Vite, existing Blade/component/style conventions.
- Existing tests keep passing after intentional updates; `HomepageDynamicSectionsTest` expects `3 Room For Family`.
- Optional-module queries guarded with `Schema::hasTable(...)` → 404.
- `verified` middleware for job detail, apply/candidate, dashboard, admin actions per existing patterns.
- No new Composer/npm dependencies.
- Update `PROJECT_TRACKING` and `AI_PHASES` docs after implementation.

## Approaches considered

1. **Application → owner/admin accept → assigned hunter submits candidates → seeker pays bounty to unlock owner contact (selected).** Uses existing `agent_id`/`assigned`/`in_progress` statuses, `koifind_candidates`, contact unlocks and payment spine.
2. **Apply = submit candidate directly.** No assignment/deadline/offer layer; rejected.
3. **Simple pitch only.** No property delivery or payment/contact control; rejected.

## Design

### 1. URLs, slugs, access

- `KoifindRequest::getSlugAttribute(): string` → `Str::slug($this->title)`; fallback `'job'`.
- `KoifindRequest::getUrl(): string` → `route('jobs.show', ['slug' => $this->slug, 'koifindRequest' => $this->id])`.
- `GET /jobs/{slug}/{koifindRequest}` (`jobs.show`) middleware `['auth', 'verified']`; controller 404s on slug mismatch or `cancelled`.
- Job cards (`x-jobs.card`, homepage cards, `/jobs` cards, similar jobs): authenticated → `/jobs/{slug}/{id}`; guest → `/login`.
- Homepage: "See More Jobs" → `route('jobs.index')`; Job Feed subtitle → `[EARN ৳600+ PER JOB]`; "Order Home"/"Order Now" → `route('dashboard.koifind.create')`; dashboard quick action → `dashboard.koifind.create`.

### 2. Data changes

Migration `2026_12_20_000001_add_koifind_job_feed_workflow_tables.php`:

1. `koifind_requests`:
   - `bounty` decimal(12,2) nullable after `budget_max`
   - `bounty_negotiable` boolean default false after `bounty`
   - `bounty_paid_at` timestamp nullable
   - `paid_bounty_amount` decimal(12,2) nullable
   - `bounty_payment_id` nullable FK → `payment_transactions.id` nullOnDelete
   - `cancelled_at` timestamp nullable
2. New `koifind_applications`:
   - `id`
   - `koifind_request_id` FK → `koifind_requests.id` cascade
   - `user_id` FK → `users.id` cascade
   - `message` text nullable
   - `offered_bounty` decimal(12,2) nullable
   - `completion_date` date not null
   - `status` string(20) default `pending`
   - timestamps
   - unique `['koifind_request_id', 'user_id']`; index `['koifind_request_id', 'status']`
3. `down()` drops `koifind_applications` and the added columns/FK.

### 3. Models

- New `App\Models\KoifindApplication`: fillable `koifind_request_id`, `user_id`, `message`, `offered_bounty`, `completion_date`, `status`; casts `offered_bounty` decimal:2, `completion_date` date; constants/scopes `pending`, `accepted`, `rejected`; belongsTo `koifindRequest()`, `user()`.
- `KoifindRequest`: add new fields to fillable/casts (`bounty_negotiable` boolean, `bounty_paid_at`/`cancelled_at` datetime, `paid_bounty_amount` decimal:2); `applications()` hasMany; `slug` accessor; `getUrl()`.
  - `getTitleAttribute()`: `criteria['title']` if non-empty; else `"{bedrooms} Room For {ucfirst(type|listing_type|'Family')}"`; else `'KoiFind Request'`.
- `User`: add `koifindApplications()`.
- `PaymentTransaction`: add `TYPE_BOUNTY = 'bounty'`.
- `RevenueEntry`: add `BOUNTY = 'bounty'`.

### 4. Workflow service

`App\Services\KoifindWorkflowService` (shared by user/admin controllers):

**Invariants:**
- At most one `accepted` application per request; when request is `assigned`/`in_progress`, the accepted application (if any) belongs to `agent_id`; other pending applications are rejected.
- `completed`/`cancelled` retain `agent_id` and accepted application as history; pending applications are rejected.
- Reset to `pending` clears `agent_id`/`assigned_at`/`completed_at`/`cancelled_at` and moves the accepted application back to `pending`.
- Reassignment rejects previously accepted applications not belonging to the new agent.
- When a negotiable request accepts/assigns an application with `offered_bounty`, the request's `bounty` becomes that offered amount (agreed bounty).

**Methods:**
- `apply(KoifindRequest $request, User $hunter, array $data): KoifindApplication` — creates pending application (message, offered_bounty, completion_date).
- `acceptApplication(KoifindRequest $request, KoifindApplication $application): void` — transaction: accept application; reject other pending; set `agent_id`, `status = assigned`, `assigned_at = now()`; if request `bounty_negotiable` and application has `offered_bounty`, set `bounty = offered_bounty`.
- `rejectApplication(KoifindApplication $application): void` — status rejected.
- `assignAgent(KoifindRequest $request, User $agent, ?KoifindApplication $application = null): void` — active requests only (`pending`/`assigned`/`in_progress`), agent not owner; transaction: set `agent_id`, `status = assigned`, `assigned_at = now()`; reject accepted applications not belonging to new agent; if `$application` given, validate it belongs to request, belongs to agent, is pending, mark accepted; else accept any pending application by that agent; reject other pending; if negotiable and accepted application has offered_bounty, set request bounty.
- `cancel(KoifindRequest $request): void` — `status = cancelled`, `cancelled_at = now()`, reject pending applications, keep accepted/agent.
- `complete(KoifindRequest $request): void` — `status = completed`, `completed_at = now()`, reject pending, keep accepted/agent.
- `updateStatus(KoifindRequest $request, string $status): void` (admin override from any status):
  - `pending`: clear agent/assigned_at/completed_at/cancelled_at; accepted app → pending.
  - `assigned`/`in_progress`: require agent; set `assigned_at` if null; ensure that agent's application accepted if exists; reject other pending.
  - `completed`: set `completed_at` if null; reject pending.
  - `cancelled`: set `cancelled_at = now()`; reject pending.
- `addCandidate(KoifindRequest $request, array $data): KoifindCandidate` — create pending candidate; if request `assigned`, move to `in_progress`.
- `autoCancelOverdue(): int` — requests in `assigned`/`in_progress` having an accepted application with `completion_date < today`; call `cancel` on each; return count.
- `restrictedRequestForListing(Listing $listing, User $user): ?KoifindRequest` — first request owned by `$user` with `agent_id != $user->id`, `bounty_paid_at` null, status in `assigned`/`in_progress`/`completed`, and a candidate with `listing_id = $listing->id`.

Command `App\Console\Commands\AutoCancelOverdueKoifindRequests` signature `koifind:auto-cancel-overdue`, calls service, outputs count. Schedule in `routes/console.php`: `Schedule::command('koifind:auto-cancel-overdue')->dailyAt('00:10');`.

### 5. Validation

- `App\Http\Requests\KoiFindRequest`:
  - `bounty_negotiable`: nullable boolean.
  - `bounty`: required when `bounty_negotiable` is false; nullable otherwise; numeric; min 600; max 1,000,000. Message `bounty.min` = "Bounty must be at least ৳600."
  - Store: if negotiable, store `bounty = null`.
- Apply: `message` nullable|string|max:1000; `completion_date` required|date|after_or_equal:today; `offered_bounty` numeric|min:600|max:10000 and required when `$request->bounty_negotiable || $request->bounty === null`. For fixed-bounty requests, ignore/force `offered_bounty = null`.
- Candidate: `description` required|string|max:2000; `price` nullable|numeric|min:0|max:999999999; `address` nullable|string|max:255; `listing_id` nullable|integer with `Rule::exists('listings', 'id')->where(user_id = auth id, status = 'active')`.
- Admin bounty update: required numeric min 600; max 10000 when request `bounty_negotiable`, else 1,000,000.
- Admin assign: `agent_id` required exists users and not owner; optional `application_id` belongs to request, matches `agent_id`, pending; request active.
- Admin status update: status in `STATUSES`; `assigned`/`in_progress` require existing `agent_id`.

### 6. Routes

Public:
| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/jobs` | `jobs.index` | `JobFeedController@index` |
| GET | `/jobs/{slug}/{koifindRequest}` | `jobs.show` | `JobFeedController@show` — middleware `auth`, `verified` |

Auth + verified:
| Method | URI | Name | Action |
|---|---|---|---|
| POST | `/jobs/{koifindRequest}/apply` | `jobs.apply` | `JobFeedController@apply` |
| POST | `/jobs/{koifindRequest}/candidates` | `jobs.candidates.store` | `JobFeedController@storeCandidate` |

Dashboard (`auth`, `verified`, prefix `dashboard`, name `dashboard.`):
| Method | URI | Name | Action |
|---|---|---|---|
| GET | `/dashboard/koifind` | `dashboard.koifind.index` | redirect to `dashboard.koifind.posts` |
| GET | `/dashboard/koifind/post` | `dashboard.koifind.create` | `User\KoiFindController@create` |
| POST | `/dashboard/koifind` | `dashboard.koifind.store` | `User\KoiFindController@store` |
| GET | `/dashboard/koifind/posts` | `dashboard.koifind.posts` | `User\KoiFindController@posts` |
| GET | `/dashboard/koifind/offers` | `dashboard.koifind.offers` | `User\KoiFindController@offers` |
| POST | `/dashboard/koifind/{koifindRequest}/applications/{application}/accept` | `dashboard.koifind.applications.accept` | `User\KoiFindApplicationController@accept` |
| POST | `/dashboard/koifind/{koifindRequest}/applications/{application}/reject` | `dashboard.koifind.applications.reject` | `User\KoiFindApplicationController@reject` |
| POST | `/dashboard/koifind/{koifindRequest}/cancel` | `dashboard.koifind.cancel` | `User\KoiFindController@cancel` |
| POST | `/dashboard/koifind/{koifindRequest}/complete` | `dashboard.koifind.complete` | `User\KoiFindController@complete` |
| POST | `/dashboard/koifind/{koifindRequest}/bounty/checkout` | `dashboard.koifind.bounty.checkout` | `User\KoiFindBountyController@checkout` |
| POST | `/dashboard/koifind/{koifindRequest}/contact-hunter` | `dashboard.koifind.contact-hunter` | `User\KoiFindController@contactHunter` |
| GET | `/dashboard/koifind/{koifindRequest}` | `dashboard.koifind.show` | `User\KoiFindController@show` |

Static routes (`/post`, `/posts`, `/offers`) must be registered before `/dashboard/koifind/{koifindRequest}`.

Admin (existing role gate for reads; mutations permission-gated):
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

### 7. Public `/jobs` index

- `JobFeedController@index`: schema guard; pending only; `withCount('applications')`; paginate 12 with query string.
- Filters: `q` (title/area/notes), `listing_type`, `bedrooms`, `area` (preferred_area LIKE), `min_budget`/`max_budget` (null-safe overlap), `min_bounty`/`max_bounty`, `sort` (`latest`, `bounty_high`, `bounty_low`).
- View `resources/views/jobs/index.blade.php`: page head + count + Post a Request CTA (auth → create, guest → login); filter sidebar (Alpine mobile toggle like `/search`); `x-jobs.card` grid; pagination; empty state; guest notice "Login to view job details and apply."
- `x-jobs.card` shows title, area, listing type/bedrooms, budget range, bounty (fixed ৳ amount, negotiable label, or "Negotiable"), posted date; link per Section 1.

### 8. Job detail (`jobs.show`, auth + verified)

`JobFeedController@show`: schema guard; 404 cancelled or slug mismatch; loads `user`, `agent`, `candidates.listing`, `applications`; computes `$isOwner`, `$myApplication`, `$isAssignedHunter`, `$relatedJobs` (other pending, same preferred_area first, latest, limit 4), `$myListings` (viewer's active listings for candidate form), `$gateways` (available gateways for bounty checkout).

View `resources/views/jobs/show.blade.php`:
- Breadcrumb Home / Job Feed / title; gradient hero with status/type badges and title; key facts (Listing Type, Bedrooms, Preferred Area, Preferred Move-in Date, Budget, Bounty); Requirements; Assigned Hunter (name only); candidate listings (owner and assigned hunter see details/actions; other users do not see applicants/candidates); Similar Job Posts (`x-jobs.card`, hidden when empty).
- Sticky sidebar:
  - Bounty box (fixed/negotiable/agreed; "Negotiable" if unset).
  - Owner: "This is your request", links to `dashboard.koifind.show` and `dashboard.koifind.offers`.
  - Pending non-owner without application: Apply form (message, completion_date, offered_bounty shown when negotiable/legacy-null).
  - Pending non-owner with application: application status + offered bounty/completion date.
  - Assigned/in-progress + viewer is assigned hunter: assigned notice, candidate form (description, price, address, own active listing select), own candidates list.
  - Assigned/in-progress + other user: "This job has been assigned to another hunter."
  - Completed: "This job has been completed."
- For owner candidate cards with listing: if `bounty_paid_at` null → "Pay Bounty & Unlock Owner Contact" form (gateway select + candidate_id) and "Message Hunter" form; if paid → owner contact unlocked notice + link to listing; always "Message Hunter" when agent exists.
- Public page never shows applicant identities or seeker contact.

`JobFeedController@apply`: schema guard; 403 owner; request must be pending; duplicate redirects back with validation error; validate; workflow `apply`; redirect `jobs.show` success.
`JobFeedController@storeCandidate`: schema guard; 403 unless `agent_id === Auth::id()`; request status `assigned`/`in_progress`; validate; workflow `addCandidate`; redirect `jobs.show` success.

### 9. Dashboard pages

- `dashboard.koifind.index` → redirect `dashboard.koifind.posts`.
- **Post Request** (`dashboard.koifind.create`, `dashboard/koifind/create.blade.php`): standalone form: title, property type, listing type, budget min/max, bedrooms, preferred area, preferred date, requirements, bounty type toggle (Fixed / Negotiable), fixed bounty input (`min="600"`, required when fixed) with hint "Minimum ৳600"; negotiable hint "Hunters will offer ৳600–৳10,000 with their application." Submits to `dashboard.koifind.store`; redirects to `dashboard.koifind.show`.
- **My Posts** (`dashboard.koifind.posts`, `dashboard/koifind/posts.blade.php`): own requests `withCount(['applications','candidates'])`, optional status filter, newest first, paginate 10; title, status, bounty (fixed/negotiable/agreed/paid badge), budget, counts, created date, Manage → show, Cancel/Complete when allowed; CTA "Post a New Request" and link to Manage Offers.
- **Manage Offers** (`dashboard.koifind.offers`, `dashboard/koifind/offers.blade.php`): applications on owner's requests `with(['koifindRequest','user'])`, newest first, paginate 15; filters status/q; row shows job link, hunter name/email, pitch, offered bounty (when any), completion date, status, applied date, Accept/Reject when request pending and app pending.
- **Owner detail** (`dashboard.koifind.show`): bounty/negotiable/paid status, applications list (hunter, pitch, offered bounty, completion date, status, Accept/Reject), assigned hunter, Cancel/Complete, candidates list with listing links and pay-bounty/message-hunter actions, contact-hunter form.
- Sidebar: child item support (`'child' => true`, active pattern string/array) under KoiFind parent (`dashboard.koifind.posts`, active `dashboard.koifind.*`): Post Request (`dashboard.koifind.create`), My Posts (`dashboard.koifind.posts`), Manage Offers (`dashboard.koifind.offers`).
- `User\KoiFindController@contactHunter`: owner only; requires agent; validates `body` required max 2000, optional `candidate_id` belongs to request; creates/finds conversation between owner and agent (listing_id = candidate listing id or null), creates message, redirects `dashboard.messages.show`. Fix `ConversationController@store` to null-safe `$conversation->listing?->user_id`.

### 10. Bounty payment and contact gating

**Payment:**
- `PaymentService::checkoutBounty(User $user, KoifindRequest $request, string $gatewayKey, ?string $ip = null): array`:
  - Validation errors: request cancelled; `bounty_paid_at` already set ("The bounty for this request has already been paid."); `bounty` null/≤0 ("Set an agreed bounty before paying."); no candidate with `listing_id` ("No listed property has been offered on this request yet.").
  - Creates `PaymentTransaction` type `bounty`, payable `KoifindRequest`, amount = request `bounty`, currency BDT, status PENDING, description "KoiFind bounty for {title}", metadata `koifind_request_id`, `candidate_listing_ids`; initiates via available gateway.
- `User\KoiFindBountyController@checkout` (`HandlesPaymentInitiation`): owner only (403), schema guard, validate `gateway` in available gateway keys, optional `candidate_id` belongs to request, call `checkoutBounty`, return initiation response.
- `PaymentService::fulfillBounty(PaymentTransaction $payment)`:
  - Idempotent (return if request already paid by another payment or same payment id).
  - Request: `bounty_paid_at = now()`, `bounty_payment_id = payment->id`, `paid_bounty_amount = payment->amount`.
  - For each candidate `listing_id` (distinct): `ContactUnlock::firstOrCreate(['user_id' => payment->user_id, 'lead_id' => listingId], ['credits_used' => 0, 'contact_type' => 'koifind_bounty'])`.
- `PaymentService::fulfill` match includes `TYPE_BOUNTY`; `revenueSource` maps `TYPE_BOUNTY` → `RevenueEntry::BOUNTY`; `recordRevenue` already runs for callbacks/mark-paid.

**Listing contact gating:**
- `ListingController@show`: compute `$koifindRestriction = Auth::check() ? $workflow->restrictedRequestForListing($listing, Auth::user()) : null;` pass to view.
- `ListingController@unlockContact`: if restriction exists and contact not already unlocked → 403 JSON `['success' => false, 'message' => 'This property was offered through your KoiFind request. Pay the bounty to unlock owner contact or message your hunter.']` before credit deduction.
- `ConversationController@start`: if restriction exists → back with errors `['message' => same text]`.
- `resources/views/listings/show.blade.php`: when `$koifindRestriction && ! $contactUnlocked`, replace unlock button and "Message Owner" form with a notice card linking to `jobs.show` for that request, explaining to pay the bounty or message the hunter. Assigned hunter (agent_id = viewer) is not restricted. After bounty payment, `ContactUnlock` exists so `$contactUnlocked` is true and contact is shown.

### 11. Admin controls

- Index: `withCount(['candidates','applications'])`; show bounty (fixed/negotiable/agreed/paid), applicant count; keep status tabs/search/pagination.
- Show: load `applications.user`, `candidates.listing`, `shortlists`, `user`, `agent`, Agent-role users; overview with bounty/paid; Applications/Offers section with hunter, pitch, offered bounty, completion date, status, Accept/Reject; Admin Controls card: assign hunter (applicant or Agent-role user), status select, bounty update (max 10000 if negotiable else 1,000,000), delete with confirm; candidates/shortlists read-only.
- Controller methods: accept/reject (belongs to request, state checks, workflow), assign (validation, workflow), updateStatus (validation, workflow), updateBounty, destroy (cascade, redirect index).
- Permissions as Section 6.

### 12. Tests

- Update `tests/Feature/KoiFindTest.php`: bounty fields/validation (fixed/negotiable, min 600, max), sidebar links, index redirect, posts/offers/create pages, owner accept/reject/cancel/complete, admin controls/permissions, contact hunter.
- New `tests/Feature/JobFeedTest.php`: homepage card URLs guest vs auth, See More Jobs `/jobs`, subtitle, card title/bounty; `/jobs` filters/search/pending-only/guest card links; detail auth redirect, slug/cancelled 404, similar jobs; apply validation (completion date, offered bounty required/range for negotiable), owner/duplicate/non-pending; candidate submission (assigned hunter only, active owned listing, first moves to in_progress); contact gating (unlock/message owner blocked for seeker before payment, allowed for hunter, allowed after payment); bounty checkout + callback (type bounty, amount, paid fields, ContactUnlock rows, revenue entry, idempotent callback, non-owner forbidden); contact-hunter conversation; auto-cancel command (overdue assigned/in_progress cancelled, pending apps rejected, not-due/completed untouched); admin controls (accept/reject, assign applicant/agent/mismatch, status transitions, bounty validation, delete cascade, permission enforcement).
- `HomepageDynamicSectionsTest` remains green.
- Full suite + Pint on touched files; final curated commit (no push).

### 13. Documentation updates

Update `project_info.md`, `PROJECT_TRACKING` top-level docs (STATUS, CHANGELOG, FEATURE_MATRIX, DATABASE, API, TESTS, DECISIONS, ISSUES, NEXT_TASK, ROADMAP, REMAINING_PHASES_ROADMAP, AUDIT_AND_COMPLETION_NOTES, ARCHITECTURE, CODEBASE_AUDIT md/json, SECURITY_AUDIT, ENVIRONMENT/DEPLOYMENT where schedule/commands apply) and relevant `AI_PHASES` docs (PHASE-01, 02, 03, 04, 05, 06, and any other file mentioning KoiFind) to reflect the new routes, tables, payment type, schedule, dashboard/admin pages, and test counts.
