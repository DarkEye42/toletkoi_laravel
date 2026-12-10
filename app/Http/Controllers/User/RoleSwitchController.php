<?php

declare(strict_types=1);

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\RoleChangeLog;
use App\Models\UserRole;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class RoleSwitchController extends Controller
{
    /**
     * Consumer roles eligible for self-service switching.
     */
    public const SWITCHABLE_SLUGS = ['landlord', 'renter', 'tenant'];

    /**
     * Switch the authenticated user's primary role.
     *
     * Accepts both the spec's `target_role` field and the legacy `role` field.
     * Fixed roles can neither switch out of their role nor be switched into.
     */
    public function switch(Request $request): RedirectResponse|JsonResponse
    {
        $target = $request->input('target_role', $request->input('role'));
        $request->merge(['target_role' => $target]);

        $validated = $request->validate([
            'target_role' => ['required', 'string', Rule::in(self::SWITCHABLE_SLUGS)],
        ]);

        $user = $request->user();
        $currentRole = $user->getPrimaryRole();

        if (! $currentRole || ! $currentRole->is_switchable || ! $currentRole->is_active) {
            abort(403, 'Your account role cannot be switched from the user dashboard.');
        }

        $targetRole = Role::where('slug', $validated['target_role'])->first();

        if (! $targetRole || ! $targetRole->is_switchable || ! $targetRole->is_active) {
            $message = 'The selected role is not available for switching.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()->withErrors(['target_role' => $message]);
        }

        if ($currentRole->id === $targetRole->id) {
            $message = "You are already acting as {$targetRole->name}.";

            return $request->expectsJson()
                ? response()->json($this->roleContext($targetRole, $message))
                : back()->with('success', $message);
        }

        DB::transaction(function () use ($user, $currentRole, $targetRole, $request) {
            UserRole::where('user_id', $user->id)->update([
                'is_primary' => false,
                'is_active' => false,
            ]);

            UserRole::updateOrCreate(
                ['user_id' => $user->id, 'role_id' => $targetRole->id],
                ['is_primary' => true, 'is_active' => true]
            );

            $user->syncRoles([$targetRole]);

            RoleChangeLog::create([
                'user_id' => $user->id,
                'old_role_id' => $currentRole->id,
                'new_role_id' => $targetRole->id,
                'action' => 'switch',
                'reason' => 'Self-service role transition in user dashboard.',
                'ip_address' => $request->ip(),
                'user_agent' => (string) $request->userAgent(),
            ]);
        });

        ActivityLog::log(
            'role_switch',
            "Account mode switched from {$currentRole->name} to {$targetRole->name}.",
            $user,
            ['from' => $currentRole->slug, 'to' => $targetRole->slug]
        );

        $message = "Account mode switched to {$targetRole->name}.";

        return $request->expectsJson()
            ? response()->json($this->roleContext($targetRole, $message))
            : back()->with('success', $message);
    }

    /**
     * @return array{message: string, role: array{slug: string, name: string}, perspective: string}
     */
    protected function roleContext(Role $role, string $message): array
    {
        $hostSlugs = ['landlord', 'premium_landlord', 'agent'];

        return [
            'message' => $message,
            'role' => [
                'slug' => $role->slug,
                'name' => $role->name,
            ],
            'perspective' => in_array($role->slug, $hostSlugs, true) ? 'host' : 'seeker',
        ];
    }
}
