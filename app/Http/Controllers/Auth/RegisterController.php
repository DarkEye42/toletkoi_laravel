<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\CreditWallet;
use App\Models\Referral;
use App\Models\ReferralCode;
use App\Models\User;
use App\Models\UserPreference;
use App\Models\UserProfile;
use App\Models\UserRole;
use App\Notifications\WelcomeNotification;
use App\Services\CreditService;
use App\Services\FunnelRecorder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Permission\Models\Role;

class RegisterController extends Controller
{
    /**
     * Show the registration form.
     */
    public function showRegistrationForm()
    {
        return view('auth.register');
    }

    /**
     * Handle the registration request.
     */
    public function register(RegisterRequest $request)
    {
        $validated = $request->validated();

        $referredById = null;
        $referralCode = null;

        $code = $request->input('ref') ?? $request->query('ref') ?? session('referral.code');

        if ($code) {
            $referralCode = ReferralCode::where('code', $code)->where('is_active', true)->first();

            if ($referralCode && $referralCode->user_id !== null) {
                $referredById = $referralCode->user_id;
            }
        }

        $campaign = session('campaign', []);
        $firstSeenAt = session('first_seen_at');

        $user = DB::transaction(function () use ($validated, $referredById, $referralCode, $campaign, $firstSeenAt) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'email_verification_token' => Str::random(60),
                'referral_code_id' => $referralCode?->id,
                'referred_by_id' => $referredById,
                'utm_source' => $campaign['source'] ?? null,
                'utm_medium' => $campaign['medium'] ?? null,
                'utm_campaign' => $campaign['campaign'] ?? null,
                'utm_term' => $campaign['term'] ?? null,
                'utm_content' => $campaign['content'] ?? null,
                'first_seen_at' => $firstSeenAt,
            ]);

            UserProfile::create([
                'user_id' => $user->id,
                'phone' => $validated['phone'] ?? null,
            ]);

            UserPreference::create([
                'user_id' => $user->id,
                'language' => 'bn',
                'currency' => 'BDT',
            ]);

            CreditWallet::create([
                'user_id' => $user->id,
                'balance' => 0,
            ]);

            app(CreditService::class)->addCredits(
                $user,
                50,
                'Registration bonus',
                'user',
                $user->id,
                'bonus'
            );

            $roleSlug = $validated['role'];
            $role = Role::where('slug', $roleSlug)->first();

            if (! $role) {
                $role = Role::create([
                    'name' => ucfirst($roleSlug),
                    'slug' => $roleSlug,
                    'guard_name' => 'web',
                ]);
            }

            $user->assignRole($role);

            UserRole::updateOrCreate(
                ['user_id' => $user->id, 'role_id' => $role->id],
                ['is_primary' => true, 'is_active' => true]
            );

            return $user;
        });

        // Send verification email (queued)
        // Mail::to($user)->send(new VerifyEmail($user));

        // Auto-login
        Auth::login($user);

        app(FunnelRecorder::class)->record('registration');

        // Send welcome notification (queued)
        $user->notify(new WelcomeNotification($user));

        // Handle referral reward after user is created and logged in. A bad,
        // exhausted, or otherwise unusable code must never fail registration.
        if ($referralCode) {
            try {
                Referral::registerReward($user, $referralCode);
            } catch (RuntimeException) {
                // Registration still succeeds; the referral is simply not rewarded.
            }
        }

        // Redirect to email verification
        return redirect()->route('verification.notice')
            ->with('success', 'Registration successful! Please verify your email address. You received 50 welcome credits.');
    }
}
