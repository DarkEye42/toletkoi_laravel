# Phase 05 Payments Implementation Plan

> **For the implementing agent:** Execute tasks in order with TDD. Do not skip the failing-test step. Update only the files listed in each task unless a test proves another file must change. Commit after every green task. Do not touch the pre-existing uncommitted `dash.html`.

**Goal:** Ship the Phase 05 commercial engine: gateway abstraction, credit purchases, subscriptions with enforcements, sponsored listing promotions, revenue ledger, and an admin financial dashboard.

**Architecture:** Payment products are server-priced and fulfilled once per successful payment inside a DB transaction. `PaymentService` owns checkout, callback handling, fulfilment, manual confirmation, and refunds. Gateways only initiate payments and verify callbacks. `PlanEntitlementService` reads the active subscription plan. Revenue is recorded once per successful payment in `revenue_entries`.

**Tech stack:** Laravel 12, PHP 8.2, Blade, Tailwind, Alpine, MySQL/MariaDB dev, SQLite in-memory tests, PHPUnit via `php artisan test`, Pint.

**Approved design:** `docs/superpowers/specs/2026-12-10-phase-05-payments-design.md`

---

## Global Constraints

- All money is BDT, stored as decimal. Never trust client-submitted amount, credits, duration, status, or product ids beyond route/model binding.
- Payment statuses are uppercase constants on `PaymentTransaction`: `CREATED`, `PENDING`, `PROCESSING`, `SUCCESS`, `FAILED`, `CANCELLED`, `REFUNDED`, `PARTIALLY_REFUNDED`.
- Callbacks are idempotent. A second SUCCESS callback must not duplicate credits, subscriptions, promotions, or revenue.
- Exactly one active subscription per user. A paid checkout replaces the current active subscription immediately with no proration.
- Exactly one active promotion per listing. Repurchase while active is blocked.
- Credits, subscriptions, and promotions are fulfilled in the same DB transaction as the status transition.
- Manual refunds never reverse credits or subscriptions. A refund of an active promotion revokes the promotion.
- Gateway credentials come from `config/payments.php` / env. No secrets in code or tests.
- Run `vendor/bin/pint --dirty` after each task. Run targeted tests before commit.
- Existing uncommitted `dash.html` must stay uncommitted and untouched.

---

## File Structure

```
app/Exceptions/InvalidPaymentCallbackException.php
app/Http/Controllers/PaymentCallbackController.php
app/Http/Controllers/User/CreditController.php                 (rewrite)
app/Http/Controllers/User/SubscriptionController.php          (rewrite)
app/Http/Controllers/User/ListingPromotionController.php      (new)
app/Http/Controllers/User/PaymentHistoryController.php        (show action)
app/Http/Controllers/Admin/AdminFinanceController.php         (new)
app/Models/PaymentTransaction.php                              (extend)
app/Models/RevenueEntry.php                                    (new)
app/Models/ListingPromotion.php                                (new)
app/Models/SubscriptionPlan.php                                (extend)
app/Models/Subscription.php                                    (null ends_at)
app/Payments/Contracts/PaymentGateway.php
app/Payments/GatewayManager.php
app/Payments/Gateways/ManualGateway.php
app/Payments/Gateways/FakeGateway.php
app/Payments/Gateways/SslCommerzGateway.php
app/Payments/PaymentInitiation.php
app/Payments/PaymentCallbackResult.php
app/Services/PaymentService.php
app/Services/PlanEntitlementService.php
app/Services/CreditService.php                                 (extend)
app/Services/ListingService.php                                (entitlements)
app/Console/Commands/BackfillCreditLedger.php
config/payments.php
config/promotions.php
database/migrations/2026_12_10_000001_extend_payment_transactions_table.php
database/migrations/2026_12_10_000002_create_revenue_entries_table.php
database/migrations/2026_12_10_000003_create_listing_promotions_table.php
database/migrations/2026_12_10_000004_add_audience_and_unlocks_to_subscription_plans.php
database/seeders/CreditPackageSeeder.php                       (rewrite)
database/seeders/SubscriptionPlanSeeder.php                    (rewrite)
resources/views/dashboard/credits.blade.php                    (update)
resources/views/dashboard/subscription.blade.php               (update)
resources/views/dashboard/payments/show.blade.php              (new)
resources/views/dashboard/payments/index.blade.php             (update statuses)
resources/views/dashboard/listings/index.blade.php             (promote link)
resources/views/dashboard/listings/promote.blade.php           (new)
resources/views/admin/finance/index.blade.php                  (new)
resources/views/layouts/admin.blade.php                        (Finance nav)
routes/web.php
bootstrap/app.php
tests/Feature/PaymentGatewayTest.php
tests/Feature/CreditPurchaseFlowTest.php
tests/Feature/SubscriptionCheckoutTest.php
tests/Feature/PlanEntitlementTest.php
tests/Feature/PromotionCheckoutTest.php
tests/Feature/AdminFinanceTest.php
tests/Feature/CreditLedgerTest.php
tests/Feature/PaymentHistoryTest.php
```

---

## Task 1: Payment data model, config, and seeders

**Files:**
- Create migrations listed above (first three; audience migration can be Task 4, but create it here to keep schema changes together).
- Create `app/Models/RevenueEntry.php`, `app/Models/ListingPromotion.php`.
- Extend `app/Models/PaymentTransaction.php`, `app/Models/SubscriptionPlan.php`.
- Create `config/payments.php`, `config/promotions.php`.
- Rewrite `database/seeders/CreditPackageSeeder.php`, `database/seeders/SubscriptionPlanSeeder.php`.
- Create `tests/Feature/PaymentGatewayTest.php` (only model/schema tests in this task; gateway tests added in Task 2).

**Step 1: Write failing tests**

`tests/Feature/PaymentGatewayTest.php`:

```php
public function test_payment_transaction_status_constants_and_payable_relation(): void
{
    $user = User::factory()->create();
    $listing = $this->makeListing($user);
    $payment = PaymentTransaction::create([
        'order_id' => 'TLK-TEST-1',
        'user_id' => $user->id,
        'type' => PaymentTransaction::TYPE_PROMOTION,
        'gateway' => 'manual',
        'amount' => 99,
        'currency' => 'BDT',
        'status' => PaymentTransaction::SUCCESS,
        'payable_type' => Listing::class,
        'payable_id' => $listing->id,
        'paid_at' => now(),
    ]);

    $this->assertSame('SUCCESS', PaymentTransaction::SUCCESS);
    $this->assertTrue($payment->payable->is($listing));
    $this->assertSame(PaymentTransaction::TYPE_PROMOTION, $payment->type);
}

public function test_listing_promotion_active_scope(): void
{
    $listing = $this->makeListing();
    $active = ListingPromotion::create([
        'listing_id' => $listing->id,
        'user_id' => $listing->user_id,
        'type' => 'boost',
        'price' => 49,
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addDays(3),
        'status' => ListingPromotion::STATUS_ACTIVE,
    ]);
    ListingPromotion::create([
        'listing_id' => $listing->id,
        'user_id' => $listing->user_id,
        'type' => 'featured',
        'price' => 149,
        'starts_at' => now()->subDays(10),
        'ends_at' => now()->subDay(),
        'status' => ListingPromotion::STATUS_EXPIRED,
    ]);

    $this->assertSame([$active->id], ListingPromotion::active()->pluck('id')->all());
    $this->assertTrue($active->isActive());
}

public function test_subscription_plan_audience_scope(): void
{
    SubscriptionPlan::create(['name' => 'Tenant Free', 'slug' => 'tenant-free', 'audience' => 'tenant', 'price_monthly' => 0, 'price_yearly' => 0]);
    SubscriptionPlan::create(['name' => 'Owner Pro', 'slug' => 'owner-pro', 'audience' => 'owner', 'price_monthly' => 199, 'price_yearly' => 1999]);

    $this->assertSame(['owner-pro'], SubscriptionPlan::audience('owner')->pluck('slug')->all());
}
```

