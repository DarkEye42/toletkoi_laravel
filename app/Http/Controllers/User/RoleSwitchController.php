<?php

declare(strict_types=1);

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\RoleChangeLog;
use App\Models\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class RoleSwitchController extends Controller
{
    /**
     * Consumer roles eligible for self-service switching in Phase 1.
     */
    protected const SWITCHABLE_SLUGS = ['tenant', 'landlord'];

    /**
     * Fixed/privileged roles that must never be self-assigned or switched out of
     * via the consumer role switcher.
     */
    protected const LOCKED_ROLES = ['Super Admin', 'Admin', 'Staff', 'Service Provider'];

    public function switch(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'string', Rule::in(self::SWITCHABLE_SLUGS)],
        ]);

        $user = $request->user();

        if ($user->hasAnyRole(self::LOCKED_ROLES)) {
            abort(403, 'Your account role cannot be switched from the user dashboard.');
        }

        $targetRole = Role::where('slug', $validated['role'])->first();

        if (!$targetRole || !$targetRole->is_switchable || !$targetRole->is_active) {
            return back()->withErrors(['role' => 'The selected role is not available for switching.']);
        }

        $currentRole = $user->getPrimaryRole();

        if ($currentRole && $currentRole->id === $targetRole->id) {
            return back()->with('success', "You are already acting as {$targetRole->name}.");
        }

        DB::transaction(function () use ($user, $currentRole, $targetRole, $request) {
            UserRole::where('user_id', $user->id)->update(['is_primary' => false]);
            UserRole::updateOrCreate(
                ['user_id' => $user->id, 'role_id' => $targetRole->id],
                ['is_primary' => true, 'is_active' => true]
            );

            $user->syncRoles([$targetRole]);

            RoleChangeLog::create([
                'user_id' => $user->id,
                'old_role_id' => $currentRole?->id,
                'new_role_id' => $targetRole->id,
                'action' => 'switch',
                'reason' => 'Self-service role transition in user dashboard.',
                'ip_address' => $request->ip(),
                'user_agent' => (string) $request->userAgent(),
            ]);
        });

        return back()->with('success', "Account mode switched to {$targetRole->name}.");
    }
}
