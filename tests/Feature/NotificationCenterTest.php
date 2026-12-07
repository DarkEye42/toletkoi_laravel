<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationCenterTest extends TestCase
{
    use RefreshDatabase;

    protected function verifiedUser(): User
    {
        return User::factory()->create(['email_verified_at' => now()]);
    }

    public function test_verified_user_can_view_dashboard(): void
    {
        $response = $this->actingAs($this->verifiedUser())->get('/dashboard');

        $response->assertStatus(200);
    }

    public function test_verified_user_can_view_notifications_page(): void
    {
        $user = $this->verifiedUser();

        $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\ListingApprovedNotification',
            'data' => ['title' => 'Listing approved', 'message' => 'Your listing is live.'],
        ]);

        $response = $this->actingAs($user)->get('/dashboard/notifications');

        $response->assertStatus(200);
        $response->assertSee('Listing approved');
    }

    public function test_user_can_mark_all_notifications_as_read(): void
    {
        $user = $this->verifiedUser();

        $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\ListingApprovedNotification',
            'data' => ['title' => 'Listing approved', 'message' => 'Your listing is live.'],
        ]);

        $this->assertSame(1, $user->unreadNotifications()->count());

        $response = $this->actingAs($user)->post('/dashboard/notifications/read-all');

        $response->assertRedirect();
        $this->assertSame(0, $user->fresh()->unreadNotifications()->count());
    }

    public function test_guest_is_redirected_from_notifications_page(): void
    {
        $this->get('/dashboard/notifications')->assertRedirect('/login');
    }
}