Add a `makeListing()` helper in the test class using the existing listing factory pattern from `tests/Feature/AdminPanelTest.php`. If no Listing factory exists, create PropertyType/Division/District/Area inline with `uniqid()` slugs as existing tests do.

**Step 2: Run and see them fail**

```powershell
php artisan test --filter=PaymentGatewayTest
```

**Step 3: Implement**

Migration 1 extends `payment_transactions`:

```php
Schema::table('payment_transactions', function (Blueprint $table) {
    $table->nullableMorphs('payable'); // payable_type, payable_id + index
    $table->string('payment_method')->nullable();
    $table->decimal('gateway_fee', 12, 2)->default(0);
    $table->decimal('net_amount', 12, 2)->default(0);
    $table->decimal('refunded_amount', 12, 2)->default(0);
    $table->timestamp('paid_at')->nullable();
    $table->json('metadata')->nullable();
    $table->string('failure_reason')->nullable();
    $table->index('gateway_transaction_id');
});
```

Migration 2:

```php
Schema::create('revenue_entries', function (Blueprint $table) {
    $table->id();
    $table->foreignId('payment_transaction_id')->unique()->constrained()->cascadeOnDelete();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->string('source');
    $table->decimal('gross_amount', 12, 2);
    $table->decimal('gateway_fee', 12, 2)->default(0);
    $table->decimal('refund_amount', 12, 2)->default(0);
    $table->decimal('net_amount', 12, 2);
    $table->string('currency', 3)->default('BDT');
    $table->timestamp('recognized_at');
    $table->json('metadata')->nullable();
    $table->timestamps();
    $table->index('source');
    $table->index('recognized_at');
});
```

Migration 3:

```php
Schema::create('listing_promotions', function (Blueprint $table) {
    $table->id();
    $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->foreignId('payment_transaction_id')->nullable()->unique()->constrained()->nullOnDelete();
    $table->string('type');
    $table->decimal('price', 10, 2);
    $table->timestamp('starts_at');
    $table->timestamp('ends_at');
    $table->string('status')->default('pending');
    $table->json('metadata')->nullable();
    $table->timestamps();
    $table->index(['listing_id', 'status']);
    $table->index('ends_at');
});
```

Migration 4:

```php
Schema::table('subscription_plans', function (Blueprint $table) {
    $table->string('audience')->default('owner')->after('slug');
    $table->integer('contact_unlocks_per_month')->default(0)->after('max_images_per_listing');
    $table->index('audience');
});
```

`PaymentTransaction` additions:

```php
const CREATED = 'CREATED';
const PENDING = 'PENDING';
const PROCESSING = 'PROCESSING';
const SUCCESS = 'SUCCESS';
const FAILED = 'FAILED';
const CANCELLED = 'CANCELLED';
const REFUNDED = 'REFUNDED';
const PARTIALLY_REFUNDED = 'PARTIALLY_REFUNDED';

const TYPE_CREDIT = 'credit_purchase';
const TYPE_SUBSCRIPTION = 'subscription';
const TYPE_PROMOTION = 'promotion';

// fillable adds: payable_type, payable_id, payment_method, gateway_fee,
// net_amount, refunded_amount, paid_at, metadata, failure_reason
// casts: paid_at datetime, metadata array, gateway_fee/net_amount/refunded_amount decimal:2

public function payable() { return $this->morphTo(); }
public function revenueEntry() { return $this->hasOne(RevenueEntry::class); }
public function promotion() { return $this->hasOne(ListingPromotion::class); }

public function scopeCompleted($q) { return $q->whereIn('status', [self::SUCCESS, 'completed']); }
public function scopePending($q) { return $q->where('status', self::PENDING); }
public function isCompleted() { return in_array($this->status, [self::SUCCESS, 'completed'], true); }
public function isPending() { return $this->status === self::PENDING; }
```

`RevenueEntry` fillable/casts: all columns; `recognized_at` datetime, `metadata` array; relations `paymentTransaction()`, `user()`; source constants `CREDIT`, `SUBSCRIPTION`, `PROMOTION`.

`ListingPromotion` fillable/casts: all columns; `starts_at`/`ends_at` datetime, `metadata` array; constants `STATUS_PENDING`, `STATUS_ACTIVE`, `STATUS_EXPIRED`, `STATUS_CANCELLED`; relations `listing()`, `user()`, `paymentTransaction()`; `scopeActive()` = status active and ends_at > now; `isActive()`.

`SubscriptionPlan` fillable adds `audience`, `contact_unlocks_per_month`; casts `contact_unlocks_per_month` integer; `scopeAudience($q, string $audience)`.

`config/payments.php`:

```php
return [
    'currency' => 'BDT',
    'default' => env('PAYMENT_DEFAULT_GATEWAY', 'manual'),
    'gateways' => [
        'manual' => [
            'enabled' => true,
            'label' => 'Manual / Bank Transfer',
            'fee_percent' => 0,
            'fee_fixed' => 0,
            'instructions' => 'Transfer the amount and submit the transaction reference to support. An admin will confirm it.',
        ],
        'fake' => [
            'enabled' => env('APP_ENV') !== 'production',
            'label' => 'Test Gateway',
            'fee_percent' => 0,
            'fee_fixed' => 0,
        ],
        'sslcommerz' => [
            'enabled' => (bool) env('SSLCOMMERZ_STORE_ID'),
            'label' => 'SSLCommerz',
            'store_id' => env('SSLCOMMERZ_STORE_ID'),
            'store_password' => env('SSLCOMMERZ_STORE_PASSWORD'),
            'sandbox' => (bool) env('SSLCOMMERZ_SANDBOX', true),
            'fee_percent' => (float) env('SSLCOMMERZ_FEE_PERCENT', 2.5),
            'fee_fixed' => (float) env('SSLCOMMERZ_FEE_FIXED', 0),
        ],
    ],
];
```

`config/promotions.php`:

```php
return [
    'types' => [
        'boost' => ['label' => 'Boost', 'flag_boost' => true, 'flag_featured' => false, 'durations' => [3 => 49, 7 => 99, 14 => 169, 30 => 299]],
        'featured' => ['label' => 'Featured', 'flag_boost' => false, 'flag_featured' => true, 'durations' => [7 => 149, 14 => 249, 30 => 449]],
        'premium' => ['label' => 'Premium', 'flag_boost' => true, 'flag_featured' => true, 'durations' => [7 => 299, 14 => 499, 30 => 799]],
    ],
];
```

`CreditPackageSeeder` exact values:

| Name | Credits | Price | Bonus | Sort |
|---|---:|---:|---:|---:|
| Starter | 50 | 49 | 0 | 1 |
| Standard | 150 | 129 | 0 | 2 |
| Plus | 400 | 299 | 0 | 3 |
| Pro | 1000 | 649 | 0 | 4 |
| Business | 3000 | 1499 | 0 | 5 |

Use `updateOrCreate(['name' => ...], [...])` and deactivate packages not in this list:

```php
CreditPackage::whereNotIn('name', $names)->update(['is_active' => false]);
```

`SubscriptionPlanSeeder` deactivation must also clear the default flag:

```php
SubscriptionPlan::whereNotIn('slug', $slugs)->update(['is_active' => false, 'is_default' => false]);
```

`SubscriptionPlanSeeder`: seed both audiences; deactivate plans whose slugs are not in the new set.

Tenant plans (`audience=tenant`, max_listings=0, max_images_per_listing=0):

| Name | Slug | Monthly | Yearly | Unlocks |
|---|---|---:|---:|---:|
| Tenant Free | tenant-free | 0 | 0 | 5 |
| Tenant Basic | tenant-basic | 99 | 999 | 15 |
| Tenant Pro | tenant-pro | 199 | 1999 | 50 |
| Tenant Pro+ | tenant-pro-plus | 399 | 3999 | 200 |

Owner plans (`audience=owner`):

