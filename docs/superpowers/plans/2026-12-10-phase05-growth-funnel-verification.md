# Phase 05 Completion — Growth, Funnel & Paid Verification Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Close the three deferred Phase 05 spec areas — growth mechanics (referrals, promo codes, UTM/campaign attribution), the critical-funnel analytics store, and paid KYC verification tiers — plus contribution-margin reporting.

**Architecture:** Three independent modules riding the existing payment spine (`PaymentService::checkout*` → `PaymentTransaction` → `fulfill*` → `recordRevenue`). Growth owns its own tables and routes rewards through `CreditService`; Funnel owns one append-only table written by a non-throwing recorder; Verification adds one payment type. No module reads another's internals.

**Tech Stack:** Laravel 11 (PHP 8.2+), Spatie laravel-permission, Pest-less PHPUnit feature tests on sqlite `:memory:`, Blade components, `vendor\bin\pint`.

**Spec:** `docs/superpowers/specs/2026-12-10-phase05-growth-funnel-verification-design.md` — the plan argues from the spec, so the spec travels with it. Upstream authority: `AI_PHASES/PHASE-05-MONETIZATION-PAYMENTS-GROWTH.md`.

## Global Constraints

- Payment spine must be reused, never forked: `PaymentService::checkout*()` → `PaymentTransaction` → `fulfill*()` → `recordRevenue()`; callbacks arrive signed at `PaymentCallbackController`.
- Admin routes sit inside `Route::middleware(['auth', 'role:Admin|Super Admin'])->prefix('admin')->name('admin.')` (`routes/web.php:348`).
- Permission pattern: add the name to the `$permissions` array in `database/seeders/RoleSeeder.php`; Super Admin receives all, Admin receives all except `manage roles`. Gate routes with `can:<permission>`.
- Tests do **not** run seeders by default (RefreshDatabase migrates only). Tests that need permissions must `Permission::firstOrCreate` and `$role->syncPermissions` themselves; tests that need seed data call `$this->seed(SomeSeeder::class)`.
- Task 2 adds `makeAdmin(?string $permission = null)` and `makeAdminWithPermission(string $permission)` to `tests/Concerns/CreatesDashboardFixtures.php`. **Every test class that calls `verifiedUser()`, `publishedListing()`, `makeAdmin()` or `makeAdminWithPermission()` must add `use CreatesDashboardFixtures;` to itself** — in this plan that is Tasks 3, 4, 5, 6, 7, 8, 9, 10, 12, 13, 14 and 15 (Task 14's `ContributionMarginTest` and Task 13's `FunnelAnalyticsTest` included). `makeAdmin()` grants only the `Admin` role; `makeAdminWithPermission()` grants the role plus the named permission. Tests that do not use the trait (e.g. `VerificationKycTest`) keep their own local helpers.
- Baseline: **293 tests / 952 assertions** passing at `b21e509`, `vendor\bin\pint --test` clean. The suite must stay **green** after every task and must never drop below the baseline count — totals grow as each task adds its tests (expected final: 293 + 66 = 359 tests).
- Never write funnel events to `activity_logs` — that table is the signed-in-user security feed and funnel events include anonymous visitors.
- Free document verification behaviour is preserved bit-for-bit, including `nid` approval setting `profile.nid_verified_at` (`AdminVerificationController.php:66`).
- `rg` is unavailable; use `Select-String` or the grep tool. PowerShell 5.1 — no `&&`, use `; if ($?) { }`.

## Review Focus

Each line is an input class or failure mode the spec implies. The owning task carries the test that pins it.

1. **Price edited between checkout initiation and callback fulfilment.** A reasonable person expects the amount charged to be the amount they agreed to. Owning task: Task 3 — test asserts fulfilment books `$payment->amount`, not a re-read of `VerificationType::price`.
2. **Promo reservation released after the code has since expired or been deactivated.** A reasonable person expects their slot back regardless of the code's current state. Owning task: Task 10 — test expires the code between reserve and release, then asserts `redemptions_count` decremented and status `released`.
3. **Concurrent checkouts against one promo code.** A reasonable person expects `max_redemptions` never exceeded. Owning task: Task 10 — test reserves to the limit, then asserts the next reservation is rejected.
4. **Funnel recorder failure during a real user action.** A reasonable person expects a listing view or checkout to succeed even if analytics is down. Owning task: Task 12 — test makes the recorder throw, then asserts the host request still returns 200 and no event row exists.
5. **Admin without the pricing/promo permission attempting a mutating verb.** A reasonable person expects every verb denied, not just the first. Owning task: Tasks 2 and 9 — each test hits all mutating routes for the unauthorised admin.

---

### Task 1: Verification pricing foundation

**Files:**
- Create: `database/migrations/2026_12_10_000007_add_price_and_kind_to_verification_types_table.php`
- Modify: `app/Models/VerificationType.php:12-26` (fillable, casts, constants)
- Modify: `database/seeders/VerificationTypeSeeder.php:12-37`
- Test: `tests/Feature/VerificationPricingTest.php`

**Interfaces:**
- Produces: `VerificationType::KIND_TIER = 'tier'`, `VerificationType::KIND_DOCUMENT = 'document'`; columns `price` (decimal 10,2, default 0) and `kind` (enum `tier|document`, default `document`); seeded tier slugs `phone`, `tenant`, `owner`, `property`, `physical`.

- [ ] **Step 1: Write the failing test**

```php
public function test_verification_types_carry_price_and_kind(): void
{
    $this->seed(VerificationTypeSeeder::class);

    $phone = VerificationType::where('slug', 'phone')->sole();
    $this->assertSame(VerificationType::KIND_TIER, $phone->kind);
    $this->assertSame('0.00', $phone->price);

    $expected = ['tenant' => '149.00', 'owner' => '149.00', 'property' => '399.00', 'physical' => '699.00'];
    foreach ($expected as $slug => $price) {
        $type = VerificationType::where('slug', $slug)->sole();
        $this->assertSame(VerificationType::KIND_TIER, $type->kind, $slug);
        $this->assertSame($price, $type->price, $slug);
    }

    foreach (['nid', 'passport', 'trade_license', 'tin'] as $slug) {
        $type = VerificationType::where('slug', $slug)->sole();
        $this->assertSame(VerificationType::KIND_DOCUMENT, $type->kind, $slug);
        $this->assertSame('0.00', $type->price, $slug);
    }
}

public function test_property_tier_declares_owner_nid_and_trade_license_evidence(): void
{
    $this->seed(VerificationTypeSeeder::class);

    $property = VerificationType::where('slug', 'property')->sole();
    $this->assertSame(['owner_nid', 'trade_license?', 'property_tax_receipt', 'property_photos'], $property->required_documents);

    $owner = VerificationType::where('slug', 'owner')->sole();
    $this->assertSame(['nid', 'phone', 'geo_location', 'selfie', 'address_proof', 'trade_license?'], $owner->required_documents);
    $this->assertSame($owner->required_documents, VerificationType::where('slug', 'tenant')->sole()->required_documents);

    $this->assertSame([], VerificationType::where('slug', 'phone')->sole()->required_documents);
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=VerificationPricingTest`
Expected: FAIL — column `kind` does not exist / seeder has no `kind`.

- [ ] **Step 3: Create the migration adding `price` and `kind`**

`$table->decimal('price', 10, 2)->default(0)->after('description');`
`$table->enum('kind', ['tier', 'document'])->default('document')->after('price');`
Down: drop both columns. Add constants `KIND_TIER`/`KIND_DOCUMENT` to `VerificationType`, add `price` and `kind` to `$fillable`, add `'price' => 'decimal:2'` to `$casts`.

- [ ] **Step 4: Update the seeder**

Add the five tier rows from the spec table in design §7.3 (name/slug/kind/price/required_documents), then set `kind = document` on the four existing rows. Include a comment recording the spec's ৳699–999 band as operator guidance for `physical`. Use `updateOrCreate` keyed on `slug` so re-seeding is idempotent.

- [ ] **Step 5: Run test to verify it passes**

Run: `php artisan test --filter=VerificationPricingTest`
Expected: PASS (2 tests)

- [ ] **Step 6: Commit**

```bash
git add database/migrations/2026_12_10_000007_add_price_and_kind_to_verification_types_table.php app/Models/VerificationType.php database/seeders/VerificationTypeSeeder.php tests/Feature/VerificationPricingTest.php
git commit -m "feat(verification): add price and kind to verification types"
```

---

### Task 2: Admin verification price editing

**Files:**
- Create: `app/Http/Controllers/Admin/AdminVerificationTypeController.php`
- Create: `resources/views/admin/verification-types/index.blade.php`
- Modify: `routes/web.php` (inside the admin group, near line 389)
- Modify: `database/seeders/RoleSeeder.php:66-75` (add `manage verification pricing` to `$permissions`)
- Modify: `tests/Concerns/CreatesDashboardFixtures.php` (add the two shared admin helpers)
- Test: `tests/Feature/AdminVerificationTypeTest.php`

**Interfaces:**
- Consumes: `VerificationType::KIND_TIER`, `KIND_DOCUMENT`, `price`, `kind` (Task 1).
- Produces: `GET /admin/verification-types` named `admin.verification-types.index`; `PATCH /admin/verification-types/{verificationType}` named `admin.verification-types.update`; permission `manage verification pricing`; trait helpers `CreatesDashboardFixtures::makeAdmin(?string $permission = null)` and `::makeAdminWithPermission(string $permission)`, reused by Tasks 3, 4, 5, 6, 7, 8, 9, 10, 12, 13, 14 and 15.

- [ ] **Step 1: Add the shared admin helpers to the fixtures trait**

Add to `tests/Concerns/CreatesDashboardFixtures.php`, with `use Spatie\Permission\Models\Permission;` and `use Spatie\Permission\Models\Role;` at the top:

```php
protected function makeAdmin(?string $permission = null): User
{
    $admin = $this->verifiedUser();
    $role = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web'], ['slug' => 'admin']);

    if ($permission !== null) {
        Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        $role->syncPermissions([$permission]);
    }

    $admin->assignRole($role);

    return $admin;
}

protected function makeAdminWithPermission(string $permission): User
{
    return $this->makeAdmin($permission);
}
```

- [ ] **Step 2: Write the failing test**

```php
public function test_index_lists_types_grouped_by_kind(): void
{
    $this->seed(VerificationTypeSeeder::class);

    $this->actingAs($this->makeAdminWithPermission('manage verification pricing'))
        ->get('/admin/verification-types')
        ->assertOk()
        ->assertSee('Owner Verified')
        ->assertSee('National ID (NID)');
}

public function test_granted_admin_can_change_a_price(): void
{
    $this->seed(VerificationTypeSeeder::class);
    $owner = VerificationType::where('slug', 'owner')->sole();

    $this->actingAs($this->makeAdminWithPermission('manage verification pricing'))
        ->patch('/admin/verification-types/'.$owner->id, ['price' => 249])
        ->assertRedirect();

    $this->assertSame('249.00', $owner->fresh()->price);
}

public function test_admin_without_the_permission_is_denied_every_mutating_verb(): void
{
    $this->seed(VerificationTypeSeeder::class);
    $owner = VerificationType::where('slug', 'owner')->sole();
    $admin = $this->makeAdmin();

    $this->actingAs($admin)->get('/admin/verification-types')->assertForbidden();
    $this->actingAs($admin)->patch('/admin/verification-types/'.$owner->id, ['price' => 1])->assertForbidden();
    $this->actingAs($admin)->patch('/admin/verification-types/'.$owner->id, ['is_active' => false])->assertForbidden();

    $this->assertSame('149.00', $owner->fresh()->price);
    $this->assertTrue($owner->fresh()->is_active);
}

public function test_price_change_does_not_touch_existing_verifications(): void
{
    $this->seed(VerificationTypeSeeder::class);
    $owner = VerificationType::where('slug', 'owner')->sole();
    $verification = Verification::create([
        'user_id' => User::factory()->create()->id,
        'verification_type_id' => $owner->id,
        'status' => 'pending',
        'metadata' => ['payment_amount' => '149.00'],
    ]);

    $this->actingAs($this->makeAdminWithPermission('manage verification pricing'))
        ->patch('/admin/verification-types/'.$owner->id, ['price' => 999]);

    $this->assertSame('149.00', $verification->fresh()->metadata['payment_amount']);
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=AdminVerificationTypeTest`
Expected: FAIL — 404, route not defined.

