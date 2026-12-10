<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProfileRequest;
use App\Models\ActivityLog;
use App\Models\Area;
use App\Models\District;
use App\Models\Division;
use App\Models\User;
use App\Services\FunnelRecorder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class ProfileController extends Controller
{
    /**
     * Show the profile edit form.
     */
    public function edit()
    {
        $user = Auth::user();
        $user->load('profile', 'preferences');

        $divisions = Division::orderBy('name')->get();
        $districts = District::orderBy('name')->get();
        $areas = Area::orderBy('name')->get();

        $currentRole = $user->getPrimaryRole();
        $switchableRoles = collect();

        if ($currentRole && $currentRole->is_switchable && $currentRole->is_active) {
            $switchableRoles = Role::where('is_switchable', true)
                ->where('is_active', true)
                ->whereIn('slug', RoleSwitchController::SWITCHABLE_SLUGS)
                ->where('id', '!=', $currentRole->id)
                ->orderBy('name')
                ->get();
        }

        return view('dashboard.profile.edit', compact(
            'user',
            'divisions',
            'districts',
            'areas',
            'currentRole',
            'switchableRoles'
        ));
    }

    /**
     * Update user profile.
     */
    public function update(ProfileRequest $request)
    {
        $user = Auth::user();
        $validated = $request->validated();

        // Verify current password if changing password (already handled in FormRequest)
        $passwordChanged = $request->filled('password');

        if ($passwordChanged) {
            $user->update(['password' => Hash::make($validated['password'])]);
        }

        // Update user basics
        if ($request->has('name') || $request->has('email')) {
            $user->update($request->only('name', 'email'));
        }

        // Update or create profile
        $profileData = $request->only([
            'phone', 'nid_number', 'bio', 'address',
            'company_name', 'website',
            'division_id', 'district_id', 'area_id',
        ]);

        if ($request->has('social_facebook') || $request->has('facebook')) {
            $profileData['social_facebook'] = $request->input('social_facebook', $request->input('facebook'));
        }
        if ($request->has('social_instagram') || $request->has('instagram')) {
            $profileData['social_instagram'] = $request->input('social_instagram', $request->input('instagram'));
        }
        if ($request->has('social_linkedin') || $request->has('linkedin')) {
            $profileData['social_linkedin'] = $request->input('social_linkedin', $request->input('linkedin'));
        }

        if ($user->profile) {
            $user->profile->update($profileData);
        } else {
            $user->profile()->create($profileData);
        }

        if ($user->markProfileCompleteIfNeeded()) {
            app(FunnelRecorder::class)->record('profile_completion');
        }

        ActivityLog::log('profile_updated', 'Profile updated.', $user);

        if ($passwordChanged) {
            ActivityLog::log('password_changed', 'Account password changed.', $user);
        }

        return back()->with('success', 'Profile updated successfully!');
    }

    /**
     * Update user preferences.
     */
    public function updatePreferences(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'language' => 'sometimes|in:bn,en',
            'currency' => 'sometimes|in:BDT,USD',
            'theme' => 'sometimes|in:light,dark,system',
            'email_notifications' => 'sometimes|boolean',
            'sms_notifications' => 'sometimes|boolean',
            'push_notifications' => 'sometimes|boolean',
        ]);

        $prefsData = $request->only([
            'language', 'currency', 'theme',
            'email_notifications', 'sms_notifications', 'push_notifications',
        ]);

        if ($user->preferences) {
            $user->preferences->update($prefsData);
        } else {
            $user->preferences()->create($prefsData);
        }

        ActivityLog::log('preferences_updated', 'Dashboard preferences updated.', $user);

        return back()->with('success', 'Preferences updated successfully!');
    }
}
