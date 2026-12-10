<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesDashboardFixtures;
use Tests\TestCase;

class ActivityHistoryTest extends TestCase
{
    use CreatesDashboardFixtures;
    use RefreshDatabase;

    public function test_activity_page_only_shows_the_authenticated_users_entries(): void
    {
        $user = $this->verifiedUser();
        $other = $this->verifiedUser();

        ActivityLog::create([
            'user_id' => $user->id,
            'type' => 'profile_updated',
            'description' => 'Updated the account profile.',
        ]);
        ActivityLog::create([
            'user_id' => $other->id,
            'type' => 'profile_updated',
            'description' => 'Another user profile update.',
        ]);

        $this->actingAs($user)
            ->get('/dashboard/activity')
            ->assertOk()
            ->assertSee('Activity History')
            ->assertSee('Updated the account profile.')
            ->assertDontSee('Another user profile update.');
    }

    public function test_profile_update_is_recorded_in_activity_history(): void
    {
        $user = $this->verifiedUser();

        $this->actingAs($user)
            ->put('/dashboard/profile', [
                'name' => 'Updated Name',
                'phone' => '+8801700000000',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'type' => 'profile_updated',
            'description' => 'Profile updated.',
        ]);
    }

    public function test_login_is_recorded_in_activity_history(): void
    {
        $user = $this->verifiedUser(['password' => bcrypt('secret-password')]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'secret-password',
        ])->assertRedirect('/dashboard');

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'type' => 'login',
            'description' => 'Signed in to the dashboard.',
        ]);
    }
}