| Name | Slug | Monthly | Yearly | Max listings | Images | Unlocks |
|---|---|---:|---:|---:|---:|---:|
| Owner Free | owner-free | 0 | 0 | 2 | 3 | 5 |
| Owner Plus | owner-plus | 299 | 2999 | 10 | 5 | 20 |
| Owner Pro | owner-pro | 799 | 7999 | 50 | 10 | 50 |
| Property Manager | owner-property-manager | 1999 | 19999 | 200 | 15 | 200 |
| Enterprise | owner-enterprise | 4999 | 49999 | -1 | 30 | 500 |

Set `is_default=true` for `tenant-free` and `owner-free`; all others false. `features` is a display list of strings (no associative credit keys). Monthly/yearly prices exact.

**Step 4: Run tests and migrate**

```powershell
php artisan test --filter=PaymentGatewayTest
php artisan migrate
php artisan db:seed --class=CreditPackageSeeder
php artisan db:seed --class=SubscriptionPlanSeeder
```

Do not run `migrate:fresh` here; the dev database has demo data. Confirm both seeders report success. `is_default` for deactivated legacy plans must be set to false.

Note: `subscription_plans` already has the `audience` column default `owner`, so legacy plans remain readable; the seeder deactivates legacy slugs.

**Step 5: Commit**

```powershell
vendor/bin/pint --dirty
git add app config database tests
git commit -m "feat(payments): add payment schema, gateways and product config"
```

---

## Task 2: Gateway abstraction and verified callbacks

**Files:**
- Create `app/Exceptions/InvalidPaymentCallbackException.php`.
- Create `app/Payments/PaymentInitiation.php`, `PaymentCallbackResult.php`, contract, manager, and three gateways.
- Extend `tests/Feature/PaymentGatewayTest.php`.
- Register callback route in `routes/web.php`; exclude CSRF in `bootstrap/app.php`.
- Create `app/Http/Controllers/PaymentCallbackController.php`.

**Step 1: Add failing tests**

```php
public function test_fake_gateway_is_available_in_testing_and_manual_is_available(): void
{
    $manager = app(GatewayManager::class);

    $this->assertTrue($manager->driver('fake')->isAvailable());
    $this->assertTrue($manager->driver('manual')->isAvailable());
    $this->assertContains('fake', array_keys($manager->available()));
}

public function test_sslcommerz_is_unavailable_without_credentials(): void
{
    config()->set('payments.gateways.sslcommerz.enabled', false);

    $this->assertFalse(app(GatewayManager::class)->driver('sslcommerz')->isAvailable());
}

public function test_fake_callback_requires_a_valid_signature(): void
{
    $payment = $this->makePendingPayment();
    $url = URL::temporarySignedRoute('payments.callback', now()->addMinutes(10), [
        'gateway' => 'fake',
        'order_id' => $payment->order_id,
    ]);

    $this->get($url . '&tampered=1')->assertStatus(400);
    $this->assertSame(PaymentTransaction::PENDING, $payment->fresh()->status);
}

public function test_unknown_gateway_returns_not_found(): void
{
    $this->get('/payments/callback/nope')->assertNotFound();
}
```

`makePendingPayment()` creates a user + manual/fake payment with status PENDING, type credit, amount 49, description, and payable null.

**Step 2: Run and see failure**

```powershell
php artisan test --filter=PaymentGatewayTest
```

**Step 3: Implement**

Contract:

```php
namespace App\Payments\Contracts;

use App\Models\PaymentTransaction;
use App\Payments\PaymentCallbackResult;
use App\Payments\PaymentInitiation;
use Illuminate\Http\Request;

interface PaymentGateway
{
    public function key(): string;
    public function isAvailable(): bool;
    public function initiate(PaymentTransaction $transaction): PaymentInitiation;
    public function verifyCallback(Request $request): PaymentCallbackResult;
}
```

`PaymentInitiation`:

```php
final class PaymentInitiation
{
    public const REDIRECT = 'redirect';
    public const FORM = 'form';
    public const PENDING = 'pending';
    public const COMPLETED = 'completed';

    public function __construct(
        public string $mode,
        public ?string $redirectUrl = null,
        public ?string $message = null,
        public array $payload = [],
    ) {}
}
```

`PaymentCallbackResult`: constructor `(string $orderId, string $status, ?string $gatewayTransactionId = null, array $payload = [], ?string $message = null)`.

`GatewayManager`:

```php
public function driver(string $key): PaymentGateway
{
    return match ($key) {
        'manual' => app(ManualGateway::class),
        'fake' => app(FakeGateway::class),
        'sslcommerz' => app(SslCommerzGateway::class),
        default => throw new InvalidArgumentException("Unknown payment gateway [{$key}]."),
    };
}

public function available(): array
{
    $available = [];
    foreach (array_keys(config('payments.gateways', [])) as $key) {
        $gateway = $this->driver($key);
        if ($gateway->isAvailable()) {
            $available[$key] = config("payments.gateways.{$key}.label", $key);
        }
    }
    return $available;
}

public function defaultKey(): string
{
    $default = config('payments.default', 'manual');
    return array_key_exists($default, $this->available()) ? $default : array_key_first($this->available());
}
```

`ManualGateway`: `key()` manual; `isAvailable()` config enabled; `initiate()` returns `PaymentInitiation(PENDING, null, config instructions)`; `verifyCallback()` throws `InvalidPaymentCallbackException('Manual payments require admin confirmation.')`.

`FakeGateway`: key fake; available only when config enabled and `app()->environment(['local','testing'])`; `initiate()` returns redirect signed URL:

```php
$url = URL::temporarySignedRoute('payments.callback', now()->addMinutes(30), [
    'gateway' => 'fake',
    'order_id' => $transaction->order_id,
]);
return new PaymentInitiation(PaymentInitiation::REDIRECT, $url);
```

`verifyCallback()` requires valid signature; throw `InvalidPaymentCallbackException` otherwise; require `order_id`; return status SUCCESS with gateway id `FAKE-{order_id}` and payload `order_id`.

`SslCommerzGateway`: key sslcommerz; available only when config enabled and store_id + password non-empty. `initiate()` builds a `PaymentInitiation(FORM, $url, null, $fields)` for sandbox `https://sandbox.sslcommerz.com/gwprocess/v4/api.php` or live `https://securepay.sslcommerz.com/gwprocess/v4/api.php`, with success/fail/cancel/IPN URLs pointing at `payments.callback` and `tran_id = order_id`, `total_amount = amount`, `currency = BDT`, `cus_name/cus_email/cus_phone` from `$transaction->user`, `product_name = description`. `verifyCallback()` validates `verify_sign = md5(verify_key|val_id|store_id|store_password)` when `val_id` is present; maps `status` SUCCESS/FAILED/CANCELLED; returns order id from `tran_id`.

`InvalidPaymentCallbackException` extends `RuntimeException`.

Callback controller:

```php
public function __invoke(Request $request, string $gateway, PaymentService $payments)
{
    abort_unless(array_key_exists($gateway, config('payments.gateways', [])), 404);

    try {
        $payment = $payments->handleCallback($gateway, $request);
    } catch (InvalidPaymentCallbackException $e) {
        abort(400, $e->getMessage());
    }

    if ($request->user() && $request->user()->id === $payment->user_id) {
        return redirect()->route('dashboard.payments.show', $payment)
            ->with($payment->isCompleted() ? 'success' : 'error',
                $payment->isCompleted() ? 'Payment confirmed.' : 'Payment was not completed.');
    }

    return redirect('/login')->with('status', 'Payment processed. Sign in to view the receipt.');
}
```

In `PaymentService` (skeleton this task; full in Task 3), add `handleCallback` that verifies via gateway, finds by order id, and only transitions status/revenue in Task 3. For this task, implement callback verification and throw `ModelNotFoundException` for unknown order.

Routes:

```php
Route::get('/payments/callback/{gateway}', PaymentCallbackController::class)->name('payments.callback');
Route::post('/payments/callback/{gateway}', PaymentCallbackController::class)->name('payments.callback.post');
```

Both names must point to the same URL pattern for signed URLs. Use one route name only for URL generation; the POST route can be named `payments.callback.post`. Fake signs the GET route.

CSRF exemption in `bootstrap/app.php`:

