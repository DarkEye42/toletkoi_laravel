<?php

namespace Tests\Feature;

use App\Models\RoleChangeLog;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Phase 03 admin: user management CRUD, role changes and guards.
 */
class AdminUserManagementTest extends TestCase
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

    protected function makeUserRole(string $name, string $slug): Role
    {
        return Role::where('name', $name)->first()
            ?? Role::create(['name' => $name, 'slug' => $slug, 'guard_name' => 'web']);
    }

    public function test_non_admin_cannot_access_user_management(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/users')->assertStatus(403);
        $this->get('/admin/users/create')->assertStatus(403);
    }

    public function test_admin_can_list_users(): void
    {
        $admin = $this->makeAdmin();
        User::factory()->count(3)->create();

        $response = $this->actingAs($admin)->get('/admin/users');

        $response->assertStatus(200);
        $response->assertSee('4 users');
    }

    public function test_admin_can_search_users(): void
    {
        $admin = $this->makeAdmin();
        User::factory()->create(['name' => 'Zubair Unique', 'email' => 'zubair.unique@example.test']);

        $response = $this->actingAs($admin)->get('/admin/users?q=zubair.unique');

        $response->assertStatus(200);
        $response->assertSee('Zubair Unique');
    }

    public function test_admin_can_create_a_user(): void
    {
        $admin = $this->makeAdmin();
        $this->makeUserRole('Landlord', 'landlord');

        $response = $this->actingAs($admin)->post('/admin/users', [
            'name' => 'New Landlord',
            'email' => 'new.landlord@example.test',
            'password' => 'super-secret-123',
            'role' => 'Landlord',
            'verified' => '1',
        ]);

        $response->assertRedirect();

        $user = User::where('email', 'new.landlord@example.test')->first();
        $this->assertNotNull($user);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue($user->hasRole('Landlord'));
        $this->assertDatabaseHas('user_roles', ['user_id' => $user->id, 'is_primary' => true]);
    }

    public function test_create_validates_unique_email(): void
    {
        $admin = $this->makeAdmin();
        User::factory()->create(['email' => 'taken@example.test']);

        $response = $this->actingAs($admin)->from('/admin/users/create')->post('/admin/users', [
            'name' => 'Dup',
            'email' => 'taken@example.test',
            'password' => 'super-secret-123',
            'role' => 'Landlord',
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_admin_can_update_user_details(): void
    {
        $admin = $this->makeAdmin();
        $target = User::factory()->create();

        $response = $this->actingAs($admin)->put("/admin/users/{$target->id}", [
            'name' => 'Renamed User',
            'email' => 'renamed@example.test',
            'verified' => '1',
        ]);

        $response->assertRedirect();

        $target->refresh();
        $this->assertSame('Renamed User', $target->name);
        $this->assertSame('renamed@example.test', $target->email);
        $this->assertNotNull($target->email_verified_at);
    }

    public function test_admin_can_change_role_with_audit_log(): void
    {
        $admin = $this->makeAdmin();
        $landlord = $this->makeUserRole('Landlord', 'landlord');
        $tenant = $this->makeUserRole('Tenant', 'tenant');

        $target = User::factory()->create();
        $target->assignRole($landlord);
        UserRole::create(['user_id' => $target->id, 'role_id' => $landlord->id, 'is_primary' => true]);

        $response = $this->actingAs($admin)->post("/admin/users/{$target->id}/role", [
            'role' => 'Tenant',
            'reason' => 'Testing role migration',
        ]);

        $response->assertRedirect();
        $this->assertTrue($target->fresh()->hasRole('Tenant'));

        $log = RoleChangeLog::where('user_id', $target->id)->latest()->first();
        $this->assertNotNull($log);
        $this->assertSame($landlord->id, $log->old_role_id);
        $this->assertSame($tenant->id, $log->new_role_id);
        $this->assertSame('Testing role migration', $log->reason);
        $this->assertTrue(UserRole::where('user_id', $target->id)->where('role_id', $tenant->id)->where('is_primary', true)->exists());
    }

    public function test_admin_cannot_change_own_role(): void
    {
        $admin = $this->makeAdmin();
        $this->makeUserRole('Tenant', 'tenant');

        $response = $this->actingAs($admin)->post("/admin/users/{$admin->id}/role", [
            'role' => 'Tenant',
        ]);

        $response->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->hasRole('Admin'));
    }

    public function test_admin_can_toggle_verification(): void
    {
        $admin = $this->makeAdmin();
        $target = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($admin)->post("/admin/users/{$target->id}/toggle-verified");
        $this->assertNull($target->fresh()->email_verified_at);

        $this->actingAs($admin)->post("/admin/users/{$target->id}/toggle-verified");
        $this->assertNotNull($target->fresh()->email_verified_at);
    }

    public function test_admin_cannot_delete_self(): void
    {
        $admin = $this->makeAdmin();

        $response = $this->actingAs($admin)->delete("/admin/users/{$admin->id}");

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_admin_can_delete_another_user(): void
    {
        $admin = $this->makeAdmin();
        $target = User::factory()->create();

        $response = $this->actingAs($admin)->delete("/admin/users/{$target->id}");

        $response->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseMissing('users', ['id' => $target->id]);
    }
}
