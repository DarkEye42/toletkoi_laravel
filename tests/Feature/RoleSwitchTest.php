<?php

namespace Tests\Feature;

use App\Models\RoleChangeLog;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleSwitchTest extends TestCase
{
    use RefreshDatabase;

    protected function makeRole(string $name, string $slug, bool $switchable = true, bool $active = true): Role
    {
        return Role::create([
            'name' => $name,
            'slug' => $slug,
            'guard_name' => 'web',
            'is_switchable' => $switchable,
            'is_active' => $active,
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

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function allowedTransitions(): array
    {
        return [
            'landlord to tenant' => ['landlord', 'tenant'],
            'landlord to renter' => ['landlord', 'renter'],
            'tenant to landlord' => ['tenant', 'landlord'],
            'tenant to renter' => ['tenant', 'renter'],
            'renter to landlord' => ['renter', 'landlord'],
            'renter to tenant' => ['renter', 'tenant'],
        ];
    }

    #[DataProvider('allowedTransitions')]
    public function test_switchable_roles_can_switch_between_each_other(string $from, string $to): void
    {
        $roles = [];

        foreach (['landlord', 'renter', 'tenant'] as $slug) {
            $roles[$slug] = $this->makeRole(ucfirst($slug), $slug);
        }

        $user = $this->makeUserWithRole($roles[$from]);

        $this->actingAs($user)
            ->post('/dashboard/role/switch', ['target_role' => $to])
            ->assertRedirect();

        $user->refresh();

        $this->assertTrue($user->hasRole($roles[$to]));
        $this->assertFalse($user->hasRole($roles[$from]));

        $this->assertDatabaseHas('user_roles', [
            'user_id' => $user->id,
            'role_id' => $roles[$to]->id,
            'is_primary' => true,
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('user_roles', [
            'user_id' => $user->id,
            'role_id' => $roles[$from]->id,
            'is_primary' => false,
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('role_change_logs', [
            'user_id' => $user->id,
            'old_role_id' => $roles[$from]->id,
            'new_role_id' => $roles[$to]->id,
            'action' => 'switch',
        ]);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function fixedRoles(): array
    {
        return [
            'admin' => ['Admin', 'admin'],
            'property manager' => ['Property Manager', 'property_manager'],
            'service provider' => ['Service Provider', 'service_provider'],
            'agent' => ['Agent', 'agent'],
            'premium landlord' => ['Premium Landlord', 'premium_landlord'],
            'staff' => ['Staff', 'staff'],
        ];
    }

    #[DataProvider('fixedRoles')]
    public function test_fixed_roles_cannot_switch_out_of_their_role(string $name, string $slug): void
    {
        $fixed = $this->makeRole($name, $slug, false);
        $tenant = $this->makeRole('Tenant', 'tenant');
        $user = $this->makeUserWithRole($fixed);

        $this->actingAs($user)
            ->post('/dashboard/role/switch', ['target_role' => 'tenant'])
            ->assertForbidden();

        $user->refresh();

        $this->assertTrue($user->hasRole($fixed));
        $this->assertFalse($user->hasRole($tenant));
        $this->assertDatabaseMissing('role_change_logs', ['user_id' => $user->id]);
    }

    public function test_switchable_user_cannot_switch_to_a_fixed_role(): void
    {
        $tenant = $this->makeRole('Tenant', 'tenant');
        $admin = $this->makeRole('Admin', 'admin', false);
        $user = $this->makeUserWithRole($tenant);

        $this->actingAs($user)
            ->post('/dashboard/role/switch', ['target_role' => 'admin'])
            ->assertSessionHasErrors('target_role');

        $user->refresh();

        $this->assertTrue($user->hasRole($tenant));
        $this->assertFalse($user->hasRole($admin));
    }

    public function test_switchable_user_cannot_switch_to_an_inactive_role(): void
    {
        $tenant = $this->makeRole('Tenant', 'tenant');
        $this->makeRole('Renter', 'renter', true, false);
        $user = $this->makeUserWithRole($tenant);

        $this->actingAs($user)
            ->post('/dashboard/role/switch', ['target_role' => 'renter'])
            ->assertSessionHasErrors('target_role');

        $this->assertTrue($user->fresh()->hasRole($tenant));
    }

    public function test_switch_api_returns_json_role_context(): void
    {
        $tenant = $this->makeRole('Tenant', 'tenant');
        $landlord = $this->makeRole('Landlord', 'landlord');
        $user = $this->makeUserWithRole($tenant);

        $this->actingAs($user)
            ->postJson('/api/v1/me/switch-role', ['target_role' => 'landlord'])
            ->assertOk()
            ->assertJsonPath('role.slug', 'landlord')
            ->assertJsonPath('role.name', 'Landlord')
            ->assertJsonPath('perspective', 'host');

        $this->assertTrue($user->fresh()->hasRole($landlord));
    }

    public function test_switch_api_denies_fixed_roles_with_403(): void
    {
        $admin = $this->makeRole('Admin', 'admin', false);
        $this->makeRole('Tenant', 'tenant');
        $user = $this->makeUserWithRole($admin);

        $this->actingAs($user)
            ->postJson('/api/v1/me/switch-role', ['target_role' => 'tenant'])
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->post('/dashboard/role/switch', ['target_role' => 'landlord'])
            ->assertRedirect('/login');
    }

    public function test_role_change_log_serializes_previous_and_new_role_names(): void
    {
        $tenant = $this->makeRole('Tenant', 'tenant');
        $this->makeRole('Landlord', 'landlord');
        $user = $this->makeUserWithRole($tenant);

        $this->actingAs($user)
            ->post('/dashboard/role/switch', ['target_role' => 'landlord'])
            ->assertRedirect();

        $log = RoleChangeLog::where('user_id', $user->id)->firstOrFail();
        $data = $log->toArray();

        $this->assertSame('Tenant', $data['previous_role']);
        $this->assertSame('Landlord', $data['new_role']);
    }

    public function test_profile_page_shows_switch_buttons_for_switchable_roles(): void
    {
        $tenant = $this->makeRole('Tenant', 'tenant');
        $this->makeRole('Landlord', 'landlord');
        $this->makeRole('Renter', 'renter');
        $user = $this->makeUserWithRole($tenant);

        $this->actingAs($user)
            ->get('/dashboard/profile')
            ->assertOk()
            ->assertSee('Account Mode')
            ->assertSee('Switch to Landlord')
            ->assertSee('Switch to Renter')
            ->assertDontSee('Switch to Tenant');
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

    public function test_agent_profile_page_hides_the_role_switch_form(): void
    {
        $agent = $this->makeRole('Agent', 'agent', false);
        $user = $this->makeUserWithRole($agent);

        $this->actingAs($user)
            ->get('/dashboard/profile')
            ->assertOk()
            ->assertDontSee('Account Mode');
    }
}