```php
$middleware->validateCsrfTokens(except: ['payments/callback/*']);
```

**Step 4: Run tests**

```powershell
php artisan test --filter=PaymentGatewayTest
vendor/bin/pint --dirty
```

**Step 5: Commit**

```powershell
git add app bootstrap routes tests
git commit -m "feat(payments): add gateway abstraction and verified callbacks"
```

---

## Task 3: Credit checkout, fulfilment, revenue, and ledger

**Files:**
- Create `app/Services/PaymentService.php` (full).
- Create `app/Services/PlanEntitlementService.php` (stub methods needed later; full in Task 4).
- Extend `app/Services/CreditService.php`.
- Rewrite `app/Http/Controllers/User/CreditController.php`.
- Update `resources/views/dashboard/credits.blade.php`.
- Create `resources/views/dashboard/payments/show.blade.php`.
- Add dashboard routes for checkout and payment status.
- Extend `tests/Feature/PaymentGatewayTest.php` or create `tests/Feature/CreditPurchaseFlowTest.php`.

**Step 1: Write failing tests**

`tests/Feature/CreditPurchaseFlowTest.php`:

```php
public function test_credit_checkout_uses_server_price_and_creates_pending_payment(): void
{
    $user = $this->makeUser();
    $package = $this->makePackage(['credits' => 50, 'price' => 49]);

    $this->actingAs($user)->post(route('dashboard.credits.checkout', $package), [
        'gateway' => 'manual',
        'amount' => 1,
        'credits' => 999999,
    ])->assertRedirect();

    $payment = PaymentTransaction::sole();
    $this->assertSame('49.00', $payment->amount);
    $this->assertSame(PaymentTransaction::PENDING, $payment->status);
    $this->assertSame(PaymentTransaction::TYPE_CREDIT, $payment->type);
    $this->assertSame($package->id, $payment->payable_id);
}

public function test_successful_credit_payment_credits_wallet_once(): void
{
    $user = $this->makeUser();
    $package = $this->makePackage(['credits' => 150, 'bonus_credits' => 10, 'price' => 129]);
    $payment = $this->pendingCreditPayment($user, $package);

    URL::temporarySignedRoute(...); // use helper to build fake callback
    $this->get($this->fakeCallbackUrl($payment));

    $this->assertSame(PaymentTransaction::SUCCESS, $payment->fresh()->status);
    $this->assertSame(160, app(CreditService::class)->getBalance($user));
    $this->assertDatabaseHas('credit_transactions', ['user_id' => $user->id, 'type' => 'purchase', 'amount' => 160]);
    $this->assertDatabaseHas('credit_wallets', ['user_id' => $user->id, 'total_purchased' => 160]);
    $this->assertSame(1, RevenueEntry::where('payment_transaction_id', $payment->id)->count());

    $this->get($this->fakeCallbackUrl($payment))->assertRedirect();
    $this->assertSame(160, app(CreditService::class)->getBalance($user));
    $this->assertSame(1, RevenueEntry::count());
}

public function test_failed_fake_callback_does_not_credit_wallet(): void
{
    // create payment, call callback with status=FAILED signed URL; assert FAILED, zero balance, no revenue.
}

public function test_credit_checkout_rejects_inactive_package_and_unknown_gateway(): void
{
    // POST inactive package + manual -> 404/validation error; unknown gateway -> validation error.
}
```

The `fakeCallbackUrl()` helper:

```php
protected function fakeCallbackUrl(PaymentTransaction $payment, string $status = 'SUCCESS'): string
{
    return URL::temporarySignedRoute('payments.callback', now()->addMinutes(10), [
        'gateway' => 'fake',
        'order_id' => $payment->order_id,
        'status' => $status,
    ]);
}
```

FakeGateway must respect `status` in the signed query when present (default SUCCESS) and return FAILED/CANCELLED accordingly.

**Step 2: Run and see failure**

```powershell
php artisan test --filter=CreditPurchaseFlowTest
```

**Step 3: Implement**

`PaymentService` public API:

```php
public function checkoutCreditPackage(User $user, CreditPackage $package, string $gateway, ?string $ip = null): array
public function checkoutSubscription(User $user, SubscriptionPlan $plan, string $cycle, string $gateway, ?string $ip = null): array
public function checkoutPromotion(User $user, Listing $listing, string $type, int $days, string $gateway, ?string $ip = null): array
public function handleCallback(string $gatewayKey, Request $request): PaymentTransaction
public function markPaidManually(PaymentTransaction $payment, User $admin): PaymentTransaction
public function refund(PaymentTransaction $payment, float $amount, User $admin, ?string $reason = null): PaymentTransaction
public function gatewayFee(PaymentTransaction $payment): float
public function revenueSource(string $type): string
```

`checkoutCreditPackage`:

- Validate `$package->is_active`; `abort(404)` if not.
- Resolve gateway; if unavailable, `throw ValidationException::withMessages(['gateway' => 'This payment method is not available.'])`.
- Create `PaymentTransaction` with `order_id = (new PaymentTransaction)->generateOrderId()`, user, `TYPE_CREDIT`, gateway, `amount = $package->price`, currency config, status `PENDING`, payable `$package`, description `"{$package->name} credit package"`, `payment_method = $gateway`, `ip_address`, metadata `['credits' => $package->getTotalCredits()]`.
- Call gateway `initiate($payment)`.
- If initiation mode is COMPLETED, call `$this->handleCallback` path? For fake, no; fake returns redirect. Only return `['transaction' => $payment, 'initiation' => $initiation]`.
- Controller stores `$payment->id` in session and returns redirect to initiation URL or payment show for pending/form. For form mode return `view('dashboard.payments.redirect', compact(...))` auto-submitting form. Add that view.
- No direct wallet mutation before callback.

`handleCallback($gatewayKey, Request $request)`:

```php
$gateway = app(GatewayManager::class)->driver($gatewayKey);
if (! $gateway->isAvailable()) {
    throw new InvalidPaymentCallbackException('Gateway is not available.');
}
$result = $gateway->verifyCallback($request);

return DB::transaction(function () use ($result) {
    $payment = PaymentTransaction::where('order_id', $result->orderId)->lockForUpdate()->firstOrFail();
    $terminal = in_array($payment->status, [
        PaymentTransaction::SUCCESS, PaymentTransaction::REFUNDED,
        PaymentTransaction::PARTIALLY_REFUNDED, PaymentTransaction::FAILED,
        PaymentTransaction::CANCELLED,
    ], true);
    if ($terminal && $result->status === PaymentTransaction::SUCCESS) {
        return $payment; // idempotent duplicate
    }
    if ($terminal) {
        return $payment;
    }

    $payment->update([
        'status' => $result->status,
        'gateway_transaction_id' => $result->gatewayTransactionId,
        'gateway_response' => $result->payload,
        'failure_reason' => $result->status === PaymentTransaction::FAILED ? $result->message : null,
    ]);

    if ($result->status === PaymentTransaction::SUCCESS) {
        $payment->update(['paid_at' => now()]);
        $this->fulfill($payment);
        $this->recordRevenue($payment);
    }

    return $payment->fresh();
});
```

`fulfill(PaymentTransaction $payment)` dispatch on `type`:

- `credit_purchase`: guard `CreditTransaction::where('reference_type', PaymentTransaction::class)->where('reference_id', $payment->id)->where('type','purchase')->exists()`; else `app(CreditService::class)->addPurchasedCredits($payment->user, (int) $payment->payable->getTotalCredits(), $payment, ...)`.
- `subscription`: guard existing `Subscription` where `external_subscription_id = order id`; else cancel active subscriptions for user (`status=cancelled`, `cancelled_at=now()`, `ends_at=now()`), create subscription, create `SubscriptionTransaction` completed with type renewal if previous active existed else subscription, `transaction_id = order_id`, metadata payment id.
- `promotion`: guard `ListingPromotion::where('payment_transaction_id', $payment->id)->exists()`; else validate listing; update listing flags/dates `promoted_until = ends_at`, `featured_until = ends_at` as applicable; create ListingPromotion status active.

