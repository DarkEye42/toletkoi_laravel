<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Tests\TestCase;

class PasswordPolicyTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        PasswordRule::defaults(fn () => PasswordRule::min(8));

        parent::tearDown();
    }

    public function test_password_reset_rejects_passwords_below_the_configured_policy(): void
    {
        PasswordRule::defaults(fn () => PasswordRule::min(12));

        $user = User::factory()->create(['email' => 'reset-short@example.com']);
        $token = Password::createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'shortpass1',
            'password_confirmation' => 'shortpass1',
        ])->assertSessionHasErrors('password');
    }

    public function test_password_reset_accepts_passwords_meeting_the_configured_policy(): void
    {
        PasswordRule::defaults(fn () => PasswordRule::min(12));

        $user = User::factory()->create(['email' => 'reset-long@example.com']);
        $token = Password::createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'longpassword1',
            'password_confirmation' => 'longpassword1',
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check('longpassword1', $user->fresh()->password));
    }
}
