<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function makeAdmin(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $role = Role::where('name', 'Admin')->first()
            ?? Role::create(['name' => 'Admin', 'slug' => 'admin', 'guard_name' => 'web']);

        $user->assignRole($role);

        return $user;
    }

    protected function validPayload(array $overrides = []): array
    {
        return array_merge([
            'site_name' => 'ToLetKoi',
            'site_tagline' => 'Rent with confidence',
            'contact_email' => 'support@toletkoi.test',
            'contact_phone' => '01700000000',
            'contact_address' => 'Dhaka',
            'default_listing_duration' => 30,
            'listing_retention_days' => 30,
            'contact_unlock_credits' => 2,
            'max_images_per_listing' => 6,
            'max_image_size_kb' => 2048,
            'listing_approval_required' => '1',
            'default_locale' => 'en',
            'meta_title' => 'ToLetKoi',
            'meta_description' => 'Rental listings in Bangladesh',
        ], $overrides);
    }

    public function test_admin_can_view_settings_page(): void
    {
        $this->actingAs($this->makeAdmin())
            ->get('/admin/settings')
            ->assertOk()
            ->assertSee('Platform Settings');
    }

    public function test_admin_update_persists_image_and_approval_settings(): void
    {
        $this->actingAs($this->makeAdmin())
            ->put('/admin/settings', $this->validPayload())
            ->assertRedirect();

        $this->assertSame('2048', SiteSetting::where('key', 'max_image_size_kb')->value('value'));
        $this->assertSame('6', SiteSetting::where('key', 'max_images_per_listing')->value('value'));
        $this->assertSame('true', SiteSetting::where('key', 'listing_approval_required')->value('value'));
        $this->assertSame(1, AuditLog::where('event', 'settings.updated')->count());
    }

    public function test_image_size_below_minimum_is_rejected(): void
    {
        $this->actingAs($this->makeAdmin())
            ->put('/admin/settings', $this->validPayload(['max_image_size_kb' => 100]))
            ->assertSessionHasErrors('max_image_size_kb');

        $this->assertNull(SiteSetting::where('key', 'max_image_size_kb')->value('value'));
    }

    public function test_non_admin_cannot_update_settings(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->put('/admin/settings', $this->validPayload())
            ->assertStatus(403);
    }
}
