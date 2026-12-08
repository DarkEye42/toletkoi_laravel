<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserProfile;
use App\Models\UserPreference;
use App\Models\CreditWallet;
use Spatie\Permission\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_loads(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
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

    public function test_user_can_logout(): void
    {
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
