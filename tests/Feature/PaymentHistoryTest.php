<?php

namespace Tests\Feature;

use App\Models\PaymentTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_history_shows_uppercase_status_and_hides_foreign_payments(): void
    {
        $user = $this->makeUser();
        $own = $this->makePayment($user, status: PaymentTransaction::SUCCESS, description: 'Credit purchase');
        $foreign = $this->makePayment($this->makeUser(), status: PaymentTransaction::SUCCESS);

        $this->actingAs($user)->get(route('dashboard.payments.index'))
            ->assertOk()
            ->assertSee($own->order_id)
            ->assertDontSee($foreign->order_id)
            ->assertSee('Success');
    }

    protected function makeUser(): User
    {
        return User::factory()->create(['email_verified_at' => now()]);
    }

    protected function makePayment(
        User $user,
        string $status = PaymentTransaction::PENDING,
        string $description = 'Payment'
    ): PaymentTransaction {
        return PaymentTransaction::create([
            'order_id' => 'TLK-'.strtoupper(uniqid()),
            'user_id' => $user->id,
            'type' => PaymentTransaction::TYPE_CREDIT,
            'gateway' => 'fake',
            'amount' => 500,
            'currency' => 'BDT',
            'status' => $status,
            'description' => $description,
        ]);
    }
}