- [ ] **Step 3: Add the permission, routes, controller and view**

Add `manage verification pricing` to `$permissions` in `RoleSeeder` under the Financial block. Register both routes inside the admin group, each carrying `->middleware('can:manage verification pricing')` — a plain `Admin` without that permission gets 403 on the page as well as on PATCH (the brief's test 3 binds here).

`AdminVerificationTypeController::index(Request $request): View` returns `view('admin.verification-types.index', ['types' => VerificationType::orderBy('kind')->orderBy('name')->get()])`. (Order by `name`, **not** `sort_order` — `verification_types` has no `sort_order` column despite the model's `$fillable` listing it; verified against `2026_09_15_000006_create_services_rental_tables.php`.)

`AdminVerificationTypeController::update(Request $request, VerificationType $verificationType): RedirectResponse` validates `price => ['required','numeric','min:0','max:99999']` and `is_active => ['boolean']`, updates, redirects back with success.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --filter=AdminVerificationTypeTest`
Expected: PASS (4 tests)

- [ ] **Step 5: Run the full suite**

Run: `php artisan test`
Expected: PASS — 297+ passed, no regressions.

- [ ] **Step 6: Commit**

```bash
git add database/seeders/RoleSeeder.php routes/web.php app/Http/Controllers/Admin/AdminVerificationTypeController.php resources/views/admin/verification-types tests/Concerns/CreatesDashboardFixtures.php tests/Feature/AdminVerificationTypeTest.php
git commit -m "feat(admin): allow admins to edit verification prices"
```

---

### Task 3: Paid verification checkout

**Files:**
- Modify: `app/Models/PaymentTransaction.php:28-32` (add `TYPE_VERIFICATION`)
- Modify: `app/Models/RevenueEntry.php:12-16` (add `VERIFICATION`)
- Modify: `app/Services/PaymentService.php` — `checkoutVerification()`, `fulfillVerification()`, `revenueSource()`, `fulfill()`, `refund()`
- Modify: `app/Http/Controllers/User/VerificationController.php` (checkout action)
- Modify: `routes/web.php` (dashboard group)
- Test: `tests/Feature/VerificationCheckoutTest.php`

**Interfaces:**
- Consumes: `VerificationType::KIND_TIER`, `price` (Task 1).
- Produces:
  - `PaymentTransaction::TYPE_VERIFICATION = 'verification'`
  - `RevenueEntry::VERIFICATION = 'verification'`
  - `PaymentService::checkoutVerification(User $user, VerificationType $type, string $gatewayKey, ?string $ip = null): array` returning `['transaction' => PaymentTransaction, 'initiation' => array]`
  - `PaymentService::fulfillVerification(PaymentTransaction $payment): void`
  - `POST /dashboard/verification/{verificationType}/checkout` named `dashboard.verification.checkout`
  - `Verification.metadata.payment_order_id` set on fulfilment

- [ ] **Step 1: Write the failing test**

```php
protected function fakeCallbackUrl(PaymentTransaction $payment): string
{
    return URL::temporarySignedRoute('payments.callback', now()->addMinutes(10), [
        'gateway' => 'fake',
        'order_id' => $payment->order_id,
    ]);
}

public function test_paid_tier_creates_a_pending_transaction_at_the_seeded_price(): void
{
    $this->seed(VerificationTypeSeeder::class);
    $user = $this->verifiedUser();
    $owner = VerificationType::where('slug', 'owner')->sole();

    $this->actingAs($user)->post('/dashboard/verification/'.$owner->id.'/checkout', ['gateway' => 'fake'])
        ->assertRedirect();

    $payment = PaymentTransaction::sole();
    $this->assertSame('149.00', $payment->amount);
    $this->assertSame(PaymentTransaction::PENDING, $payment->status);
    $this->assertSame(PaymentTransaction::TYPE_VERIFICATION, $payment->type);
    $this->assertSame($owner->id, $payment->payable_id);
    $this->assertSame(0, Verification::count());
}

public function test_successful_callback_creates_exactly_one_verification_and_revenue_entry(): void
{
    $this->seed(VerificationTypeSeeder::class);
    $user = $this->verifiedUser();
    $owner = VerificationType::where('slug', 'owner')->sole();

    $this->actingAs($user)->post('/dashboard/verification/'.$owner->id.'/checkout', ['gateway' => 'fake']);
    $payment = PaymentTransaction::sole();

    $url = $this->fakeCallbackUrl($payment);
    $this->actingAs($user)->get($url)->assertRedirect();
    $this->actingAs($user)->get($url)->assertRedirect();

    $this->assertSame(1, Verification::count());
    $this->assertSame(1, RevenueEntry::where('source', RevenueEntry::VERIFICATION)->count());
    $this->assertSame(PaymentTransaction::SUCCESS, $payment->fresh()->status);
    $this->assertSame('pending', Verification::sole()->status);
    $this->assertSame($payment->order_id, Verification::sole()->metadata['payment_order_id']);
}

public function test_fulfilment_books_the_amount_agreed_at_checkout_not_the_current_price(): void
{
    $this->seed(VerificationTypeSeeder::class);
    $user = $this->verifiedUser();
    $owner = VerificationType::where('slug', 'owner')->sole();

    $this->actingAs($user)->post('/dashboard/verification/'.$owner->id.'/checkout', ['gateway' => 'fake']);
    $payment = PaymentTransaction::sole();

    $owner->update(['price' => 999]);

    $this->actingAs($user)->get($this->fakeCallbackUrl($payment));

    $this->assertSame('149.00', $payment->fresh()->amount);
    $this->assertSame('149.00', RevenueEntry::sole()->gross_amount);
}

public function test_free_phone_tier_creates_no_transaction(): void
{
    $this->seed(VerificationTypeSeeder::class);
    $phone = VerificationType::where('slug', 'phone')->sole();

    $this->actingAs($this->verifiedUser())
        ->post('/dashboard/verification/'.$phone->id.'/checkout', ['gateway' => 'fake'])
        ->assertSessionHasErrors('type');

    $this->assertSame(0, PaymentTransaction::count());
}

public function test_document_kind_cannot_be_purchased(): void
{
    $this->seed(VerificationTypeSeeder::class);
    $nid = VerificationType::where('slug', 'nid')->sole();

    $this->actingAs($this->verifiedUser())
        ->post('/dashboard/verification/'.$nid->id.'/checkout', ['gateway' => 'fake'])
        ->assertSessionHasErrors('type');

    $this->assertSame(0, PaymentTransaction::count());
}

public function test_refunding_a_pending_verification_expires_it(): void
{
    $this->seed(VerificationTypeSeeder::class);
    $admin = $this->makeAdmin();
    $user = $this->verifiedUser();
    $owner = VerificationType::where('slug', 'owner')->sole();

    $this->actingAs($user)->post('/dashboard/verification/'.$owner->id.'/checkout', ['gateway' => 'fake']);
    $payment = PaymentTransaction::sole();
    $this->actingAs($user)->get($this->fakeCallbackUrl($payment));
    $verification = Verification::sole();

    $this->actingAs($admin)->post('/admin/finance/payments/'.$payment->id.'/refund', [
        'amount' => 149,
        'reason' => 'test',
    ])->assertRedirect();

    $this->assertSame('expired', $verification->fresh()->status);
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=VerificationCheckoutTest`
Expected: FAIL — `TYPE_VERIFICATION` undefined / route 404.

- [ ] **Step 3: Implement the payment integration**

Add `TYPE_VERIFICATION = 'verification'` to `PaymentTransaction`, `VERIFICATION = 'verification'` to `RevenueEntry`. Add `checkoutVerification()` modelled on `checkoutPromotion()` (`PaymentService.php:102-140`), aborting with `ValidationException::withMessages(['type' => ...])` when `$type->kind !== VerificationType::KIND_TIER` or `(float) $type->price <= 0`. Add `fulfillVerification()` modelled on `fulfillPromotion()` (`PaymentService.php:445-496`), guarded by `Verification::where('payment_transaction_id', $payment->id)->exists()`. Add both match arms. In `refund()`, after a successful refund, if the payable is a `Verification` still `pending`, set `status = 'expired'`.

- [ ] **Step 4: Add the checkout route and controller action**

`VerificationController::checkout(Request $request, VerificationType $verificationType, PaymentService $payments): RedirectResponse` — calls `checkoutVerification()`, then redirects to `$initiation['redirect']` (mirror how `CreditController::checkout` / `ListingPromotionController::checkout` return the gateway initiation; read one of them first and match its exact shape).

- [ ] **Step 5: Run test to verify it passes**

Run: `php artisan test --filter=VerificationCheckoutTest`
Expected: PASS (6 tests)

- [ ] **Step 6: Run the full suite**

Run: `php artisan test`
Expected: PASS — no regressions in `VerificationKycTest` (12 tests) or `AdminFinanceTest`.

- [ ] **Step 7: Commit**

```bash
git add app/Models/PaymentTransaction.php app/Models/RevenueEntry.php app/Services/PaymentService.php app/Http/Controllers/User/VerificationController.php routes/web.php tests/Feature/VerificationCheckoutTest.php
git commit -m "feat(verification): add paid tier checkout with idempotent fulfilment"
```

---

### Task 4: SMS driver and phone OTP

**Files:**
- Create: `app/Sms/Contracts/SmsGateway.php`
- Create: `app/Sms/SmsManager.php`
- Create: `app/Sms/Drivers/LogSmsDriver.php`
- Create: `app/Sms/Drivers/FakeSmsDriver.php`
- Create: `config/sms.php`
- Create: `database/migrations/2026_12_10_000008_create_phone_otps_table.php`
- Create: `app/Models/PhoneOtp.php`
- Create: `app/Services/PhoneVerificationService.php`
- Create: `app/Http/Controllers/User/PhoneVerificationController.php`
- Modify: `routes/web.php` (dashboard group)
- Test: `tests/Feature/PhoneOtpTest.php`

**Interfaces:**
- Produces:
  - `App\Sms\Contracts\SmsGateway::send(string $phone, string $message): void`
  - `App\Sms\SmsManager` driver names `log`, `fake`
  - `PhoneVerificationService::send(User $user, string $phone): void`
  - `PhoneVerificationService::verify(User $user, string $phone, string $code): bool`
  - `POST /dashboard/verification/phone/send` named `dashboard.verification.phone.send`
  - `POST /dashboard/verification/phone/verify` named `dashboard.verification.phone.verify`
  - Table `phone_otps` with hashed `code`, `expires_at`, `used_at`, `attempts`, `last_sent_at`

- [ ] **Step 1: Write the failing test**

```php
public function test_send_stores_a_hashed_code_and_delivers_through_the_fake_driver(): void
{
    $user = $this->verifiedUser();

    $this->actingAs($user)->post('/dashboard/verification/phone/send', ['phone' => '01712345678'])
        ->assertRedirect();

    $otp = PhoneOtp::sole();
    $plaintext = FakeSmsDriver::$lastCode;

    $this->assertSame($user->id, $otp->user_id);
    $this->assertSame('01712345678', $otp->phone);
    $this->assertNotNull($plaintext);
    $this->assertMatchesRegularExpression('/^\d{6}$/', $plaintext);
    $this->assertStringStartsWith('$2y$', $otp->code);   // stored as a bcrypt hash
    $this->assertNotSame($plaintext, $otp->code);         // plaintext is never persisted
    $this->assertNull($otp->used_at);

    $sent = FakeSmsDriver::$sent;
    $this->assertCount(1, $sent);
    $this->assertSame('01712345678', $sent[0]['phone']);
}

public function test_verify_marks_the_profile_phone_verified_and_invalidates_the_code(): void
{
    $user = $this->verifiedUser();

    $this->actingAs($user)->post('/dashboard/verification/phone/send', ['phone' => '01712345678']);
    $otp = PhoneOtp::sole();
    $code = FakeSmsDriver::$lastCode;

    $this->actingAs($user)->post('/dashboard/verification/phone/verify', [
        'phone' => '01712345678',
        'code' => $code,
    ])->assertRedirect();

    $this->assertNotNull($user->fresh()->profile->phone_verified_at);
    $this->assertSame('01712345678', $user->fresh()->profile->phone);
    $this->assertNotNull($otp->fresh()->used_at);
}

public function test_wrong_code_is_rejected_and_counts_as_an_attempt(): void
{
    $user = $this->verifiedUser();
    $this->actingAs($user)->post('/dashboard/verification/phone/send', ['phone' => '01712345678']);
    $otp = PhoneOtp::sole();

    $this->actingAs($user)->post('/dashboard/verification/phone/verify', [
        'phone' => '01712345678',
        'code' => '000000',
    ])->assertSessionHasErrors('code');

    $this->assertSame(1, $otp->fresh()->attempts);
    $this->assertNull($user->fresh()->profile->phone_verified_at);
}

public function test_expired_code_is_rejected(): void
{
    $user = $this->verifiedUser();
    $this->actingAs($user)->post('/dashboard/verification/phone/send', ['phone' => '01712345678']);
    $otp = PhoneOtp::sole();
    $code = FakeSmsDriver::$lastCode;

    PhoneOtp::query()->update(['expires_at' => now()->subMinute()]);

    $this->actingAs($user)->post('/dashboard/verification/phone/verify', [
        'phone' => '01712345678',
        'code' => $code,
    ])->assertSessionHasErrors('code');
}

public function test_resend_is_blocked_within_the_cooldown(): void
{
    $user = $this->verifiedUser();

    $this->actingAs($user)->post('/dashboard/verification/phone/send', ['phone' => '01712345678']);
    $this->actingAs($user)->post('/dashboard/verification/phone/send', ['phone' => '01712345678'])
        ->assertSessionHasErrors('phone');
}

public function test_sending_more_than_three_codes_in_fifteen_minutes_is_blocked(): void
{
    $user = $this->verifiedUser();

    foreach (range(1, 3) as $i) {
        PhoneOtp::create([
            'user_id' => $user->id,
            'phone' => '01712345678',
            'code' => Hash::make('000000'),
            'expires_at' => now()->addMinutes(5),
            'last_sent_at' => now()->subMinutes($i),
        ]);
    }

    $this->actingAs($user)->post('/dashboard/verification/phone/send', ['phone' => '01712345678'])
        ->assertSessionHasErrors('phone');
}
```

> Note for Step 1: `FakeSmsDriver::$lastCode` exposes the generated code to the test only — production drivers never expose it. Implement `FakeSmsDriver` with `public static array $sent = []` and `public static ?string $lastCode = null`, both reset in `setUp()`. Add `use Illuminate\Support\Facades\Hash;` to the test imports.

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=PhoneOtpTest`
Expected: FAIL — class `App\Sms\SmsManager` not found / route 404.

- [ ] **Step 3: Implement the SMS contract, manager and drivers**

`SmsGateway` interface with `send(string $phone, string $message): void`. `SmsManager extends Illuminate\Support\Manager` with `createLogDriver()` and `createFakeDriver()`, plus `driver(?string $name = null): SmsGateway`. `config/sms.php` mirrors `config/payments.php` shape: `'default' => env('SMS_DRIVER', 'log')`, `'drivers' => ['log' => [...], 'fake' => [...]]`, `'providers' => [...]` config-gated and unused this pass.

- [ ] **Step 4: Implement the migration, model and service**

`phone_otps`: `id`, `user_id` FK cascade, `phone` string, `code` string (bcrypt hash), `expires_at`, `used_at` nullable, `attempts` unsigned tinyint default 0, `last_sent_at`, `created_at` (no `updated_at`). Index `phone`.

`PhoneVerificationService::send()` enforces the 60s cooldown against `last_sent_at`, the 3-per-15-minutes cap by counting rows with `last_sent_at >= now()->subMinutes(15)`, generates a 6-digit code, stores `Hash::make($code)`, sets `expires_at = now()->addMinutes(5)`, and dispatches through `SmsManager`. `verify()` checks phone match, `used_at` null, `expires_at` future, `attempts < 5`, `Hash::check($code, $otp->code)`; on success sets `used_at`, updates the profile, and returns true.

- [ ] **Step 5: Add routes and controller**

Both routes behind `auth` + `verified` inside the dashboard group. Controller validates `phone` with `required|string|regex:/^01[3-9]\d{8}$/` and `code` with `required|string|size:6`.

- [ ] **Step 6: Run test to verify it passes**

Run: `php artisan test --filter=PhoneOtpTest`
Expected: PASS (6 tests)

- [ ] **Step 7: Run the full suite and Pint**

Run: `php artisan test; if ($?) { php vendor\bin\pint --test }`
Expected: PASS

- [ ] **Step 8: Commit**

```bash
git add app/Sms config/sms.php database/migrations/2026_12_10_000008_create_phone_otps_table.php app/Models/PhoneOtp.php app/Services/PhoneVerificationService.php app/Http/Controllers/User/PhoneVerificationController.php routes/web.php tests/Feature/PhoneOtpTest.php
git commit -m "feat(verification): add pluggable SMS driver and phone OTP"
```

---

### Task 5: Evidence upload for paid tiers

**Files:**
- Modify: `app/Http/Controllers/User/VerificationController.php`
- Modify: `resources/views/dashboard/verification.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/VerificationEvidenceTest.php`

**Interfaces:**
- Consumes: paid `Verification` rows with `metadata.payment_order_id` (Task 3), `VerificationType.required_documents` (Task 1).
- Produces: `POST /dashboard/verification/{verification}/evidence` named `dashboard.verification.evidence`; `VerificationDocument` rows for each uploaded file; `Verification.metadata.geo_lat`, `geo_lng`, `geo_address`.

- [ ] **Step 1: Write the failing test**

```php
public function test_evidence_can_only_be_attached_to_own_verification(): void
{
    Storage::fake('local');
    $type = VerificationType::create(['name' => 'Owner', 'slug' => 'owner', 'kind' => 'tier', 'price' => 149, 'is_active' => true]);
    $owner = $this->verifiedUser();
    $other = $this->verifiedUser();
    $verification = Verification::create([
        'user_id' => $owner->id,
        'verification_type_id' => $type->id,
        'status' => 'pending',
        'metadata' => ['payment_order_id' => 'TLK-TEST'],
    ]);

    $this->actingAs($other)
        ->post('/dashboard/verification/'.$verification->id.'/evidence', [
            'documents' => [UploadedFile::fake()->create('nid.jpg', 100, 'image/jpeg')],
        ])
        ->assertNotFound();

    $this->assertSame(0, VerificationDocument::count());
}

public function test_multi_file_evidence_is_stored_against_the_verification(): void
{
    Storage::fake('local');
    $type = VerificationType::create(['name' => 'Property', 'slug' => 'property', 'kind' => 'tier', 'price' => 399, 'is_active' => true,
        'required_documents' => ['owner_nid', 'trade_license?', 'property_tax_receipt', 'property_photos']]);
    $user = $this->verifiedUser();
    $verification = Verification::create([
        'user_id' => $user->id,
        'verification_type_id' => $type->id,
        'status' => 'pending',
        'metadata' => ['payment_order_id' => 'TLK-TEST'],
    ]);

    $this->actingAs($user)
        ->post('/dashboard/verification/'.$verification->id.'/evidence', [
            'documents' => [
                UploadedFile::fake()->create('owner-nid.jpg', 100, 'image/jpeg'),
                UploadedFile::fake()->create('tax.jpg', 100, 'image/jpeg'),
                UploadedFile::fake()->create('photo-1.jpg', 100, 'image/jpeg'),
            ],
        ])
        ->assertRedirect();

    $this->assertSame(3, VerificationDocument::where('verification_id', $verification->id)->count());
}

public function test_geolocation_is_recorded_on_the_verification(): void
{
    Storage::fake('local');
    $type = VerificationType::create(['name' => 'Owner', 'slug' => 'owner', 'kind' => 'tier', 'price' => 149, 'is_active' => true]);
    $user = $this->verifiedUser();
    $verification = Verification::create([
        'user_id' => $user->id,
        'verification_type_id' => $type->id,
        'status' => 'pending',
        'metadata' => ['payment_order_id' => 'TLK-TEST'],
    ]);

    $this->actingAs($user)
        ->post('/dashboard/verification/'.$verification->id.'/evidence', [
            'documents' => [UploadedFile::fake()->create('nid.jpg', 100, 'image/jpeg')],
            'geo_lat' => 23.8103,
            'geo_lng' => 90.4125,
            'geo_address' => 'Gulshan 1, Dhaka',
        ]);

    $metadata = $verification->fresh()->metadata;
    $this->assertSame(23.8103, (float) $metadata['geo_lat']);
    $this->assertSame(90.4125, (float) $metadata['geo_lng']);
    $this->assertSame('Gulshan 1, Dhaka', $metadata['geo_address']);
}

public function test_evidence_requires_an_existing_verification(): void
{
    Storage::fake('local');
    $user = $this->verifiedUser();

    $this->actingAs($user)
        ->post('/dashboard/verification/999999/evidence', [
            'documents' => [UploadedFile::fake()->create('nid.jpg', 100, 'image/jpeg')],
        ])
        ->assertNotFound();
}

public function test_document_tiers_still_use_the_original_single_upload(): void
{
    Storage::fake('local');
    $type = VerificationType::create(['name' => 'NID', 'slug' => 'nid', 'kind' => 'document', 'price' => 0, 'is_active' => true]);
    $user = $this->verifiedUser();

    $this->actingAs($user)->post('/dashboard/verification/submit', [
        'verification_type_id' => $type->id,
        'document' => UploadedFile::fake()->create('nid.pdf', 100, 'application/pdf'),
    ])->assertRedirect();

    $this->assertSame(1, Verification::count());
    $this->assertSame(1, VerificationDocument::count());
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=VerificationEvidenceTest`
Expected: FAIL — route 404.

- [ ] **Step 3: Implement the evidence endpoint**

`VerificationController::evidence(Request $request, Verification $verification)` — `abort_unless($verification->user_id === $request->user()->id, 404)`; validate `documents` as `required|array|min:1`, `documents.*` as `file|mimes:jpg,jpeg,png,pdf|max:5120`, plus optional `geo_lat`/`geo_lng` numeric and `geo_address` string. Store each file via `$file->store('verifications/'.$user->id, 'local')` and create a `VerificationDocument`. Merge geo fields into `metadata`. Redirect back with success.

- [ ] **Step 4: Update the verification view**

Render an evidence form on the verification page when the user has a pending tier verification: `<input type="file" name="documents[]" multiple>`, a geolocation button that fills hidden `geo_lat`/`geo_lng` via `navigator.geolocation`, and an address text field. Keep the existing single-file document form unchanged for `kind = document`.

- [ ] **Step 5: Run test to verify it passes**

Run: `php artisan test --filter=VerificationEvidenceTest`
Expected: PASS (5 tests)

- [ ] **Step 6: Run the full suite**

Run: `php artisan test`
Expected: PASS — `VerificationKycTest` unchanged at 12 tests.

- [ ] **Step 7: Commit**

```bash
git add app/Http/Controllers/User/VerificationController.php resources/views/dashboard/verification.blade.php routes/web.php tests/Feature/VerificationEvidenceTest.php
git commit -m "feat(verification): accept multi-file evidence with geolocation"
```

---

### Task 6: Self-declaration and verified badge

**Files:**
- Create: `database/migrations/2026_12_10_000009_create_self_declarations_table.php`
- Create: `app/Models/SelfDeclaration.php`
- Create: `app/Http/Controllers/User/SelfDeclarationController.php`
- Create: `resources/views/components/verified-badge.blade.php`
- Modify: `app/Models/User.php` (add `highestVerifiedTier()`)
- Modify: `app/Http/Controllers/Admin/AdminVerificationController.php` (review actions)
- Modify: `routes/web.php` (dashboard + admin groups)
- Modify: `resources/views/layouts/dashboard.blade.php` (sidebar entry)
- Test: `tests/Feature/SelfDeclarationTest.php`

**Interfaces:**
- Produces:
  - Table `self_declarations` (`user_id` unique, `document_path`, `status` `pending|approved|rejected`, `rejection_reason`, `reviewed_by`, `reviewed_at`)
  - `POST /dashboard/self-declaration` named `dashboard.self-declaration.store`
  - `POST /admin/self-declarations/{selfDeclaration}/approve` named `admin.self-declarations.approve`
  - `POST /admin/self-declarations/{selfDeclaration}/reject` named `admin.self-declarations.reject`
  - `User::highestVerifiedTier(): ?string` returning one of `physical|property|owner|tenant|phone` or null
  - `<x-verified-badge :user="$user" />` rendering nothing when `highestVerifiedTier()` is null

- [ ] **Step 1: Write the failing test**

```php
public function test_a_user_may_hold_only_one_self_declaration(): void
{
    Storage::fake('local');
    $user = $this->verifiedUser();

    $payload = ['document' => UploadedFile::fake()->create('declaration.pdf', 100, 'application/pdf')];
    $this->actingAs($user)->post('/dashboard/self-declaration', $payload)->assertRedirect();
    $this->actingAs($user)->post('/dashboard/self-declaration', $payload)->assertSessionHasErrors('document');

    $this->assertSame(1, SelfDeclaration::count());
}

public function test_admin_approval_grants_the_badge_and_rejection_does_not(): void
{
    Storage::fake('local');
    $admin = $this->makeAdminWithPermission('manage verifications');
    $user = $this->verifiedUser();
    $type = VerificationType::create(['name' => 'Owner', 'slug' => 'owner', 'kind' => 'tier', 'price' => 149, 'is_active' => true]);
    Verification::create(['user_id' => $user->id, 'verification_type_id' => $type->id, 'status' => 'approved', 'verified_at' => now()]);

    $this->actingAs($user)->post('/dashboard/self-declaration', [
        'document' => UploadedFile::fake()->create('declaration.pdf', 100, 'application/pdf'),
    ]);
    $declaration = SelfDeclaration::sole();

    $this->assertNull($user->fresh()->highestVerifiedTier());

    $this->actingAs($admin)->post('/admin/self-declarations/'.$declaration->id.'/approve')->assertRedirect();
    $this->assertSame('owner', $user->fresh()->highestVerifiedTier());

    $this->actingAs($admin)->post('/admin/self-declarations/'.$declaration->id.'/reject', [
        'rejection_reason' => 'Document is illegible.',
    ])->assertRedirect();
    $this->assertNull($user->fresh()->highestVerifiedTier());
}

public function test_badge_shows_the_highest_approved_tier_only(): void
{
    $user = $this->verifiedUser();
    $phone = VerificationType::create(['name' => 'Phone', 'slug' => 'phone', 'kind' => 'tier', 'price' => 0, 'is_active' => true]);
    $owner = VerificationType::create(['name' => 'Owner', 'slug' => 'owner', 'kind' => 'tier', 'price' => 149, 'is_active' => true]);

    Verification::create(['user_id' => $user->id, 'verification_type_id' => $phone->id, 'status' => 'approved', 'verified_at' => now()]);
    $this->assertSame('phone', $user->fresh()->highestVerifiedTier());

    Verification::create(['user_id' => $user->id, 'verification_type_id' => $owner->id, 'status' => 'approved', 'verified_at' => now()]);
    $this->assertSame('owner', $user->fresh()->highestVerifiedTier());
}

public function test_badge_component_renders_nothing_for_unverified_users(): void
{
    $user = $this->verifiedUser();

    $html = view('components.verified-badge', ['user' => $user])->render();
    $this->assertSame('', trim($html));
}

public function test_non_admin_cannot_review_a_declaration(): void
{
    Storage::fake('local');
    $user = $this->verifiedUser();
    $this->actingAs($user)->post('/dashboard/self-declaration', [
        'document' => UploadedFile::fake()->create('declaration.pdf', 100, 'application/pdf'),
    ]);
    $declaration = SelfDeclaration::sole();

    $this->actingAs($this->verifiedUser())
        ->post('/admin/self-declarations/'.$declaration->id.'/approve')
        ->assertForbidden();

    $this->assertSame('pending', $declaration->fresh()->status);
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=SelfDeclarationTest`
Expected: FAIL — table `self_declarations` missing / method not found.

- [ ] **Step 3: Implement the migration and model**

Create the table with `user_id` unique FK cascade, `document_path` string, `status` enum default `pending`, `rejection_reason` text nullable, `reviewed_by` FK nullable, `reviewed_at` timestamp nullable, `created_at`/`updated_at`. Add a `reviewed()` scope and `approve()`/`reject(string $reason, int $reviewerId)` methods that set status, reviewer and timestamp inside a transaction.

- [ ] **Step 4: Implement `User::highestVerifiedTier()`**

Return the slug of the approved `Verification` whose type is `kind = tier`, ordered by an explicit rank map `['physical' => 5, 'property' => 4, 'owner' => 3, 'tenant' => 2, 'phone' => 1]`, **but only when an approved `self_declarations` row also exists** — the declaration is the KYC gate described in design §7.3. Return null otherwise.

- [ ] **Step 5: Implement the controller, routes and component**

User store route behind `auth`+`verified`, validating `document => required|file|mimes:pdf,jpg,jpeg,png|max:5120` and rejecting when a row already exists (unique constraint plus a validation message). Admin approve/reject routes inside the admin group behind `can:manage verifications` (permission already exists in `RoleSeeder`). Component renders a small badge span with the tier label and a `title` attribute.

- [ ] **Step 6: Run test to verify it passes**

Run: `php artisan test --filter=SelfDeclarationTest`
Expected: PASS (5 tests)

- [ ] **Step 7: Run the full suite and Pint**

Run: `php artisan test; if ($?) { php vendor\bin\pint --test }`
Expected: PASS

- [ ] **Step 8: Commit**

```bash
git add database/migrations/2026_12_10_000009_create_self_declarations_table.php app/Models/SelfDeclaration.php app/Models/User.php app/Http/Controllers/User/SelfDeclarationController.php app/Http/Controllers/Admin/AdminVerificationController.php resources/views/components/verified-badge.blade.php routes/web.php tests/Feature/SelfDeclarationTest.php
git commit -m "feat(verification): add self-declaration KYC and verified badge"
```

---

### Task 7: Growth tables and referral flow

**Files:**
- Create: `database/migrations/2026_12_10_000010_create_referral_tables.php`
- Create: `database/migrations/2026_12_10_000011_add_attribution_columns_to_users_table.php`
- Create: `app/Models/ReferralCode.php`
- Create: `app/Models/Referral.php`
- Create: `app/Models/ReferralClick.php`
- Create: `config/referral.php`
- Create: `app/Http/Controllers/ReferralRedirectController.php`
- Modify: `app/Http/Controllers/Auth/RegisterController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/ReferralFlowTest.php`

**Interfaces:**
- Produces:
  - Tables `referral_codes`, `referrals` (unique `referred_id`), `referral_clicks`
  - Users columns `referral_code_id`, `referred_by_id`, `utm_source`, `utm_medium`, `utm_campaign`, `utm_term`, `utm_content`, `first_seen_at`
  - `config('referral.reward_credits')` default `50`
  - `GET /r/{code}` named `referral.redirect`
  - `ReferralCode::forUser(User $user): ReferralCode` — lazily creates and returns the user's code
  - `Referral::registerReward(User $referred, ReferralCode $code): ?Referral`

- [ ] **Step 1: Write the failing test**

```php
public function test_registration_with_a_referral_code_creates_a_qualified_referral_and_rewards_once(): void
{
    $referrer = $this->verifiedUser();
    $code = ReferralCode::forUser($referrer);

    $this->post('/register', [
        'name' => 'Referred Friend',
        'email' => 'friend@example.com',
        'password' => 'Password1!',
        'password_confirmation' => 'Password1!',
        'ref' => $code->code,
    ])->assertRedirect();

    $referred = User::where('email', 'friend@example.com')->sole();
    $referral = Referral::sole();

    $this->assertSame($referrer->id, $referral->referrer_id);
    $this->assertSame($referred->id, $referral->referred_id);
    $this->assertSame('qualified', $referral->status);
    $this->assertNotNull($referral->rewarded_at);
    $this->assertSame($code->id, $referred->fresh()->referral_code_id);

    $balance = CreditTransaction::where('user_id', $referrer->id)
        ->where('type', 'referral_reward')
        ->sum('amount');
    $this->assertSame(50.0, (float) $balance);
}

public function test_a_replayed_registration_event_does_not_double_reward(): void
{
    $referrer = $this->verifiedUser();
    $code = ReferralCode::forUser($referrer);
    $referred = $this->verifiedUser();

    $referral = Referral::registerReward($referred, $code);
    Referral::registerReward($referred, $code);

    $this->assertSame(1, Referral::count());
    $this->assertSame(1, CreditTransaction::where('user_id', $referrer->id)->where('type', 'referral_reward')->count());
}

public function test_redirect_route_records_a_click_and_seeds_the_session(): void
{
    $referrer = $this->verifiedUser();
    $code = ReferralCode::forUser($referrer);

    $this->get('/r/'.$code->code)->assertRedirect('/register');

    $this->assertSame(1, ReferralClick::where('referral_code_id', $code->id)->count());
    $this->assertSame($code->code, session('referral.code'));
}

public function test_unknown_or_inactive_code_is_silently_ignored(): void
{
    $this->get('/r/NOPE123')->assertRedirect('/register');
    $this->assertSame(0, ReferralClick::count());

    $referrer = $this->verifiedUser();
    $code = ReferralCode::forUser($referrer);
    $code->update(['is_active' => false]);

    $this->get('/r/'.$code->code)->assertRedirect('/register');
    $this->assertSame(0, ReferralClick::where('referral_code_id', $code->id)->count());
}

public function test_self_referral_is_blocked(): void
{
    $user = $this->verifiedUser();
    $code = ReferralCode::forUser($user);

    $this->actingAs($user)->post('/dashboard/referrals/apply', ['ref' => $code->code])
        ->assertSessionHasErrors('ref');

    $this->assertSame(0, Referral::count());
}

public function test_max_uses_is_enforced(): void
{
    $referrer = $this->verifiedUser();
    $code = ReferralCode::forUser($referrer);
    $code->update(['max_uses' => 1]);

    Referral::registerReward($this->verifiedUser(), $code);

    $this->assertThrows(
        fn () => Referral::registerReward($this->verifiedUser(), $code),
        \RuntimeException::class
    );
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=ReferralFlowTest`
Expected: FAIL — table `referral_codes` missing / class not found.

- [ ] **Step 3: Implement migrations, models and config**

Three tables as specified in design §7.1. `config/referral.php` returns `['reward_credits' => (int) env('REFERRAL_REWARD_CREDITS', 50)]`. `ReferralCode::forUser()` uses `firstOrCreate` on `user_id` with a generated uppercase alphanumeric `code` (`strtoupper(Str::random(10))`, retried on collision). `Referral::registerReward()` runs in a transaction with `lockForUpdate` on the code, throws `RuntimeException` when `max_uses` is reached, creates the referral as `qualified`, and pays via `CreditService` with `reference_type = Referral::class`, `reference_id = $referral->id`, `type = 'referral_reward'`.

- [ ] **Step 4: Implement the redirect route and registration capture**

`ReferralRedirectController::__invoke(string $code)` — resolve active code; if found, `ReferralClick::create` with `session_hash`, `ip_address`, `user_agent`, and `session(['referral.code' => $code])`; redirect to `route('register')` either way. In `RegisterController`, read `$request->session('referral.code')` or `$request->query('ref')`, resolve an active code that is not the registrant's own, and call `Referral::registerReward()` after the user is created; persist `referral_code_id` and `referred_by_id` on the user.

- [ ] **Step 5: Run test to verify it passes**

Run: `php artisan test --filter=ReferralFlowTest`
Expected: PASS (6 tests)

- [ ] **Step 6: Run the full suite**

Run: `php artisan test`
Expected: PASS — `AuthenticationTest` and `RegistrationBonus` behaviour unchanged.

- [ ] **Step 7: Commit**

```bash
git add database/migrations/2026_12_10_000010_create_referral_tables.php database/migrations/2026_12_10_000011_add_attribution_columns_to_users_table.php app/Models/ReferralCode.php app/Models/Referral.php app/Models/ReferralClick.php config/referral.php app/Http/Controllers/ReferralRedirectController.php app/Http/Controllers/Auth/RegisterController.php routes/web.php tests/Feature/ReferralFlowTest.php
git commit -m "feat(growth): add referral codes, click tracking and rewards"
```

---

### Task 8: Invitations dashboard page

**Files:**
- Create: `app/Http/Controllers/User/InvitationController.php`
- Create: `resources/views/dashboard/invitations/index.blade.php`
- Modify: `routes/web.php` (dashboard group)
- Modify: `resources/views/layouts/dashboard.blade.php` (sidebar link)
- Test: `tests/Feature/InvitationPageTest.php`

**Interfaces:**
- Consumes: `ReferralCode`, `Referral`, `ReferralClick` (Task 7).
- Produces: `GET /dashboard/invitations` named `dashboard.invitations.index`.

- [ ] **Step 1: Write the failing test**

```php
public function test_invitations_page_shows_code_and_statistics(): void
{
    $referrer = $this->verifiedUser();
    $code = ReferralCode::forUser($referrer);

    foreach (range(1, 3) as $i) {
        ReferralClick::create([
            'referral_code_id' => $code->id,
            'session_hash' => 'hash-'.$i,
            'created_at' => now()->subDays($i),
        ]);
    }

    $referred = $this->verifiedUser();
    Referral::registerReward($referred, $code);

    $this->actingAs($referrer)
        ->get('/dashboard/invitations')
        ->assertOk()
        ->assertSee($code->code)
        ->assertSee('/r/'.$code->code)
        ->assertSee('3')      // link clicks
        ->assertSee('1');     // referred users
}

public function test_invitations_page_is_for_authenticated_users_only(): void
{
    $this->get('/dashboard/invitations')->assertRedirect('/login');
}

public function test_a_user_sees_only_their_own_statistics(): void
{
    $mine = $this->verifiedUser();
    $theirs = $this->verifiedUser();
    $theirCode = ReferralCode::forUser($theirs);

    ReferralClick::create(['referral_code_id' => $theirCode->id, 'session_hash' => 'x']);

    $this->actingAs($mine)->get('/dashboard/invitations')->assertDontSee($theirCode->code);
}

public function test_sidebar_contains_the_invitations_link(): void
{
    $this->actingAs($this->verifiedUser())
        ->get('/dashboard')
        ->assertOk()
        ->assertSee(route('dashboard.invitations.index'), false);
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=InvitationPageTest`
Expected: FAIL — route 404.

- [ ] **Step 3: Implement the controller, view and sidebar link**

`InvitationController::index(Request $request): View` — `ReferralCode::forUser($request->user())`, then aggregate clicks (`ReferralClick` count), referred users (`Referral` where `referrer_id`), and credits earned (sum of `CreditTransaction` where `type = 'referral_reward'` and `user_id = referrer`). Pass a `recent` collection of referred users with join date and status. Add the sidebar link to `layouts/dashboard.blade.php` next to the Messages entry.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --filter=InvitationPageTest`
Expected: PASS (4 tests)

- [ ] **Step 5: Commit**

```bash
git add app/Http/Controllers/User/InvitationController.php resources/views/dashboard/invitations routes/web.php resources/views/layouts/dashboard.blade.php tests/Feature/InvitationPageTest.php
git commit -m "feat(growth): add invitations dashboard page with referral statistics"
```

---

### Task 9: Promo code CRUD

**Files:**
- Create: `database/migrations/2026_12_10_000012_create_promo_codes_table.php`
- Create: `app/Models/PromoCode.php`
- Create: `app/Http/Controllers/Admin/AdminPromoCodeController.php`
- Create: `resources/views/admin/promo-codes/{index,create,edit}.blade.php`
- Modify: `database/seeders/RoleSeeder.php` (add `manage promo codes`)
- Modify: `routes/web.php` (admin group)
- Modify: `resources/views/layouts/admin.blade.php` (nav entry, if an admin nav partial exists — check first)
- Test: `tests/Feature/AdminPromoCodeTest.php`

**Interfaces:**
- Produces:
  - Table `promo_codes` with `code` unique, `type` `percent|fixed`, `value`, `applies_to` json, `max_redemptions`, `redemptions_count`, `per_user_limit`, `starts_at`, `ends_at`, `is_active`, `created_by`
  - `App\Models\PromoCode` with scopes `active()`, `applicableTo(string $product)`
  - Routes `admin.promo-codes.{index,store,update,destroy}`; permission `manage promo codes`
  - `PromoCode::isCurrentlyRedeemable(): bool` and `PromoCode::discountFor(float $amount): float`

- [ ] **Step 1: Write the failing test**

```php
public function test_granted_admin_can_create_update_and_delete_a_promo_code(): void
{
    $admin = $this->makeAdminWithPermission('manage promo codes');

    $this->actingAs($admin)->post('/admin/promo-codes', [
        'code' => 'WELCOME10',
        'type' => 'percent',
        'value' => 10,
        'applies_to' => ['credit_package'],
        'per_user_limit' => 1,
        'starts_at' => now()->toDateTimeString(),
        'is_active' => true,
    ])->assertRedirect();

    $promo = PromoCode::where('code', 'WELCOME10')->sole();
    $this->assertSame($admin->id, $promo->created_by);

    $this->actingAs($admin)->patch('/admin/promo-codes/'.$promo->id, ['value' => 15])->assertRedirect();
    $this->assertSame('15.00', $promo->fresh()->value);

    $this->actingAs($admin)->delete('/admin/promo-codes/'.$promo->id)->assertRedirect();
    $this->assertDatabaseMissing('promo_codes', ['id' => $promo->id]);
}

public function test_admin_without_the_permission_is_denied_every_mutating_verb(): void
{
    $admin = $this->makeAdmin();

    $this->actingAs($admin)->get('/admin/promo-codes')->assertForbidden();
    $this->actingAs($admin)->post('/admin/promo-codes', ['code' => 'X', 'type' => 'percent', 'value' => 1])->assertForbidden();
    $this->actingAs($admin)->patch('/admin/promo-codes/1', ['value' => 2])->assertForbidden();
    $this->actingAs($admin)->delete('/admin/promo-codes/1')->assertForbidden();

    $this->assertSame(0, PromoCode::count());
}

public function test_code_is_normalised_to_uppercase_and_unique(): void
{
    $admin = $this->makeAdminWithPermission('manage promo codes');
    $payload = ['code' => 'SAVE20', 'type' => 'fixed', 'value' => 20, 'applies_to' => ['subscription'],
        'per_user_limit' => 1, 'starts_at' => now()->toDateTimeString(), 'is_active' => true];

    $this->actingAs($admin)->post('/admin/promo-codes', $payload);
    $this->assertSame('SAVE20', PromoCode::sole()->code);

    $this->actingAs($admin)->post('/admin/promo-codes', $payload)->assertSessionHasErrors('code');
}

public function test_deleting_a_promo_with_redemptions_deactivates_instead(): void
{
    $admin = $this->makeAdminWithPermission('manage promo codes');
    $promo = PromoCode::create([
        'code' => 'USED10', 'type' => 'percent', 'value' => 10, 'applies_to' => ['credit_package'],
        'redemptions_count' => 3, 'per_user_limit' => 1, 'starts_at' => now()->subDay(),
        'is_active' => true, 'created_by' => $admin->id,
    ]);

    $this->actingAs($admin)->delete('/admin/promo-codes/'.$promo->id)->assertRedirect();

    $this->assertTrue($promo->fresh()->is_active === false);
    $this->assertSame(3, $promo->fresh()->redemptions_count);
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=AdminPromoCodeTest`
Expected: FAIL — table `promo_codes` missing / route 404.

- [ ] **Step 3: Implement migration, model, permission, routes, controller and views**

Migration and model per design §7.1. Add `manage promo codes` to `RoleSeeder` `$permissions`. Routes behind `can:manage promo codes`. `store` validates `code => required|string|max:40|regex:/^[A-Za-z0-9_-]+$/|unique:promo_codes,code`, `type => required|in:percent,fixed`, `value => required|numeric|min:0.01`, `applies_to => required|array|min:1`, `applies_to.* => in:credit_package,subscription`, `starts_at => required|date`, `ends_at => nullable|date|after:starts_at`, `per_user_limit => required|integer|min:1`, `max_redemptions => nullable|integer|min:1`. Normalise `code` with `strtoupper`. `destroy` sets `is_active = false` when `redemptions_count > 0`, otherwise deletes.

Also implement the two model methods this task's Interfaces block promises, since Task 10 consumes them:

- `PromoCode::isCurrentlyRedeemable(): bool` — `is_active`, `starts_at <= now()`, and (`ends_at` null or `>= now()`).
- `PromoCode::discountFor(float $amount): float` — `percent` → `round($amount * (1 - $value / 100), 2)`; `fixed` → `max(0, $amount - $value)`.

Add scopes `active()` and `applicableTo(string $product)` (the latter filters `applies_to` contains `$product`).

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --filter=AdminPromoCodeTest`
Expected: PASS (4 tests)

- [ ] **Step 5: Run the full suite**

Run: `php artisan test`
Expected: PASS

- [ ] **Step 6: Commit**

```bash
git add database/migrations/2026_12_10_000012_create_promo_codes_table.php app/Models/PromoCode.php app/Http/Controllers/Admin/AdminPromoCodeController.php resources/views/admin/promo-codes database/seeders/RoleSeeder.php routes/web.php tests/Feature/AdminPromoCodeTest.php
git commit -m "feat(admin): add promo code CRUD with permission gating"
```

---

### Task 10: Promo redemption lifecycle

**Files:**
- Create: `database/migrations/2026_12_10_000013_create_promo_redemptions_table.php`
- Create: `app/Models/PromoRedemption.php`
- Modify: `app/Services/PaymentService.php` — `checkoutCreditPackage()`, `checkoutSubscription()`, `fulfillCredit()`, `fulfillSubscription()`, failure/cancel paths
- Modify: `app/Http/Controllers/User/CreditController.php`, `app/Http/Controllers/User/SubscriptionController.php` (accept promo code)
- Modify: `resources/views/...` checkout forms (promo code field) — locate the credit and subscription checkout views first
- Test: `tests/Feature/PromoRedemptionTest.php`

**Interfaces:**
- Consumes: `PromoCode` (Task 9).
- Produces:
  - Table `promo_redemptions` with nullable unique `payment_transaction_id`, `status` `reserved|applied|released`
  - `PromoRedemption::reserve(PromoCode $code, User $user, PaymentTransaction $payment): PromoRedemption`
  - `PromoRedemption::apply(PaymentTransaction $payment): void`
  - `PromoRedemption::release(PaymentTransaction $payment): void`
  - `PaymentService` checkout methods accept `?string $promoCode = null` as their final parameter before `?string $ip`

- [ ] **Step 1: Write the failing test**

```php
protected function checkoutWithPromo(User $user, string $code, string $type = 'credit'): PaymentTransaction
{
    $package = CreditPackage::create(['name' => 'Standard', 'credits' => 150, 'price' => 129, 'is_active' => true]);

    $this->actingAs($user)->post('/credits/'.$package->id.'/checkout', [
        'gateway' => 'fake',
        'promo_code' => $code,
    ])->assertRedirect();

    return PaymentTransaction::sole();
}

public function test_percent_code_discounts_the_charged_amount(): void
{
    $user = $this->verifiedUser();
    PromoCode::create(['code' => 'TEN', 'type' => 'percent', 'value' => 10, 'applies_to' => ['credit_package'],
        'per_user_limit' => 1, 'starts_at' => now()->subDay(), 'is_active' => true]);

    $payment = $this->checkoutWithPromo($user, 'TEN');

    $this->assertSame('116.10', $payment->amount);   // 129 - 10%
    $this->assertSame('reserved', PromoRedemption::sole()->status);
    $this->assertSame(1, PromoCode::sole()->redemptions_count);
}

public function test_fixed_code_discounts_by_amount(): void
{
    $user = $this->verifiedUser();
    PromoCode::create(['code' => 'BAK20', 'type' => 'fixed', 'value' => 20, 'applies_to' => ['credit_package'],
        'per_user_limit' => 1, 'starts_at' => now()->subDay(), 'is_active' => true]);

    $payment = $this->checkoutWithPromo($user, 'BAK20');
    $this->assertSame('109.00', $payment->amount);   // 129 - 20
}

public function test_successful_payment_applies_the_redemption(): void
{
    $user = $this->verifiedUser();
    PromoCode::create(['code' => 'TEN', 'type' => 'percent', 'value' => 10, 'applies_to' => ['credit_package'],
        'per_user_limit' => 1, 'starts_at' => now()->subDay(), 'is_active' => true]);

    $payment = $this->checkoutWithPromo($user, 'TEN');
    $url = URL::temporarySignedRoute('payments.callback', now()->addMinutes(10), ['gateway' => 'fake', 'order_id' => $payment->order_id]);
    $this->actingAs($user)->get($url);

    $this->assertSame('applied', PromoRedemption::sole()->status);
    $this->assertSame('116.10', RevenueEntry::sole()->gross_amount);
}

public function test_replayed_callback_does_not_redeem_twice(): void
{
    $user = $this->verifiedUser();
    PromoCode::create(['code' => 'TEN', 'type' => 'percent', 'value' => 10, 'applies_to' => ['credit_package'],
        'per_user_limit' => 1, 'starts_at' => now()->subDay(), 'is_active' => true]);

    $payment = $this->checkoutWithPromo($user, 'TEN');
    $url = URL::temporarySignedRoute('payments.callback', now()->addMinutes(10), ['gateway' => 'fake', 'order_id' => $payment->order_id]);
    $this->actingAs($user)->get($url);
    $this->actingAs($user)->get($url);

    $this->assertSame(1, PromoRedemption::count());
    $this->assertSame(1, PromoCode::sole()->redemptions_count);
}

public function test_releasing_after_expiry_still_decrements_the_count(): void
{
    $user = $this->verifiedUser();
    $promo = PromoCode::create(['code' => 'TEN', 'type' => 'percent', 'value' => 10, 'applies_to' => ['credit_package'],
        'per_user_limit' => 1, 'starts_at' => now()->subDay(), 'ends_at' => now()->addDay(), 'is_active' => true]);

    $payment = $this->checkoutWithPromo($user, 'TEN');

    $promo->update(['is_active' => false, 'ends_at' => now()->subMinute()]);
    PromoRedemption::release($payment);

    $this->assertSame('released', PromoRedemption::sole()->status);
    $this->assertSame(0, $promo->fresh()->redemptions_count);
}

public function test_reservation_beyond_max_redemptions_is_rejected(): void
{
    $user = $this->verifiedUser();
    PromoCode::create(['code' => 'ONCE', 'type' => 'percent', 'value' => 10, 'applies_to' => ['credit_package'],
        'max_redemptions' => 1, 'redemptions_count' => 1, 'per_user_limit' => 1,
        'starts_at' => now()->subDay(), 'is_active' => true]);

    $package = CreditPackage::create(['name' => 'Standard', 'credits' => 150, 'price' => 129, 'is_active' => true]);
    $this->actingAs($user)->post('/credits/'.$package->id.'/checkout', [
        'gateway' => 'fake', 'promo_code' => 'ONCE',
    ])->assertSessionHasErrors('promo_code');

    $this->assertSame(0, PaymentTransaction::count());
}

public function test_per_user_limit_is_enforced(): void
{
    $user = $this->verifiedUser();
    PromoCode::create(['code' => 'ONCE', 'type' => 'percent', 'value' => 10, 'applies_to' => ['credit_package'],
        'per_user_limit' => 1, 'starts_at' => now()->subDay(), 'is_active' => true]);

    $package = CreditPackage::create(['name' => 'Standard', 'credits' => 150, 'price' => 129, 'is_active' => true]);
    $this->actingAs($user)->post('/credits/'.$package->id.'/checkout', ['gateway' => 'fake', 'promo_code' => 'ONCE']);
    $this->actingAs($user)->post('/credits/'.$package->id.'/checkout', ['gateway' => 'fake', 'promo_code' => 'ONCE'])
        ->assertSessionHasErrors('promo_code');
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=PromoRedemptionTest`
Expected: FAIL — table `promo_redemptions` missing / `promo_code` silently ignored.

- [ ] **Step 3: Implement the migration and model**

`promo_redemptions`: `id`, `promo_code_id` FK, `user_id` FK, `payment_transaction_id` **nullable** unique FK (nullable so a redemption row can exist before the transaction is linked and so finance fixtures do not need a payment), `discount_amount` decimal, `status` enum default `reserved`, timestamps. Model exposes `reserve()`, `apply()`, `release()` as described in Interfaces.

- [ ] **Step 4: Reserve at initiation inside a locked transaction**

In `checkoutCreditPackage()` and `checkoutSubscription()`, when `$promoCode` is present: resolve the code, then reject unless **all** of these hold — `isCurrentlyRedeemable()` (Task 9), `applicableTo($product)` (Task 9), `redemptions_count < max_redemptions` when `max_redemptions` is set, and the user's existing `reserved`+`applied` redemption count `< per_user_limit`. Then inside `DB::transaction` with `lockForUpdate` on the promo row call `PromoRedemption::reserve()`. The discounted figure is `$promo->discountFor($amount)` (Task 9) and becomes `amount` on the `PaymentTransaction`. Failures throw `ValidationException::withMessages(['promo_code' => ...])`.

- [ ] **Step 5: Confirm on fulfil, release on failure**

In `fulfillCredit()` and `fulfillSubscription()` call `PromoRedemption::apply($payment)`. In the failure/cancel path of `PaymentCallbackController` (and `markPaidManually`'s rejection path if one exists — check `PaymentService` first), call `PromoRedemption::release($payment)`.

- [ ] **Step 6: Add the promo code field to both checkout forms**

Locate the credit-package and subscription checkout blade views first (`resources/views/dashboard/credits/*` and `resources/views/dashboard/subscription/*`, or wherever `CreditController::checkout` renders). Add `<input name="promo_code">` and pass it through to the service.

- [ ] **Step 7: Run test to verify it passes**

Run: `php artisan test --filter=PromoRedemptionTest`
Expected: PASS (7 tests)

- [ ] **Step 8: Run the full suite and Pint**

Run: `php artisan test; if ($?) { php vendor\bin\pint --test }`
Expected: PASS — `CreditPurchaseFlowTest` and `SubscriptionCheckoutTest` unchanged.

- [ ] **Step 9: Commit**

```bash
git add database/migrations/2026_12_10_000013_create_promo_redemptions_table.php app/Models/PromoRedemption.php app/Services/PaymentService.php app/Http/Controllers/User/CreditController.php app/Http/Controllers/User/SubscriptionController.php resources/views tests/Feature/PromoRedemptionTest.php
git commit -m "feat(growth): add promo redemption reserve-confirm-release lifecycle"
```

---

### Task 11: UTM capture and first-touch attribution

**Files:**
- Create: `app/Http/Middleware/StoreCampaignAttributes.php`
- Modify: `bootstrap/app.php:36` (append to global middleware)
- Modify: `app/Http/Controllers/Auth/RegisterController.php` (persist first-touch)
- Test: `tests/Feature/CampaignAttributionTest.php`

**Interfaces:**
- Consumes: `users.utm_*` and `first_seen_at` columns (Task 7 migration).
- Produces: session key `campaign` holding `{source, medium, campaign, term, content}`; `users.utm_*` written once at registration and never overwritten; `users.first_seen_at` set on first visit.

- [ ] **Step 1: Write the failing test**

```php
public function test_utm_parameters_are_captured_into_the_session(): void
{
    $this->get('/?utm_source=facebook&utm_medium=social&utm_campaign=winter')
        ->assertRedirect();

    $this->assertSame('facebook', session('campaign.source'));
    $this->assertSame('social', session('campaign.medium'));
    $this->assertSame('winter', session('campaign.campaign'));
}

public function test_first_touch_is_persisted_at_registration_and_never_overwritten(): void
{
    $this->get('/?utm_source=facebook');
    $this->post('/register', ['name' => 'A', 'email' => 'a@example.com', 'password' => 'Password1!',
        'password_confirmation' => 'Password1!']);

    $user = User::where('email', 'a@example.com')->sole();
    $this->assertSame('facebook', $user->utm_source);
    $this->assertNotNull($user->first_seen_at);

    $this->get('/?utm_source=google');
    $this->post('/register', ['name' => 'B', 'email' => 'b@example.com', 'password' => 'Password1!',
        'password_confirmation' => 'Password1!']);

    $this->assertSame('facebook', $user->fresh()->utm_source);
}

public function test_untagged_visits_leave_attribution_null(): void
{
    $this->get('/');
    $this->post('/register', ['name' => 'C', 'email' => 'c@example.com', 'password' => 'Password1!',
        'password_confirmation' => 'Password1!']);

    $user = User::where('email', 'c@example.com')->sole();
    $this->assertNull($user->utm_source);
    $this->assertNull($user->utm_medium);
    $this->assertNotNull($user->first_seen_at);
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=CampaignAttributionTest`
Expected: FAIL — `utm_source` column missing (Task 7 must be complete first) or middleware not registered.

- [ ] **Step 3: Implement the middleware**

`StoreCampaignAttributes::handle(Request $request, Closure $next)` — read `utm_source|utm_medium|utm_campaign|utm_term|utm_content` from the query string; when any is present, `session()->put('campaign', [...])` without clobbering existing keys (merge, so a partial tag does not erase earlier values). Always ensure `session()->put('first_seen_at', ...)` if absent. Call `$next($request)`.

- [ ] **Step 4: Register globally and persist at signup**

Append `StoreCampaignAttributes::class` next to `ForceTunnelRoot::class` in `bootstrap/app.php`. In `RegisterController`, after creating the user, copy `session('campaign')` into `utm_*` columns only when they are currently null, and set `first_seen_at` when null.

- [ ] **Step 5: Run test to verify it passes**

Run: `php artisan test --filter=CampaignAttributionTest`
Expected: PASS (3 tests)

- [ ] **Step 6: Run the full suite**

Run: `php artisan test`
Expected: PASS — no session-shape regressions in `DashboardPagesTest`.

- [ ] **Step 7: Commit**

```bash
git add app/Http/Middleware/StoreCampaignAttributes.php bootstrap/app.php app/Http/Controllers/Auth/RegisterController.php tests/Feature/CampaignAttributionTest.php
git commit -m "feat(growth): capture UTM campaign attribution with first-touch semantics"
```

---

### Task 12: Funnel events and instrumentation

**Files:**
- Create: `database/migrations/2026_12_10_000014_create_funnel_events_table.php`
- Create: `app/Models/FunnelEvent.php`
- Create: `app/Services/FunnelRecorder.php`
- Create: `app/Http/Middleware/RecordVisitor.php`
- Modify: `bootstrap/app.php` (append `RecordVisitor`)
- Modify: `app/Http/Controllers/Auth/RegisterController.php`, `app/Http/Controllers/User/ProfileController.php`, `app/Http/Controllers/SearchController.php`, `app/Http/Controllers/ListingController.php`, `app/Http/Controllers/User/FavoriteController.php`, `app/Http/Controllers/User/ConversationController.php`, `app/Http/Controllers/User/ContactUnlockController.php` (locate exact contact-unlock creation site first)
- Test: `tests/Feature/FunnelEventTest.php`

**Interfaces:**
- Consumes: session `campaign` (Task 11).
- Produces:
  - Table `funnel_events` (`stage`, `session_hash`, `user_id` nullable, `listing_id` nullable, `campaign` json, `metadata` json, `created_at`; no `updated_at`)
  - `FunnelEvent::STAGES` — array of all twelve stage strings
  - `FunnelRecorder::record(string $stage, ?array $context = null): void` — never throws
  - `RecordVisitor` global middleware recording `visitor` once per session

- [ ] **Step 1: Write the failing test**

```php
public function test_the_stage_enum_contains_all_twelve_spec_stages(): void
{
    $expected = ['visitor', 'registration', 'profile_completion', 'search', 'listing_view',
        'favorite', 'contact_attempt', 'contact_unlock', 'owner_response', 'visit',
        'rental', 'repeat_engagement'];

    $this->assertSame($expected, FunnelEvent::STAGES);
}

public function test_listing_view_records_an_event_with_the_session_hash(): void
{
    $owner = $this->verifiedUser();
    $listing = $this->publishedListing($owner);

    $this->get('/listing/'.$listing->district->slug.'/'.$listing->area->slug.'/'.$listing->slug);

    $event = FunnelEvent::where('stage', 'listing_view')->sole();
    $this->assertNotEmpty($event->session_hash);
    $this->assertNull($event->user_id);
    $this->assertSame($listing->id, $event->listing_id);
}

public function test_registration_event_carries_both_session_hash_and_user_id(): void
{
    $this->get('/');
    $this->post('/register', ['name' => 'A', 'email' => 'a@example.com', 'password' => 'Password1!',
        'password_confirmation' => 'Password1!']);

    $event = FunnelEvent::where('stage', 'registration')->sole();
    $this->assertNotNull($event->user_id);
    $this->assertNotEmpty($event->session_hash);
}

public function test_recorder_failure_does_not_break_the_host_request(): void
{
    $owner = $this->verifiedUser();
    $listing = $this->publishedListing($owner);

    $this->app->bind(FunnelRecorder::class, fn () => new class {
        public function record(string $stage, ?array $context = null): void
        {
            throw new \RuntimeException('analytics down');
        }
    });

    $this->get('/listing/'.$listing->district->slug.'/'.$listing->area->slug.'/'.$listing->slug)
        ->assertOk();

    $this->assertSame(0, FunnelEvent::count());
}

public function test_search_records_only_page_loads_not_ajax(): void
{
    $this->get('/search?q=apartment');
    $this->assertGreaterThanOrEqual(1, FunnelEvent::where('stage', 'search')->count());

    $before = FunnelEvent::where('stage', 'search')->count();
    $this->getJson('/api/search?q=apartment');
    $this->assertSame($before, FunnelEvent::where('stage', 'search')->count());
}
```

> Note: read `routes/web.php` and `ListingController::show` before writing the listing-view URL assertion — match the real slug format the app generates, and reuse whatever helper `PublicPagesTest` already uses to build a listing URL.

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=FunnelEventTest`
Expected: FAIL — table `funnel_events` missing / class not found.

- [ ] **Step 3: Implement the migration, model and recorder**

Migration per design §7.2 with indexes on `stage`, `session_hash`, `user_id`, `created_at`. `FunnelEvent::STAGES` as a class constant array in spec order. `FunnelRecorder::record()` wraps the insert in `try/catch (\Throwable)`, logs via `Log::warning`, and returns — it must never propagate.

- [ ] **Step 4: Implement the visitor middleware and register it**

`RecordVisitor::handle()` calls `app(FunnelRecorder::class)->record('visitor')` when `session()->has not recorded` a flag key, then `$next($request)`. Append to global middleware in `bootstrap/app.php`.

- [ ] **Step 5: Instrument the remaining active stages (eight sites)**

One `record()` call at each of these design §7.2 sites: `registration` (`RegisterController` on success), `search` (`SearchController::index` and `ListingController::index` — page loads only, AJAX `/api/search` excluded), `listing_view` (`ListingController::show`, beside the existing view counter), `favorite` (`FavoriteController::store`), `contact_attempt` (`ConversationController::start`), `contact_unlock` (ContactUnlock creation), `owner_response` (`ConversationController` first reply from the owner), `repeat_engagement` (the check lives inside the recorder: record only when a prior row for this `user_id` or `session_hash` has `created_at` on an earlier calendar day).

Do **not** instrument `visit` or `rental` — dormant, Phase 06/07. Do **not** instrument `profile_completion` either: Task 15 owns that call site, inside `markProfileCompleteIfNeeded()`, because its trigger is the §7.5 completeness rule Task 15 builds. Twelve stages total = 8 here + `visitor` (Step 4) + `profile_completion` (Task 15) + 2 dormant.

- [ ] **Step 6: Run test to verify it passes**

Run: `php artisan test --filter=FunnelEventTest`
Expected: PASS (5 tests)

- [ ] **Step 7: Run the full suite**

Run: `php artisan test`
Expected: PASS — no regressions across the 293+ baseline.

- [ ] **Step 8: Commit**

```bash
git add database/migrations/2026_12_10_000014_create_funnel_events_table.php app/Models/FunnelEvent.php app/Services/FunnelRecorder.php app/Http/Middleware/RecordVisitor.php bootstrap/app.php app/Http/Controllers tests/Feature/FunnelEventTest.php
git commit -m "feat(funnel): record critical funnel events across active stages"
```

---

### Task 13: Funnel analytics

**Files:**
- Create: `app/Http/Controllers/User/FunnelAnalyticsController.php`
- Create: `app/Http/Controllers/Admin/AdminFunnelAnalyticsController.php`
- Create: `resources/views/dashboard/analytics/index.blade.php`
- Create: `resources/views/admin/funnel/index.blade.php`
- Modify: `routes/web.php` (dashboard + admin groups)
- Modify: `resources/views/layouts/dashboard.blade.php` (sidebar link)
- Test: `tests/Feature/FunnelAnalyticsTest.php`

**Interfaces:**
- Consumes: `funnel_events` (Task 12).
- Produces: `GET /dashboard/analytics` named `dashboard.analytics.index`; `GET /admin/funnel` named `admin.funnel.index`. Both return per-stage rows of `stage`, `hits`, `distinct_sessions`, `distinct_users`, `conversion_rate`.

- [ ] **Step 1: Write the failing test**

```php
public function test_analytics_page_reports_per_stage_counts_and_conversion(): void
{
    $user = $this->verifiedUser();

    foreach (range(1, 5) as $i) {
        FunnelEvent::create(['stage' => 'visitor', 'session_hash' => 's'.$i, 'created_at' => now()]);
    }
    foreach (range(1, 2) as $i) {
        FunnelEvent::create(['stage' => 'registration', 'session_hash' => 's'.$i, 'user_id' => $user->id, 'created_at' => now()]);
    }
    FunnelEvent::create(['stage' => 'visit', 'session_hash' => 's9', 'created_at' => now()]); // dormant stage

    $this->actingAs($user)->get('/dashboard/analytics')
        ->assertOk()
        ->assertSee('visitor')
        ->assertSee('registration')
        ->assertSee('visit');
}

public function test_conversion_rate_uses_distinct_users_not_raw_hits(): void
{
    $user = $this->verifiedUser();

    foreach (range(1, 3) as $i) {
        FunnelEvent::create(['stage' => 'visitor', 'session_hash' => 's'.$i, 'created_at' => now()]);
        FunnelEvent::create(['stage' => 'registration', 'session_hash' => 's'.$i, 'user_id' => $user->id, 'created_at' => now()]);
    }
    // three registration hits, one distinct user

    $rows = (new \App\Services\FunnelAnalyticsQuery())->forRange(now()->subDay(), now());
    $registration = $rows->firstWhere('stage', 'registration');

    $this->assertSame(3, $registration['hits']);
    $this->assertSame(1, $registration['distinct_users']);
}

public function test_dormant_stages_render_with_zero_counts(): void
{
    $user = $this->verifiedUser();
    $this->actingAs($user)->get('/dashboard/analytics')->assertOk()->assertSee('rental');
}

public function test_range_filter_is_respected(): void
{
    $user = $this->verifiedUser();
    FunnelEvent::create(['stage' => 'visitor', 'session_hash' => 'old', 'created_at' => now()->subDays(40)]);
    FunnelEvent::create(['stage' => 'visitor', 'session_hash' => 'new', 'created_at' => now()]);

    $rows = (new \App\Services\FunnelAnalyticsQuery())->forRange(now()->subDays(7), now());
    $visitor = $rows->firstWhere('stage', 'visitor');

    $this->assertSame(1, $visitor['hits']);
}

public function test_analytics_requires_authentication(): void
{
    $this->get('/dashboard/analytics')->assertRedirect('/login');
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=FunnelAnalyticsTest`
Expected: FAIL — route 404 / class not found.

- [ ] **Step 3: Implement the query service**

`App\Services\FunnelAnalyticsQuery::forRange(\DateTimeInterface $from, \DateTimeInterface $to): Collection` — for every stage in `FunnelEvent::STAGES` (including ones with no rows), left-join aggregate `COUNT(*)` as `hits`, `COUNT(DISTINCT session_hash)` as `distinct_sessions`, `COUNT(DISTINCT user_id)` as `distinct_users`, and `conversion_rate` as `hits` divided by the previous stage's `hits` (null for the first stage, 0 when the previous stage is 0). Use one query with `groupBy('stage')` and a `foreach` over `STAGES` to fill missing rows with zeros.

- [ ] **Step 4: Implement controllers, views, routes and sidebar link**

Both controllers accept `range` (7/30/90, default 30, same validation as `AdminFinanceController::index`), call the query service, and render. Dashboard route behind `auth`+`verified`; admin route inside the admin group. Sidebar link beside Activity History.

- [ ] **Step 5: Run test to verify it passes**

Run: `php artisan test --filter=FunnelAnalyticsTest`
Expected: PASS (5 tests)

- [ ] **Step 6: Commit**

```bash
git add app/Http/Controllers/User/FunnelAnalyticsController.php app/Http/Controllers/Admin/AdminFunnelAnalyticsController.php app/Services/FunnelAnalyticsQuery.php resources/views/dashboard/analytics resources/views/admin/funnel routes/web.php resources/views/layouts/dashboard.blade.php tests/Feature/FunnelAnalyticsTest.php
git commit -m "feat(funnel): add conversion analytics with distinct-user rates"
```

---

### Task 14: Contribution margin in finance dashboard

**Files:**
- Modify: `app/Http/Controllers/Admin/AdminFinanceController.php:18-62`
- Modify: `resources/views/admin/finance/index.blade.php`
- Test: `tests/Feature/ContributionMarginTest.php` (new file — Step 2 filters on `ContributionMarginTest`)

**Interfaces:**
- Consumes: `referrals.rewarded_at` + credit rate (Task 7), `promo_redemptions.discount_amount` where `status = applied` (Task 10), existing `RevenueEntry` aggregates.
- Produces: view variables `referral_cost`, `promo_cost`, `contribution_margin`, `contribution_margin_pct`.

- [ ] **Step 1: Write the failing test**

```php
public function test_contribution_margin_subtracts_referral_and_promo_costs_from_net(): void
{
    $admin = $this->makeAdmin();

    RevenueEntry::create(['user_id' => $admin->id, 'source' => 'credit', 'gross_amount' => 1000,
        'gateway_fee' => 30, 'refund_amount' => 0, 'net_amount' => 970, 'currency' => 'BDT',
        'recognized_at' => now()]);

    CreditPackage::create(['name' => 'Starter', 'credits' => 50, 'price' => 49, 'is_active' => true]);
    // referral reward: 50 credits at the Starter rate (49/50 = 0.98 per credit) = 49.00
    $referrer = $this->verifiedUser();
    $code = \App\Models\ReferralCode::forUser($referrer);
    \App\Models\Referral::create(['referrer_id' => $referrer->id, 'referred_id' => $this->verifiedUser()->id,
        'referral_code_id' => $code->id, 'status' => 'qualified', 'rewarded_at' => now()]);

    PromoRedemption::create(['promo_code_id' => \App\Models\PromoCode::create([
        'code' => 'X', 'type' => 'percent', 'value' => 10, 'applies_to' => ['credit_package'],
        'per_user_limit' => 1, 'starts_at' => now()->subDay(), 'is_active' => true,
    ])->id, 'user_id' => $admin->id, 'payment_transaction_id' => null,
        'discount_amount' => 25, 'status' => 'applied']);

    $this->actingAs($admin)->get('/admin/finance')->assertOk()->assertSee('Contribution Margin');

    $data = $this->actingAs($admin)->get('/admin/finance')->viewData();

    $this->assertEqualsWithDelta(970 - 49.00 - 25, $data['contribution_margin'], 0.01);
}

public function test_released_redemptions_are_not_counted_as_cost(): void
{
    $admin = $this->makeAdmin();
    PromoRedemption::create(['promo_code_id' => \App\Models\PromoCode::create([
        'code' => 'X', 'type' => 'percent', 'value' => 10, 'applies_to' => ['credit_package'],
        'per_user_limit' => 1, 'starts_at' => now()->subDay(), 'is_active' => true,
    ])->id, 'user_id' => $admin->id, 'payment_transaction_id' => null,
        'discount_amount' => 25, 'status' => 'released']);

    $data = $this->actingAs($admin)->get('/admin/finance')->viewData();

    $this->assertSame(0.0, (float) $data['promo_cost']);
}
```

> Note: `payment_transaction_id` is nullable by design (Step 3), so these fixture rows need no payment.

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=ContributionMarginTest`
Expected: FAIL — `contribution_margin` undefined in view data.

- [ ] **Step 3: Compute and expose the margin**

In `AdminFinanceController::index()`, add within the same date window:
- `$promoCost = (float) PromoRedemption::where('status', 'applied')->whereBetween('created_at', [$from, now()])->sum('discount_amount');`
- `$referralCost = Referral::whereNotNull('rewarded_at')->whereBetween('rewarded_at', [$from, now()])->count() * $this->effectiveCreditRate();` where `effectiveCreditRate()` = cheapest active `CreditPackage` price ÷ its total credits, defaulting to 0 when no package exists.
- `$contributionMargin = $net - $referralCost - $promoCost;`
- `$contributionMarginPct = $gross > 0 ? round(($contributionMargin / $gross) * 100, 1) : 0;`

Pass all four to the view and add two tiles labelled "Referral cost", "Promo discount cost" and one "Contribution Margin" tile beside the existing `gpm` tile.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --filter=ContributionMarginTest`
Expected: PASS (2 tests)

- [ ] **Step 5: Run the full suite**

Run: `php artisan test`
Expected: PASS — `AdminFinanceTest` unchanged.

- [ ] **Step 6: Commit**

```bash
git add app/Http/Controllers/Admin/AdminFinanceController.php resources/views/admin/finance/index.blade.php tests/Feature/ContributionMarginTest.php
git commit -m "feat(admin): surface contribution margin with referral and promo costs"
```

---

### Task 15: Profile completeness marker

**Files:**
- Create: `database/migrations/2026_12_10_000015_add_profile_completed_at_to_users_table.php`
- Modify: `app/Models/User.php` (fillable/casts + `markProfileCompleteIfNeeded()`)
- Modify: `app/Http/Controllers/User/ProfileController.php` (call after save)
- Test: `tests/Feature/ProfileCompletionTest.php`

**Interfaces:**
- Consumes: `FunnelRecorder` (Task 12).
- Produces: `users.profile_completed_at` timestamp; `User::markProfileCompleteIfNeeded(): bool` returning true only on the first transition.

- [ ] **Step 1: Write the failing test**

```php
public function test_profile_completion_fires_exactly_once(): void
{
    $user = $this->verifiedUser();
    UserProfile::create(['user_id' => $user->id]);

    $this->actingAs($user)->post('/dashboard/profile', [
        'name' => 'Complete User',
        'phone' => '01712345678',
        'division_id' => Division::create(['name' => 'Dhaka', 'name_bn' => 'Dhaka', 'slug' => 'dhaka-x'])->id,
        'district_id' => District::create(['name' => 'Gulshan', 'name_bn' => 'Gulshan', 'slug' => 'gulshan-x',
            'division_id' => 1])->id,
        'area_id' => Area::create(['name' => 'Gulshan 1', 'name_bn' => 'Gulshan 1', 'slug' => 'gulshan-1-x',
            'district_id' => 1])->id,
    ])->assertRedirect();

    $this->assertNotNull($user->fresh()->profile_completed_at);
    $this->assertSame(1, FunnelEvent::where('stage', 'profile_completion')->where('user_id', $user->id)->count());

    // a later save must not re-fire
    $this->actingAs($user->fresh())->post('/dashboard/profile', [
        'name' => 'Complete User Renamed',
        'phone' => '01712345678',
        'division_id' => 1, 'district_id' => 1, 'area_id' => 1,
    ]);

    $this->assertSame(1, FunnelEvent::where('stage', 'profile_completion')->where('user_id', $user->id)->count());
}

public function test_incomplete_profile_does_not_fire(): void
{
    $user = $this->verifiedUser();
    UserProfile::create(['user_id' => $user->id]);

    $this->actingAs($user)->post('/dashboard/profile', ['name' => 'Partial', 'phone' => '01712345678']);

    $this->assertNull($user->fresh()->profile_completed_at);
    $this->assertSame(0, FunnelEvent::where('stage', 'profile_completion')->count());
}
```

> Note: read `ProfileController::update` and its validation rules before writing the payload — match the real field names and required fields exactly, and reuse whatever geography fixtures `UserProfileEncryptionTest` or `ListingAddressTest` already build.

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=ProfileCompletionTest`
Expected: FAIL — column `profile_completed_at` missing.

- [ ] **Step 3: Implement the marker**

Add nullable `profile_completed_at` timestamp to `users`. `User::markProfileCompleteIfNeeded(): bool` — returns false when `profile_completed_at` is already set; returns false unless the profile has a name, a phone number, and division/district/area all set; otherwise sets `profile_completed_at = now()` and returns true. Call it from `ProfileController` after a successful save; when it returns true, call `app(FunnelRecorder::class)->record('profile_completion')`.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --filter=ProfileCompletionTest`
Expected: PASS (2 tests)

- [ ] **Step 5: Run the full suite and Pint**

Run: `php artisan test; if ($?) { php vendor\bin\pint --test }`
Expected: PASS

- [ ] **Step 6: Commit**

```bash
git add database/migrations/2026_12_10_000015_add_profile_completed_at_to_users_table.php app/Models/User.php app/Http/Controllers/User/ProfileController.php tests/Feature/ProfileCompletionTest.php
git commit -m "feat(funnel): fire profile completion once via durable marker"
```

---

### Task 16: Tracking docs and final verification

**Files:**
- Modify: `PROJECT_TRACKING/PROJECT_STATUS.md`
- Modify: `PROJECT_TRACKING/PROJECT_NEXT_TASK.md`
- Modify: `PROJECT_TRACKING/PROJECT_TESTS.md`
- Modify: `PROJECT_TRACKING/PROJECT_CHANGELOG.md`
- Modify: `PROJECT_TRACKING/PROJECT_FEATURE_MATRIX.md`
- Modify: `PROJECT_TRACKING/PROJECT_DECISIONS.md`
- Test: none new — this task verifies, it does not add behaviour.

**Interfaces:**
- Consumes: every prior task's committed behaviour.
- Produces: updated tracking docs; a green full suite; a clean Pint run.

- [ ] **Step 1: Run the full suite and record the count**

Run: `php artisan test`
Expected: PASS — count will exceed the 293 baseline; record the exact number.

- [ ] **Step 2: Run Pint**

Run: `php vendor\bin\pint --test`
Expected: no files flagged. Fix any with `php vendor\bin\pint` then re-run the suite.

- [ ] **Step 3: Apply migrations to the dev database**

Run: `php artisan migrate --force`
Expected: applies migrations `000007` through `000015` with no errors.

- [ ] **Step 4: Update the six tracking docs**

- `PROJECT_STATUS.md` — new "Phase 05 Growth/Funnel/Verification Complete" section above the previous latest; update the verified counts; update the completion table row for Phase 05.
- `PROJECT_NEXT_TASK.md` — new latest section listing delivered work and next tasks (Phase 06 remains next); demote the previous latest to "Previous".
- `PROJECT_TESTS.md` — add the new test classes with their counts and what each covers.
- `PROJECT_CHANGELOG.md` — Added / Fixed / Verified / Scope entries for this pass.
- `PROJECT_FEATURE_MATRIX.md` — mark referral codes, promo codes, UTM attribution, funnel analytics, paid verification and contribution margin as IMPLEMENTED; update any row that said growth/verification was deferred.
- `PROJECT_DECISIONS.md` — append DEC-019 covering the three modules, the five-tier KYC model, the self-declaration gate, and the reserve-confirm-release promo lifecycle.

- [ ] **Step 5: Browser QA (manual or via the browser-automation skill)**

Verify at 1440px with zero console/network errors: `/admin/verification-types` price edit, `/admin/promo-codes` CRUD, paid tier checkout through the fake gateway, phone OTP send+verify, evidence multi-upload, self-declaration submit and admin approval, `/dashboard/invitations`, `/dashboard/analytics`, `/admin/finance` contribution margin. Capture screenshots.

- [ ] **Step 6: Commit**

```bash
git add PROJECT_TRACKING
git commit -m "docs: record phase 05 growth funnel and verification completion"
```