`recordRevenue`:

```php
if ($payment->revenueEntry()->exists()) return;
$fee = $this->gatewayFee($payment);
$gross = (float) $payment->amount;
$payment->update(['gateway_fee' => $fee, 'net_amount' => $gross - $fee]);
RevenueEntry::create([
    'payment_transaction_id' => $payment->id,
    'user_id' => $payment->user_id,
    'source' => $this->revenueSource($payment->type),
    'gross_amount' => $gross,
    'gateway_fee' => $fee,
    'refund_amount' => 0,
    'net_amount' => $gross - $fee,
    'currency' => $payment->currency,
    'recognized_at' => $payment->paid_at ?? now(),
    'metadata' => ['gateway' => $payment->gateway, 'type' => $payment->type],
]);
```

`gatewayFee`: `percent = config("payments.gateways.{$payment->gateway}.fee_percent", 0)`, `fixed`, return round(gross * percent / 100 + fixed, 2).

`CreditService::addPurchasedCredits(User $user, int $amount, PaymentTransaction $payment, string $description)`: like `addCredits` but increments `total_purchased`, transaction `type=purchase`, `reference_type=PaymentTransaction::class`, `reference_id=$payment->id`, and validates positive. Keep `addCredits` untouched for existing behavior.

`CreditController@index`: pass active packages ordered, gateways from manager, recent purchase transactions, wallet, unlock cost. `CreditController@checkout(Request, CreditPackage)`: validate gateway in available keys; call service; redirect or return redirect/form view. Manual -> `redirect()->route('dashboard.payments.show', $payment)->with('status', $initiation->message)`. Fake -> redirect to signed URL. Form -> view `dashboard.payments.redirect` auto-submitting.

`PaymentHistoryController@show(PaymentTransaction $paymentTransaction)`: authorize `user_id === auth()->id()` else 403/404; load user/payable/revenue; return view. Add route `GET /dashboard/payments/{paymentTransaction}` name `dashboard.payments.show`.

`dashboard/payments/show.blade.php`: status card, order id, amount, gateway, created/paid dates, manual instructions when pending manual, fake "Complete test payment" link when pending fake (derive signed URL in controller? Better pass `$fakeUrl` when gateway fake and pending), return button. Never expose internal admin metadata.

`dashboard/credits.blade.php`: show exact packages; each card form posts to `dashboard.credits.checkout` with gateway select from `$gateways`, hidden nothing price-related. Show current balance and transaction history.

Routes (in dashboard auth group):

```php
Route::get('/credits', [CreditController::class, 'index'])->name('credits');
Route::post('/credits/{package}/checkout', [CreditController::class, 'checkout'])->name('credits.checkout');
Route::get('/payments/{paymentTransaction}', [PaymentHistoryController::class, 'show'])->name('payments.show');
```

Delete the old `credits.purchase` route and update any references.

**Step 4: Run tests**

```powershell
php artisan test --filter=CreditPurchaseFlowTest
php artisan test --filter=PaymentGatewayTest
vendor/bin/pint --dirty
```

**Step 5: Commit**

```powershell
git add app resources routes tests
git commit -m "feat(payments): implement credit checkout fulfilment and revenue"
```

---

## Task 4: Subscriptions, plan benefits, and entitlement enforcement

**Files:**
- Create `app/Services/PlanEntitlementService.php` (full).
- Rewrite `app/Http/Controllers/User/SubscriptionController.php`.
- Update `resources/views/dashboard/subscription.blade.php`.
- Extend `app/Models/Subscription.php` and `app/Services/CreditService.php`.
- Extend `app/Services/ListingService.php`, `app/Http/Controllers/User/ListingManageController.php`.
- Create `tests/Feature/SubscriptionCheckoutTest.php`, `tests/Feature/PlanEntitlementTest.php`.
- Add subscription checkout route.

**Step 1: Write failing tests**

`SubscriptionCheckoutTest`:

```php
public function test_subscription_index_only_lists_plans_for_detected_audience(): void
{
    $owner = $this->makeUser();
    $this->makeListing($owner);
    $this->seed(SubscriptionPlanSeeder::class);

    $this->actingAs($owner)->get(route('dashboard.subscription'))
        ->assertOk()
        ->assertSee('Owner Pro')
        ->assertDontSee('Tenant Pro');
}

public function test_paid_plan_checkout_creates_pending_payment_and_activation_replaces_active_plan(): void
{
    $user = $this->makeUser();
    $plan = $this->makePlan(['audience' => 'owner', 'price_monthly' => 299]);
    $this->actingAs($user)->post(route('dashboard.subscription.checkout', $plan), ['billing_cycle' => 'monthly', 'gateway' => 'manual'])
        ->assertRedirect();
    $payment = PaymentTransaction::sole();
    $this->assertSame('299.00', $payment->amount);

    app(PaymentService::class)->markPaidManually($payment, $this->makeAdmin());

    $subscription = Subscription::sole();
    $this->assertSame($plan->id, $subscription->subscription_plan_id);
    $this->assertSame('monthly', $subscription->billing_cycle);
    $this->assertTrue($subscription->isActive());
    $this->assertDatabaseHas('subscription_transactions', ['user_id' => $user->id, 'status' => 'completed', 'transaction_id' => $payment->order_id]);
}

public function test_buying_another_plan_cancels_previous_active_subscription_immediately(): void
{
    // activate plan A, then activate plan B via paid callback; assert A cancelled and B active, one active row.
}

public function test_free_plan_activation_cancels_paid_plan_without_payment(): void
{
    // paid active, POST free plan monthly; assert no payment created, old cancelled, free active with null ends_at.
}

public function test_paid_checkout_rejects_yearly_price_of_zero_or_inactive_plan(): void
{
    // validation error/none.
}
```

`PlanEntitlementTest`:

```php
public function test_free_owner_plan_limits_listing_creation(): void
{
    $user = $this->makeUser();
    $this->activatePlan($user, ['audience' => 'owner', 'max_listings' => 2, ...]);
    $this->makeListing($user);
    $this->makeListing($user);

    $this->expectException(ValidationException::class);
    app(ListingService::class)->createListing($user, $this->listingData());
}

public function test_plan_unlimited_listings_allows_more_than_two(): void
{
    // max_listings=-1, create 3 via ListingService, assert count 3.
}

public function test_image_limit_uses_active_plan_not_global_setting(): void
{
    config or setting max_images_per_listing = 10; plan max=3; assert app(ListingService)->maxImagesFor($user)===3.
}

public function test_contact_unlock_allowance_uses_plan_column(): void
{
    // plan contact_unlocks_per_month=20; assert CreditService::hasSubscriptionAllowance true until 20 details used.
}
```

**Step 2: Run and see failure**

```powershell
php artisan test --filter=SubscriptionCheckoutTest
php artisan test --filter=PlanEntitlementTest
```

**Step 3: Implement**

`Subscription::isActive()` change:

```php
return $this->status === 'active' && ($this->ends_at === null || $this->ends_at > now());
```

`PlanEntitlementService`:

```php
public function activePlan(User $user): ?SubscriptionPlan
{
    $subscription = $user->activeSubscription;
    return $subscription?->isActive() ? $subscription->plan : null;
}

public function maxListings(User $user): int
{
    return $this->activePlan($user)?->max_listings ?? 2;
}

public function maxImagesFor(User $user): int
{
    $planLimit = $this->activePlan($user)?->max_images_per_listing;
    $global = max(1, (int) setting('max_images_per_listing', 6));
    return $planLimit !== null && $planLimit > 0 ? $planLimit : $global;
}

public function monthlyContactUnlocks(User $user): int
{
    return (int) ($this->activePlan($user)?->contact_unlocks_per_month ?? 0);
}

public function assertCanCreateListing(User $user): void
{
    $limit = $this->maxListings($user);
    if ($limit === -1 || $user->listings()->count() < $limit) return;
    throw ValidationException::withMessages(['listing' => "Your current plan allows {$limit} listings. Upgrade to add more."]);
}
```

