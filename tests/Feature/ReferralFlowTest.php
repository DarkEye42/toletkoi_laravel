<?php

namespace Tests\Feature;

use App\Models\CreditTransaction;
use App\Models\Referral;
use App\Models\ReferralClick;
use App\Models\ReferralCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesDashboardFixtures;
use Tests\TestCase;

class ReferralFlowTest extends TestCase
{
    use CreatesDashboardFixtures, RefreshDatabase;

    public function test_registration_with_a_referral_code_creates_a_qualified_referral_and_rewards_once(): void
    {
        $referrer = $this->verifiedUser();
        $code = ReferralCode::forUser($referrer);

        $this->post('/register', [
            'name' => 'Referred Friend',
            'email' => 'friend@example.com',
            'phone' => '01712345678',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'tenant',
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
            ->where('reference_type', Referral::class)
            ->sum('amount');
        $this->assertSame(50.0, (float) $balance);
    }

    public function test_a_replayed_registration_event_does_not_double_reward(): void
    {
        $referrer = $this->verifiedUser();
        $code = ReferralCode::forUser($referrer);
        $referred = $this->verifiedUser();

        Referral::registerReward($referred, $code);
        Referral::registerReward($referred, $code);

        $this->assertSame(1, Referral::count());
        $this->assertSame(1, CreditTransaction::where('user_id', $referrer->id)->where('reference_type', Referral::class)->count());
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
}
