<?php

namespace Tests\Feature;

use App\Models\RoleChangeLog;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleSwitchTest extends TestCase
{
    use RefreshDatabase;

    protected function makeRole(string $name, string $slug, bool $switchable = true): Role
    {
        return Role::create([
            'name' => $name,
            'slug' => $slug,
            'guard_name' => 'web',
            'is_switchable' => $switchable,
            'is_active' => true,
        ]);
    }

    protected function makeUserWithRole(Role $role): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole($role);

        UserRole::create([
            'user_id' => $user->id,
            'role_id' => $role->id,
            'is_primary' => true,
            'is_active' => true,
        ]);

        return $user;
    }

    public function test_tenant_can_switch_to_landlord(): void
    {
        $tenant = $this->makeRole('Tenant', 'tenant');
        $landlord = $this->makeRole('Landlord', 'landlord');
        $user = $this->makeUserWithRole($tenant);

        $this->actingAs($user)
            ->post('/dashboard/role/switch', ['role' => 'landlord'])
            ->assertRedirect();

        $user->refresh();
        $this->assertTrue($user->hasRole($landlord));

        $this->assertDatabaseHas('user_roles', [
            'user_id' => $user->id,
            'role_id' => $landlord->id,
            'is_primary' => true,
        ]);
        $this->assertDatabaseHas('role_change_logs', [
            'user_id' => $user->id,
            'old_role_id' => $tenant->id,
            'new_role_id' => $landlord->id,
            'action' => 'switch',
        ]);
        $this->assertSame(1, RoleChangeLog::where('user_id', $user->id)->count());
    }

    public function test_non_switchable_role_is_rejected(): void
    {
        $tenant = $this->makeRole('Tenant', 'tenant');
        $this->makeRole('Admin', 'admin', false);
        $user = $this->makeUserWithRole($tenant);

        $this->actingAs($user)
            ->post('/dashboard/role/switch', ['role' => 'admin'])
            ->assertSessionHasErrors('role');

        $this->assertTrue($user->fresh()->hasRole($tenant));
    }

    public function test_locked_role_user_cannot_switch(): void
    {
        $admin = $this->makeRole('Admin', 'admin', false);
        $tenant = $this->makeRole('Tenant', 'tenant');
        $user = $this->makeUserWithRole($admin);

        $this->actingAs($user)
            ->post('/dashboard/role/switch', ['role' => 'tenant'])
            ->assertStatus(403);

        $this->assertFalse($user->fresh()->hasRole($tenant));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->post('/dashboard/role/switch', ['role' => 'landlord'])
            ->assertRedirect('/login');
    }

    public function test_role_change_log_serializes_previous_and_new_role_names(): void
    {
        $tenant = $this->makeRole('Tenant', 'tenant');
        $this->makeRole('Landlord', 'landlord');
        $user = $this->makeUserWithRole($tenant);

        $this->actingAs($user)
            ->post('/dashboard/role/switch', ['role' => 'landlord'])
            ->assertRedirect();

        $log = RoleChangeLog::where('user_id', $user->id)->firstOrFail();
        $data = $log->toArray();

        $this->assertSame('Tenant', $data['previous_role']);
        $this->assertSame('Landlord', $data['new_role']);
    }

    public function test_consumer_profile_page_shows_the_role_switch_form(): void
    {
        $tenant = $this->makeRole('Tenant', 'tenant');
        $this->makeRole('Landlord', 'landlord');
        $user = $this->makeUserWithRole($tenant);

        $this->actingAs($user)
            ->get('/dashboard/profile')
            ->assertOk()
            ->assertSee('Account Mode')
            ->assertSee('Switch to Landlord');
    }

    public function test_privileged_profile_page_hides_the_role_switch_form(): void
    {
        $admin = $this->makeRole('Admin', 'admin', false);
        $user = $this->makeUserWithRole($admin);

        $this->actingAs($user)
            ->get('/dashboard/profile')
            ->assertOk()
            ->assertDontSee('Account Mode');
    }
}
