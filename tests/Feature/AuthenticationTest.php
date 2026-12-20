<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_loads(): void
    {
        $this->get('/login')
            ->assertStatus(200)
            ->assertSee('<meta name="color-scheme" content="light dark">', false)
            ->assertSee('data-theme-toggle', false)
            ->assertSee('name="remember" value="1"', false);
    }

    public function test_register_page_loads(): void
    {
        $response = $this->get('/register');
        $response->assertStatus(200);
    }

    public function test_user_can_register(): void
    {
        // Create role first (Spatie)
        Role::create(['name' => 'tenant', 'slug' => 'tenant', 'guard_name' => 'web']);

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'phone' => '01712345678',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'tenant',
        ]);

        $response->assertRedirect('/email/verify');

        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'name' => 'Test User',
        ]);

        // Check related records created
        $user = User::where('email', 'test@example.com')->first();
        $this->assertNotNull($user);
        $this->assertDatabaseHas('user_profiles', ['user_id' => $user->id, 'phone' => '01712345678']);
        $this->assertDatabaseHas('user_preferences', ['user_id' => $user->id, 'language' => 'bn']);
        $this->assertDatabaseHas('credit_wallets', ['user_id' => $user->id, 'balance' => 50]);
    }

    public function test_user_can_login(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('password'),
            'email_verified_at' => now(),
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_can_login_with_remember_me_enabled(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('password'),
            'email_verified_at' => now(),
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'remember' => '1',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->remember_token);
    }

    public function test_user_dashboard_exposes_the_theme_selector(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('<meta name="color-scheme" content="light dark">', false)
            ->assertSee('data-theme-toggle', false);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function privilegedLoginRoles(): array
    {
        return [
            'admin' => ['Admin', 'admin'],
            'super admin' => ['Super Admin', 'super-admin'],
        ];
    }

    #[DataProvider('privilegedLoginRoles')]
    public function test_privileged_user_is_redirected_to_admin_dashboard(string $roleName, string $roleSlug): void
    {
        $role = Role::create(['name' => $roleName, 'slug' => $roleSlug, 'guard_name' => 'web']);
        $user = User::factory()->create([
            'password' => bcrypt('password'),
            'email_verified_at' => now(),
        ]);
        $user->assignRole($role);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/admin');

        $this->assertAuthenticatedAs($user);
    }

    #[DataProvider('privilegedLoginRoles')]
    public function test_privileged_login_does_not_follow_client_dashboard_intent(string $roleName, string $roleSlug): void
    {
        $role = Role::create(['name' => $roleName, 'slug' => $roleSlug, 'guard_name' => 'web']);
        $user = User::factory()->create([
            'password' => bcrypt('password'),
            'email_verified_at' => now(),
        ]);
        $user->assignRole($role);

        $this->get('/dashboard')->assertRedirect('/login');

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/admin');

        $this->assertAuthenticatedAs($user);
    }

    public function test_user_can_logout(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user);

        $response = $this->post('/logout');
        $response->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_unauthenticated_user_redirected_to_login(): void
    {
        $response = $this->get('/dashboard');
        $response->assertRedirect('/login');
    }

    public function test_renter_can_register(): void
    {
        $renter = Role::create(['name' => 'Renter', 'slug' => 'renter', 'guard_name' => 'web']);

        $this->post('/register', [
            'name' => 'Renter User',
            'email' => 'renter@example.com',
            'phone' => '01712345678',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'renter',
        ])->assertRedirect('/email/verify');

        $user = User::where('email', 'renter@example.com')->firstOrFail();
        $this->assertTrue($user->hasRole($renter));
    }

    public function test_phone_is_required_for_registration(): void
    {
        Role::create(['name' => 'Tenant', 'slug' => 'tenant', 'guard_name' => 'web']);

        $this->post('/register', [
            'name' => 'No Phone',
            'email' => 'nophone@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'tenant',
        ])->assertSessionHasErrors('phone');

        $this->assertDatabaseMissing('users', ['email' => 'nophone@example.com']);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function privilegedRegistrationRoles(): array
    {
        return [
            'admin' => ['admin'],
            'super admin' => ['super_admin'],
            'staff' => ['staff'],
        ];
    }

    #[DataProvider('privilegedRegistrationRoles')]
    public function test_privileged_roles_cannot_self_register(string $role): void
    {
        $this->post('/register', [
            'name' => 'Privileged User',
            'email' => 'privileged@example.com',
            'phone' => '01712345678',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => $role,
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'privileged@example.com']);
    }

    public function test_register_page_offers_renter_but_not_privileged_roles(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('Renter')
            ->assertDontSee('Super Admin')
            ->assertDontSee('Staff');
    }
}