`CreditService::hasSubscriptionAllowance` switches to `$subscription->isActive()` and `$subscription->plan->contact_unlocks_per_month` (fallback to features key for backwards compatibility).

`ListingService`: inject `PlanEntitlementService`; call `assertCanCreateListing($user)` at start of `createListing` and `duplicateListing`; add `public function maxImagesFor(User $user): int { return $this->plans->maxImagesFor($user); }`; `uploadImages` uses `maxImagesFor($listing->user)`. `maxImages()` remains global-only for backward compatibility.

`ListingManageController@addImages` validation max uses `$this->listingService->maxImagesFor($request->user())`; retitle error message uses that value. `create()` passes `maxImages` from plan service.

`SubscriptionController@index`: detect audience:

```php
$audience = $request->query('audience');
if (! in_array($audience, ['tenant', 'owner'], true)) {
    $audience = $user->listings()->exists() || $user->hasAnyRole(['Landlord', 'Agent', 'Premium Landlord', 'Property Manager', 'Corporate'])
        ? 'owner' : 'tenant';
}
$plans = SubscriptionPlan::active()->audience($audience)->ordered()->get();
$current = $user->activeSubscription?->load('plan');
```

Pass gateways, current, audience.

`SubscriptionController@checkout(Request, SubscriptionPlan)`:

- `abort_unless($plan->is_active, 404)`.
- Validate `billing_cycle` in monthly/yearly, gateway in `GatewayManager::available()`.
- `$price = $cycle === 'yearly' ? $plan->price_yearly : $plan->price_monthly`.
- If `(float)$price <= 0`: activate free plan directly (DB transaction): cancel active, create subscription with amount 0, starts now, ends null, external id null, billing cycle; flash success; redirect.
- Else call `PaymentService::checkoutSubscription`; same initiation handling as credits.
- Do not allow a tenant-plan purchase by an owner? Enforce audience matches detected audience? Allow explicit audience query but server should validate plan audience equals requested page audience? Simpler: no restriction beyond active; users can buy either. Design says filtered by audience but plan benefits differ. Tests only index filtering. Keep purchase unrestricted.

`checkoutSubscription` validates active plan, cycle price > 0, payable plan, description, metadata `['plan_id','billing_cycle','audience']`.

`fulfill` subscription branch described in Task 3. Ensure `SubscriptionTransaction` metadata includes payment id.

`SubscriptionPlanSeeder` already in Task 1.

**Step 4: Run tests**

```powershell
php artisan test --filter=SubscriptionCheckoutTest
php artisan test --filter=PlanEntitlementTest
php artisan test --filter=CreditServiceTest
vendor/bin/pint --dirty
```

**Step 5: Commit**

```powershell
git add app database resources routes tests
git commit -m "feat(subscriptions): add plan checkout and entitlement enforcement"
```

---

## Task 5: Listing promotions

**Files:**
- Create `app/Http/Controllers/User/ListingPromotionController.php`.
- Create `resources/views/dashboard/listings/promote.blade.php`.
- Update `resources/views/dashboard/listings/index.blade.php`.
- Extend `PaymentService` promotion methods if not already.
- Create `tests/Feature/PromotionCheckoutTest.php`.
- Add promote routes.

**Step 1: Failing tests**

```php
public function test_owner_can_view_promotion_page_for_own_listing_only(): void
{
    $owner = $this->makeUser();
    $listing = $this->makeListing($owner);
    $other = $this->makeUser();

    $this->actingAs($owner)->get(route('dashboard.listings.promote', $listing))->assertOk()->assertSee('Boost');
    $this->actingAs($other)->get(route('dashboard.listings.promote', $listing))->assertForbidden();
}

public function test_promotion_checkout_uses_config_price_and_creates_pending_payment(): void
{
    $listing = $this->makeListing($owner = $this->makeUser());

    $this->actingAs($owner)->post(route('dashboard.listings.promote.checkout', $listing), [
        'type' => 'featured', 'days' => 14, 'gateway' => 'manual', 'price' => 1,
    ])->assertRedirect();

    $payment = PaymentTransaction::sole();
    $this->assertSame('249.00', $payment->amount);
    $this->assertSame(PaymentTransaction::TYPE_PROMOTION, $payment->type);
    $this->assertSame($listing->id, $payment->payable_id);
}

public function test_successful_promotion_payment_sets_listing_flags_and_blocks_repurchase(): void
{
    // fake callback -> assert promotion active, listing is_featured=true, featured_until future;
    // second checkout POST -> validation error "already has an active promotion".
}

public function test_premium_promotion_sets_both_flags_and_boost_only_sets_promoted(): void
{
    // two separate tests/asserts.
}

public function test_invalid_type_or_duration_is_rejected(): void
{
    // type=nope, days=1 -> validation errors; amount unchanged.
}
```

**Step 2: Run failing**

```powershell
php artisan test --filter=PromotionCheckoutTest
```

**Step 3: Implement**

`ListingPromotionController`:

```php
public function show(Request $request, Listing $listing)
{
    $this->authorizeOwner($request->user(), $listing);
    abort_if($listing->promotions()->active()->exists(), 422, 'This listing already has an active promotion.');
    return view('dashboard.listings.promote', [
        'listing' => $listing,
        'types' => config('promotions.types'),
        'gateways' => app(GatewayManager::class)->available(),
    ]);
}

public function checkout(Request $request, Listing $listing, PaymentService $payments)
{
    $this->authorizeOwner($request->user(), $listing);
    $data = $request->validate([
        'type' => ['required', Rule::in(array_keys(config('promotions.types')))],
        'days' => ['required', 'integer'],
        'gateway' => ['required', 'string'],
    ]);
    $durations = config("promotions.types.{$data['type']}.durations");
    if (! array_key_exists($data['days'], $durations)) {
        throw ValidationException::withMessages(['days' => 'Invalid duration for this promotion type.']);
    }
    if ($listing->promotions()->active()->exists()) {
        throw ValidationException::withMessages(['promotion' => 'This listing already has an active promotion.']);
    }
    ['transaction' => $payment, 'initiation' => $initiation] = $payments->checkoutPromotion(
        $request->user(), $listing, $data['type'], (int)$data['days'], $data['gateway'], $request->ip()
    );
    // same initiation handling as credits
}
```

`authorizeOwner`: `abort_unless($user->id === $listing->user_id, 403)`.

`PaymentService::checkoutPromotion` validates type/duration config and no active promotion (again), amount from config, payable listing, metadata type/days.

`fulfill` promotion branch:

- `$endsAt = now()->addDays(metadata['days'])`.
- `$listing->update(['is_promoted' => true/false per boost flag, 'promoted_until' => endsAt for boost/premium, 'is_featured' => true for featured/premium, 'featured_until' => endsAt])`.
- Only set a flag true if configured; do not clear the other existing flag when type is boost.
- `ListingPromotion::create([...status active, starts_at now, ends_at, price, payment_transaction_id])`.
- On duplicate, skip.

Listing columns already exist: `is_promoted`, `promoted_until`, `is_featured`, `featured_until` are in `2026_09_15_000004_create_marketplace_tables.php` and the `Listing` model fillable/casts. No migration is needed. Use the existing `scopeFeatured()`/`scopePromoted()` expiry-aware scopes for display.

Routes:

```php
Route::get('/listings/{listing}/promote', [ListingPromotionController::class, 'show'])->name('listings.promote');
Route::post('/listings/{listing}/promote', [ListingPromotionController::class, 'checkout'])->name('listings.promote.checkout');
```

Promote view: current plan/status, listing title, type tabs/cards, duration select with prices rendered server-side per type, gateway select, submit. Show active promotion end date if exists (though show aborts active; index can link). Add "Promote" button on own listing rows in `dashboard/listings/index.blade.php` only when published/active and no active promotion.

