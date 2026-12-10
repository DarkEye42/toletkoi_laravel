<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CampaignAttributionTest extends TestCase
{
    use RefreshDatabase;

    private function registerPayload(string $email): array
    {
        return [
            'name' => 'Test User',
            'email' => $email,
            'phone' => '01712345678',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'tenant',
        ];
    }

    public function test_utm_parameters_are_captured_into_the_session(): void
    {
        $this->get('/?utm_source=facebook&utm_medium=social&utm_campaign=winter')->assertOk();

        $this->assertSame('facebook', session('campaign.source'));
        $this->assertSame('social', session('campaign.medium'));
        $this->assertSame('winter', session('campaign.campaign'));
    }

    public function test_first_touch_is_persisted_at_registration_and_never_overwritten(): void
    {
        $this->get('/?utm_source=facebook');
        $this->post('/register', $this->registerPayload('a@example.com'));

        $user = User::where('email', 'a@example.com')->sole();
        $this->assertSame('facebook', $user->utm_source);
        $this->assertNotNull($user->first_seen_at);

        $this->get('/?utm_source=google');
        $this->post('/register', $this->registerPayload('b@example.com'));

        $this->assertSame('facebook', $user->fresh()->utm_source);
    }

    public function test_untagged_visits_leave_attribution_null(): void
    {
        $this->get('/');
        $this->post('/register', $this->registerPayload('c@example.com'));

        $user = User::where('email', 'c@example.com')->sole();

        $this->assertNull($user->utm_source);
        $this->assertNull($user->utm_medium);
        $this->assertNotNull($user->first_seen_at);
    }
}
