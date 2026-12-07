<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\UserPreference;
use App\Models\UserRole;
use App\Models\CreditWallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class SocialLoginController extends Controller
{
    /**
     * Supported providers.
     */
    protected $providers = ['google', 'facebook'];

    protected function socialiteAvailable(string $provider): bool
    {
        if (!class_exists('Laravel\\Socialite\\Facades\\Socialite')) {
            return false;
        }

        $clientId = config("services.{$provider}.client_id");
        $clientSecret = config("services.{$provider}.client_secret");

        return !empty($clientId) && !empty($clientSecret);
    }

    /**
     * Redirect to the provider's auth page.
     */
    public function redirect(string $provider)
    {
        if (!in_array($provider, $this->providers, true)) {
            abort(404);
        }

        if (!$this->socialiteAvailable($provider)) {
            return redirect()->route('login')
                ->withErrors(['email' => ucfirst($provider) . ' login is not configured yet. Please sign in with your email and password.']);
        }

        return \Laravel\Socialite\Facades\Socialite::driver($provider)->redirect();
    }

    /**
     * Handle the callback from the provider.
     */
    public function callback(string $provider)
    {
        if (!in_array($provider, $this->providers, true)) {
            abort(404);
        }

        if (!$this->socialiteAvailable($provider)) {
            return redirect()->route('login')
                ->withErrors(['email' => ucfirst($provider) . ' login is not configured yet.']);
        }

        try {
            $socialUser = \Laravel\Socialite\Facades\Socialite::driver($provider)->user();

            // Find or create user
            $user = User::where('email', $socialUser->getEmail())->first();

            if (!$user) {
                $user = User::create([
                    'name' => $socialUser->getName() ?? $socialUser->getNickname() ?? 'User',
                    'email' => $socialUser->getEmail(),
                    'password' => Hash::make(Str::random(32)),
                    'email_verified_at' => now(),
                ]);

                UserProfile::create([
                    'user_id' => $user->id,
                    'avatar' => $socialUser->getAvatar(),
                ]);

                UserPreference::create([
                    'user_id' => $user->id,
                    'language' => 'bn',
                    'currency' => 'BDT',
                ]);

                CreditWallet::create([
                    'user_id' => $user->id,
                    'balance' => 50,
                    'total_earned' => 50,
                ]);

                $role = Role::where('slug', 'tenant')->first();
                if ($role) {
                    $user->assignRole($role);
                    UserRole::updateOrCreate(
                        ['user_id' => $user->id, 'role_id' => $role->id],
                        ['is_primary' => true, 'is_active' => true]
                    );
                }
            }

            Auth::login($user, true);

            return redirect()->intended(route('dashboard.index'))
                ->with('success', 'Welcome!');
        } catch (\Throwable $e) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Unable to authenticate with this provider.']);
        }
    }
}
