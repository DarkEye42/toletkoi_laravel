<?php

namespace Tests\Feature;

use App\Models\CreditPackage;
use App\Models\PaymentTransaction;
use App\Models\RevenueEntry;
use App\Models\User;
use App\Services\CreditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CreditPurchaseFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function makeUser(): User
    {
        return User::factory()->create(['email_verified_at' => now()]);
    }

    protected function makePackage(array $overrides = []): CreditPackage
    {
        return CreditPackage::create(array_merge([
            'name' => 'Starter '.uniqid(),
            'credits' => 50,
            'price' => 49,
            'bonus_credits' => 0,
            'description' => 'Test credit package',
            'is_active' => true,
            'sort_order' => 1,
        ], $overrides));
    }

    protected function pendingCreditPayment(User $user, CreditPackage $package, string $gateway = 'fake'): PaymentTransaction
    {
        return PaymentTransaction::create([
            'order_id' => 'TLK-'.strtoupper(uniqid()),
            'user_id' => $user->id,
            'type' => PaymentTransaction::TYPE_CREDIT,
            'gateway' => $gateway,
            'amount' => $package->price,
            'currency' => 'BDT',
            'status' => PaymentTransaction::PENDING,
            'payable_type' => CreditPackage::class,
            'payable_id' => $package->id,
            'description' => $package->name.' credit package',
            'payment_method' => $gateway,
            'metadata' => ['credits' => $package->getTotalCredits()],
        ]);
    }

    protected function fakeCallbackUrl(PaymentTransaction $payment, string $status = 'SUCCESS'): string
    {
        return URL::temporarySignedRoute('payments.callback', now()->addMinutes(10), [
            'gateway' => 'fake',
            'order_id' => $payment->order_id,
            'status' => $status,
        ]);
    }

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
        $this->assertSame(CreditPackage::class, $payment->payable_type);
        $this->assertSame(50, $payment->metadata['credits']);
    }

    public function test_successful_credit_payment_credits_wallet_once(): void
    {
        $user = $this->makeUser();
        $package = $this->makePackage(['credits' => 150, 'bonus_credits' => 10, 'price' => 129]);
        $payment = $this->pendingCreditPayment($user, $package);

        $this->actingAs($user)->get($this->fakeCallbackUrl($payment))->assertRedirect();

        $this->assertSame(PaymentTransaction::SUCCESS, $payment->fresh()->status);
        $this->assertSame(160, app(CreditService::class)->getBalance($user));
        $this->assertDatabaseHas('credit_transactions', [
            'user_id' => $user->id,
            'type' => 'purchase',
            'amount' => 160,
        ]);
        $this->assertDatabaseHas('credit_wallets', [
            'user_id' => $user->id,
            'total_purchased' => 160,
        ]);
        $this->assertSame(1, RevenueEntry::where('payment_transaction_id', $payment->id)->count());
        $this->assertSame('129.00', $payment->fresh()->net_amount);

        $this->actingAs($user)->get($this->fakeCallbackUrl($payment))->assertRedirect();

        $this->assertSame(160, app(CreditService::class)->getBalance($user));
        $this->assertSame(1, RevenueEntry::count());
    }

    public function test_failed_fake_callback_does_not_credit_wallet(): void
    {
        $user = $this->makeUser();
        $package = $this->makePackage();
        $payment = $this->pendingCreditPayment($user, $package);

        $this->actingAs($user)->get($this->fakeCallbackUrl($payment, PaymentTransaction::FAILED))->assertRedirect();

        $this->assertSame(PaymentTransaction::FAILED, $payment->fresh()->status);
        $this->assertSame(0, app(CreditService::class)->getBalance($user));
        $this->assertSame(0, RevenueEntry::count());
    }

    public function test_credit_checkout_rejects_inactive_package_and_unknown_gateway(): void
    {
        $user = $this->makeUser();
        $inactive = $this->makePackage(['is_active' => false]);
        $active = $this->makePackage(['name' => 'Standard '.uniqid()]);

        $this->actingAs($user)
            ->post(route('dashboard.credits.checkout', $inactive), ['gateway' => 'manual'])
            ->assertNotFound();

        $this->actingAs($user)
            ->post(route('dashboard.credits.checkout', $active), ['gateway' => 'not-a-gateway'])
            ->assertSessionHasErrors('gateway');

        $this->assertSame(0, PaymentTransaction::count());
    }
}