Promotion expiry: add `ListingPromotion::expireDue()` static or scheduled command? Phase scope says promotions activation; display flags should not show expired. Add query scopes/expiry handling:
- `Listing::scopePromoted` existing? Check. Add `activePromotions`? Simpler: on listing index/public display, flags remain true after expiry until cleaned. Add a console command `promotions:expire` that sets listing flags false where `promoted_until <= now()` / `featured_until <= now()` and promotion status expired; schedule daily in `routes/console.php`. Test by calling command. Include in this task:
  - `app/Console/Commands/ExpirePromotions.php`
  - test asserts expired flags cleared and active untouched.
  - schedule `Schedule::command('promotions:expire')->daily();`.
- If columns don't exist, create them.

**Step 4: Run tests**

```powershell
php artisan test --filter=PromotionCheckoutTest
vendor/bin/pint --dirty
```

**Step 5: Commit**

```powershell
git add app database resources routes tests
git commit -m "feat(promotions): add sponsored listing checkout and expiry"
```

---

## Task 6: Admin finance dashboard, manual confirmation, and refunds

**Files:**
- Create `app/Http/Controllers/Admin/AdminFinanceController.php`.
- Create `resources/views/admin/finance/index.blade.php`.
- Update `resources/views/layouts/admin.blade.php` nav.
- Add admin routes.
- Create `tests/Feature/AdminFinanceTest.php`.

**Step 1: Failing tests**

```php
public function test_admin_can_view_finance_dashboard_with_revenue_totals(): void
{
    $admin = $this->makeAdmin();
    $this->makeSuccessfulCreditPayment(gross: 1000, fee: 25); // create via PaymentService or direct rows
    $this->makeSuccessfulPromotionPayment(gross: 249, fee: 0);

    $this->actingAs($admin)->get(route('admin.finance.index'))
        ->assertOk()
        ->assertSee('Gross Volume')
        ->assertSee('1,249.00')
        ->assertSee('Net Revenue');
}

public function test_range_filter_limits_revenue_entries(): void
{
    // entry 40 days old + recent entry; ?range=7 excludes old.
}

public function test_admin_can_mark_a_pending_manual_payment_paid_and_fulfilment_runs_once(): void
{
    $admin = $this->makeAdmin();
    $payment = $this->pendingCreditPayment($user, $package, gateway: 'manual');

    $this->actingAs($admin)->post(route('admin.finance.mark-paid', $payment))->assertRedirect();

    $this->assertSame(PaymentTransaction::SUCCESS, $payment->fresh()->status);
    $this->assertSame(50, app(CreditService::class)->getBalance($user));

    $this->actingAs($admin)->post(route('admin.finance.mark-paid', $payment))->assertRedirect();
    $this->assertSame(50, app(CreditService::class)->getBalance($user));
}

public function test_admin_cannot_mark_non_manual_payment_paid_manually(): void
{
    // fake payment -> validation error, status unchanged.
}

public function test_full_refund_marks_payment_refunded_and_adjusts_revenue(): void
{
    // successful promo payment; refund full; assert payment REFUNDED, revenue refund_amount=gross, net=-fee? (net = gross-fee-refund => -fee)
    // promotion status cancelled, listing flags cleared.
}

public function test_partial_refund_sets_partially_refunded_and_partial_revenue_adjustment(): void
{
    // refund 100 of 249; status PARTIALLY_REFUNDED, revenue refund_amount=100, net=149.
}

public function test_refund_cannot_exceed_remaining_amount_or_zero(): void
{
    // validation errors.
}

public function test_non_admin_cannot_access_finance_routes(): void
{
    // 403 for normal user.
}
```

**Step 2: Run failing**

```powershell
php artisan test --filter=AdminFinanceTest
```

**Step 3: Implement**

`AdminFinanceController@index`:

```php
$range = (int) $request->query('range', 30);
if (! in_array($range, [7, 30, 90], true)) $range = 30;
$from = now()->subDays($range)->startOfDay();
$entries = RevenueEntry::where('recognized_at', '>=', $from);
$gross = (clone $entries)->sum('gross_amount');
$fees = (clone $entries)->sum('gateway_fee');
$refunds = (clone $entries)->sum('refund_amount');
$net = (clone $entries)->sum('net_amount');
$count = (clone $entries)->count();
$gpm = $gross > 0 ? round(($net / $gross) * 100, 1) : 0;
$bySource = (clone $entries)->selectRaw('source, SUM(gross_amount) as gross, SUM(net_amount) as net')->groupBy('source')->get();
$daily = (clone $entries)->selectRaw('DATE(recognized_at) as day, SUM(net_amount) as net')->groupBy('day')->orderBy('day')->get();
$recentPayments = PaymentTransaction::with('user')->latest()->limit(20)->get();
```

View: stat cards (Gross Volume, Gateway Fees, Refunds, Net Revenue, Payments, Gross Margin %), source breakdown, daily list/table, recent payments table with status badges and actions:
- Manual + PENDING: Mark paid button.
- SUCCESS/PARTIALLY_REFUNDED: refund form (amount default remaining, reason optional).
- Statuses color mapped.
- 7/30/90 filter links.

`AdminFinanceController@markPaid(PaymentTransaction $payment, Request $request)`:

```php
if ($payment->gateway !== 'manual') {
    return back()->with('error', 'Only manual payments can be confirmed manually.');
}
try {
    app(PaymentService::class)->markPaidManually($payment, $request->user());
} catch (RuntimeException $e) {
    return back()->with('error', $e->getMessage());
}
AuditLog::log('payment.marked_paid', $payment, null, ['status' => PaymentTransaction::SUCCESS], $request->user()->id);
return back()->with('success', 'Payment marked paid.');
```

`markPaidManually` in PaymentService:

```php
return DB::transaction(function () use ($payment, $admin) {
    $payment = PaymentTransaction::whereKey($payment->id)->lockForUpdate()->firstOrFail();
    if ($payment->isCompleted()) return $payment;
    if (! in_array($payment->status, [PaymentTransaction::CREATED, PaymentTransaction::PENDING], true)) {
        throw new RuntimeException('This payment can no longer be confirmed.');
    }
    $payment->update([
        'status' => PaymentTransaction::SUCCESS,
        'payment_method' => 'manual',
        'gateway_transaction_id' => 'MANUAL-'.$admin->id.'-'.now()->timestamp,
        'paid_at' => now(),
        'gateway_response' => ['confirmed_by' => $admin->id],
    ]);
    $this->fulfill($payment);
    $this->recordRevenue($payment);
    return $payment->fresh();
});
```

`refund(PaymentTransaction $payment, float $amount, User $admin, ?string $reason)`:

- DB transaction lock payment.
- require status SUCCESS or PARTIALLY_REFUNDED else RuntimeException.
- `$remaining = (float)$payment->amount - (float)$payment->refunded_amount`; require `$amount > 0 && $amount <= $remaining` else ValidationException.
- new refunded = old + amount; status = new refunded >= amount ? REFUNDED : PARTIALLY_REFUNDED.
- update payment; revenue entry update refund_amount, net_amount = gross - fee - refunded, metadata merge `refunds` list with admin/amount/reason/date.
- if promotion exists and active: mark promotion cancelled, and clear listing flags only for the flags this promotion set. Multiple promotions impossible by design, so clear `is_promoted=false/promoted_until=null` if type boost/premium; `is_featured=false/featured_until=null` if featured/premium.
- AuditLog `payment.refunded` old/new.
- Admin controller validates `amount` numeric min 0.01 and optional reason max 500; catches ValidationException/RuntimeException to back with error.

Routes in admin group:

```php
Route::get('/finance', [AdminFinanceController::class, 'index'])->name('finance.index');
Route::post('/finance/payments/{paymentTransaction}/mark-paid', [AdminFinanceController::class, 'markPaid'])->name('finance.mark-paid');
Route::post('/finance/payments/{paymentTransaction}/refund', [AdminFinanceController::class, 'refund'])->name('finance.refund');
```

Admin nav: add section/entry `['label' => 'Finance', 'route' => 'admin.finance.index', 'active' => 'admin.finance.*', 'icon' => ...]`, following the existing nav array structure.

**Step 4: Run tests**

```powershell
php artisan test --filter=AdminFinanceTest
vendor/bin/pint --dirty
```

**Step 5: Commit**

