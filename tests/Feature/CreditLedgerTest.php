<?php

namespace Tests\Feature;

use App\Models\CreditTransaction;
use App\Models\CreditWallet;
use App\Models\User;
use App\Services\CreditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreditLedgerTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_bonus_creates_auditable_bonus_transaction(): void
    {
        $this->post('/register', [
            'name' => 'New User',
            'email' => 'new@example.com',
            'phone' => '01711111111',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'renter',
            'terms' => '1',
        ])->assertRedirect('/email/verify');

        $user = User::where('email', 'new@example.com')->firstOrFail();

        $this->assertSame(50, (int) app(CreditService::class)->getBalance($user));
        $this->assertDatabaseHas('credit_transactions', [
            'user_id' => $user->id,
            'type' => 'bonus',
            'amount' => 50,
        ]);
    }

    public function test_backfill_command_adds_one_bonus_entry_for_unledgered_positive_balance(): void
    {
        $user = $this->makeUser();
        CreditWallet::create(['user_id' => $user->id, 'balance' => 30, 'total_earned' => 30]);

        $this->artisan('credits:backfill-ledger')->assertSuccessful();
        $this->artisan('credits:backfill-ledger')->assertSuccessful();

        $this->assertSame(1, CreditTransaction::where('user_id', $user->id)->count());
        $this->assertDatabaseHas('credit_transactions', [
            'user_id' => $user->id,
            'type' => 'bonus',
            'amount' => 30,
        ]);
    }

    protected function makeUser(): User
    {
        return User::factory()->create(['email_verified_at' => now()]);
    }
}
