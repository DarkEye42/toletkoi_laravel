<?php

namespace Tests\Feature;

use App\Models\PaymentTransaction;
use App\Models\RevenueEntry;
use App\Models\Verification;
use App\Models\VerificationType;
use Database\Seeders\VerificationTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\CreatesDashboardFixtures;
use Tests\TestCase;

class VerificationCheckoutTest extends TestCase
{
    use RefreshDatabase;
    use CreatesDashboardFixtures;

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
}