```powershell
git add app resources routes tests
git commit -m "feat(admin): add finance dashboard manual confirmation and refunds"
```

---

## Task 7: Registration bonus ledger, backfill, and payment history polish

**Files:**
- Update `app/Http/Controllers/Auth/RegisterController.php`.
- Create `app/Console/Commands/BackfillCreditLedger.php`.
- Create `tests/Feature/CreditLedgerTest.php`.
- Update `resources/views/dashboard/payments/index.blade.php`.
- Create/update `tests/Feature/PaymentHistoryTest.php` or extend `DashboardPagesTest`.
- Update `PaymentHistoryController@index` for statuses/relations.

**Step 1: Failing tests**

`CreditLedgerTest`:

```php
public function test_registration_bonus_creates_auditable_bonus_transaction(): void
{
    $this->post('/register', [
        'name' => 'New User', 'email' => 'new@example.com',
        'phone' => '01711111111', 'password' => 'password',
        'password_confirmation' => 'password', 'role' => 'renter',
        'terms' => '1',
    ]);

    $user = User::where('email', 'new@example.com')->firstOrFail();
    $this->assertSame(50, app(CreditService::class)->getBalance($user));
    $this->assertDatabaseHas('credit_transactions', [
        'user_id' => $user->id, 'type' => 'bonus', 'amount' => 50,
    ]);
}

public function test_backfill_command_adds_one_bonus_entry_for_unledgered_positive_balance(): void
{
    $user = $this->makeUser();
    CreditWallet::create(['user_id' => $user->id, 'balance' => 30, 'total_earned' => 30]);

    $this->artisan('credits:backfill-ledger')->assertSuccessful();
    $this->artisan('credits:backfill-ledger')->assertSuccessful();

    $this->assertSame(1, CreditTransaction::where('user_id', $user->id)->count());
    $this->assertDatabaseHas('credit_transactions', ['user_id' => $user->id, 'type' => 'bonus', 'amount' => 30]);
}
```

`PaymentHistoryTest`:

```php
public function test_payment_history_shows_uppercase_status_and_hides_foreign_payments(): void
{
    $user = $this->makeUser();
    $own = $this->makePayment($user, status: PaymentTransaction::SUCCESS, description: 'Credit purchase');
    $foreign = $this->makePayment($this->makeUser(), status: PaymentTransaction::SUCCESS);

    $this->actingAs($user)->get(route('dashboard.payments.index'))
        ->assertOk()->assertSee($own->order_id)->assertDontSee($foreign->order_id)->assertSee('Success');
}
```

**Step 2: Run failing**

```powershell
php artisan test --filter=CreditLedgerTest
php artisan test --filter=PaymentHistoryTest
```

**Step 3: Implement**

`RegisterController`: after user creation (within existing DB transaction), create wallet with balance 0 and call `app(CreditService::class)->addCredits($user, 50, 'Registration bonus', 'user', $user->id)` but with type bonus. Extend `addCredits` signature with optional last parameter `string $type = 'earn'` and use it in `CreditTransaction::create`. Update call to pass `'bonus'`. Existing callers unaffected.

`BackfillCreditLedger` command signature `credits:backfill-ledger`:

```php
CreditWallet::where('balance', '>', 0)
    ->whereDoesntHave('transactions')
    ->with('user')
    ->chunkById(100, function ($wallets) {
        foreach ($wallets as $wallet) {
            CreditTransaction::create([
                'wallet_id' => $wallet->id,
                'user_id' => $wallet->user_id,
                'type' => 'bonus',
                'amount' => $wallet->balance,
                'balance_after' => $wallet->balance,
                'description' => 'Opening balance (backfilled)',
            ]);
        }
    });
$this->info('Backfilled credit ledger entries.');
```

Requires `CreditWallet::transactions()` relation; add if missing. Command is idempotent via `whereDoesntHave`.

`PaymentHistoryController@index`: eager load `payable`; paginate latest; map status to display labels in the controller or a Blade `@php $labels = [...]` (avoid inline blade gotcha). Use helper method on PaymentTransaction: `statusLabel(): string` mapping uppercase and legacy `completed`; `statusBadgeClass(): string` for Tailwind classes. Add tests for label? History test sees "Success".

`payment/index.blade.php`: use status label/badge, show amount, gateway, date, order id, link to `dashboard.payments.show`, empty state. Ensure no hardcoded ৳ per Phase 04; use `৳` only as currency symbol is okay—use `number_format`.

Also update `tests/Feature/DashboardPagesTest.php` `makeTransaction` status from `'completed'` to `PaymentTransaction::SUCCESS` to align.

**Step 4: Run tests**

```powershell
php artisan test --filter=CreditLedgerTest
php artisan test --filter=PaymentHistoryTest
php artisan test --filter=DashboardPagesTest
vendor/bin/pint --dirty
```

**Step 5: Commit**

```powershell
git add app resources tests
git commit -m "feat(credits): add auditable registration bonus backfill and payment history"
```

---

## Task 8: Full verification, browser QA, and docs

**Step 1: Full automated suite**

```powershell
php artisan test
```

Expected: all green. Fix only regressions caused by this phase. If an unrelated pre-existing failure appears, record it and stop to ask the user.

**Step 2: Fresh database smoke**

```powershell
php artisan migrate:fresh --seed --force
php artisan credits:backfill-ledger
php artisan promotions:expire
```

Verify in tinker/psql-like queries:
- 5 credit packages exact prices/credits.
- 9 subscription plans with audiences and unlock allowances.
- No active generic legacy plans.
- `admin@toletkoi.com` can reach `/admin/finance`.

**Step 3: Browser QA**

Start `php artisan serve` (or existing tunnel) and use `C:\Users\DarkEye-PC\.claude\skills\browser-automation\browser.mjs`.

Pages:
- `/login` -> admin -> `/admin/finance` (200, stat cards, no console/network errors).
- `/dashboard/credits` -> package cards, gateway select.
- Buy credits with fake gateway in local: checkout -> callback -> payment show; wallet balance increases; payment history shows Success; admin finance gross increases.
- `/dashboard/subscription` -> tenant/owner plan filtering; free plan activation; paid fake checkout activation.
- Owner listing promote page -> fake checkout -> flags set; repeat purchase blocked with message.
- `/dashboard/payments` statuses.
- Manual payment -> admin finance Mark Paid -> fulfilment.

Record console/network errors; must be zero.

**Step 4: Docs**

Update:
- `PROJECT_TRACKING/PROJECT_TESTS.md` test count + phase 05 test files.
- `PROJECT_TRACKING/PROJECT_STATUS.md` Phase 05 complete, deferred items.
- `PROJECT_TRACKING/PROJECT_CHANGELOG.md` entry.
- `PROJECT_TRACKING/PROJECT_NEXT_TASK.md` Phase 06 pointer.
- `PROJECT_TRACKING/PROJECT_FEATURE_MATRIX.md` payments/credits/subscriptions/promotions rows.
- `PROJECT_TRACKING/PROJECT_DECISIONS.md` add DEC: gateway abstraction, server pricing, idempotent fulfilment, manual refunds never reverse credits/subscriptions, one active subscription/promotion.
- Design doc status `Approved`.

**Step 5: Final Pint + commit + push**

```powershell
vendor/bin/pint --dirty
php artisan test
git add PROJECT_TRACKING docs app config database resources routes bootstrap tests
git commit -m "docs: record phase 05 monetization completion"
git push origin main
```

---

## Notes For Reviewer

- Verify duplicate fake callbacks cannot double-credit/double-subscribe/double-revenue.
- Verify server-side pricing: posting amount/credits/days price is ignored.
- Verify foreign payment receipts and promote pages return 403/404.
- Verify subscription replacement leaves exactly one active subscription.
- Verify plan limits: listings, images, contact unlocks.
- Verify manual refund adjusts revenue and revokes promotion; credits/subscription untouched.
- Verify manual gateway cannot be marked paid by non-admin and fake/SSL cannot be manually marked paid.
- Verify no secrets logged; callback InvalidPaymentCallbackException messages do not expose config.
