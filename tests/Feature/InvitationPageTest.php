<?php

namespace Tests\Feature;

use App\Models\Referral;
use App\Models\ReferralClick;
use App\Models\ReferralCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesDashboardFixtures;
use Tests\TestCase;

class InvitationPageTest extends TestCase
{
    use CreatesDashboardFixtures, RefreshDatabase;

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
            ->assertSee('3')
            ->assertSee('1');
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
}
