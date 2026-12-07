<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RoleChangeLog;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class AdminUserController extends Controller
{
    /**
     * Paginated user list with search and role filters.
     */
    public function index(Request $request)
    {
        $users = User::query()
            ->with(['profile', 'userRoles.role', 'roles'])
            ->when($request->filled('role'), fn ($q) => $q->whereHas(
                'roles',
                fn ($r) => $r->where('name', $request->input('role'))
            ))
            ->when($request->boolean('unverified'), fn ($q) => $q->whereNull('email_verified_at'))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = $request->input('q');
                $q->where(fn ($sub) => $sub
                    ->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%"));
            })
            ->when($request->input('sort') === 'oldest', fn ($q) => $q->oldest(), fn ($q) => $q->latest())
            ->paginate(20)
            ->withQueryString();

        $roles = Role::orderBy('name')->get();

        $counts = [
            'all' => User::count(),
            'unverified' => User::whereNull('email_verified_at')->count(),
        ];
        foreach ($roles as $role) {
            $counts['role_'.$role->id] = DB::table('model_has_roles')
                ->where('role_id', $role->id)
                ->where('model_type', User::class)
                ->count();
        }

        return view('admin.users.index', compact('users', 'roles', 'counts'));
    }

    /**
     * User detail: profile, listings, credits, role history.
     */
    public function show(User $user)
    {
        $user->load(['profile', 'userRoles.role']);

        $stats = [
            'listings' => $user->listings()->count(),
            'favorites' => $user->favorites()->count(),
            'credits' => $user->creditWallet?->balance ?? 0,
        ];

        $roleLogs = RoleChangeLog::where('user_id', $user->id)
            ->with(['previousRole', 'newRole'])
            ->latest()
            ->limit(20)
            ->get();

        return view('admin.users.show', compact('user', 'stats', 'roleLogs'));
    }

    /**
     * Create form.
     */
    public function create()
    {
        return view('admin.users.create', ['roles' => Role::orderBy('name')->get()]);
    }

    /**
     * Store a new user with an initial role.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::defaults()],
            'role' => ['required', 'string', Rule::exists('roles', 'name')],
            'verified' => ['nullable', 'boolean'],
        ]);

        $user = DB::transaction(function () use ($validated, $request) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
            ]);
            if ($request->boolean('verified')) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            $this->assignUserRole($user, $validated['role'], $request->user(), 'Initial role assigned at creation.');

            return $user;
        });

        return redirect()->route('admin.users.show', $user)
            ->with('success', "User \"{$user->name}\" created.");
    }

    /**
     * Edit form.
     */
    public function edit(User $user)
    {
        return view('admin.users.edit', [
            'user' => $user,
            'roles' => Role::orderBy('name')->get(),
        ]);
    }

    /**
     * Update name/email and optionally the password.
     */
    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', Password::defaults()],
            'verified' => ['nullable', 'boolean'],
        ]);

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'email_verified_at' => $request->boolean('verified') ? ($user->email_verified_at ?? now()) : null,
        ];

        if (! empty($validated['password'])) {
            $data['password'] = $validated['password'];
        }

        $user->update($data);

        return redirect()->route('admin.users.show', $user)
            ->with('success', "User \"{$user->name}\" updated.");
    }

    /**
     * Change a user's primary role with a full audit trail.
     */
    public function changeRole(Request $request, User $user)
    {
        $validated = $request->validate([
            'role' => ['required', 'string', Rule::exists('roles', 'name')],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        if ($user->id === $request->user()->id && $validated['role'] !== $user->getPrimaryRole()?->name) {
            return back()->with('error', 'You cannot change your own role.');
        }

        $previous = $user->getPrimaryRole()?->name;

        if ($previous === $validated['role']) {
            return back()->with('error', "\"{$user->name}\" already has the \"{$validated['role']}\" role.");
        }

        DB::transaction(function () use ($user, $validated, $request, $previous) {
            $this->assignUserRole($user, $validated['role'], $request->user(), $validated['reason'] ?? null, $previous);
        });

        return back()->with('success', "\"{$user->name}\" role changed from \"".($previous ?? 'none')."\" to \"{$validated['role']}\".");
    }

    /**
     * Toggle email verification state.
     */
    public function toggleVerified(User $user)
    {
        $user->forceFill([
            'email_verified_at' => $user->email_verified_at ? null : now(),
        ])->save();

        return back()->with(
            'success',
            $user->email_verified_at
                ? "\"{$user->name}\" marked as verified."
                : "\"{$user->name}\" marked as unverified."
        );
    }

    /**
     * Delete a user. Guards: cannot delete self, cannot delete the last Super Admin.
     */
    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        $superAdminRoleId = Role::where('name', 'Super Admin')->value('id');
        if ($superAdminRoleId && $user->userRoles()->where('role_id', $superAdminRoleId)->exists()) {
            $superAdminCount = UserRole::where('role_id', $superAdminRoleId)
                ->whereHas('user', fn ($q) => $q->whereKeyNot($user->id))
                ->count();
            if ($superAdminCount === 0) {
                return back()->with('error', 'You cannot delete the last Super Admin.');
            }
        }

        $name = $user->name;
        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', "User \"{$name}\" deleted.");
    }

    /**
     * Assign (or replace the primary) role, keeping user_roles + spatie in sync
     * and writing the RoleChangeLog audit entry.
     */
    protected function assignUserRole(User $user, string $roleName, User $actor, ?string $reason = null, ?string $previousName = null): void
    {
        $role = Role::where('name', $roleName)->firstOrFail();

        $previousRoleId = UserRole::where('user_id', $user->id)->where('is_primary', true)->value('role_id')
            ?? ($previousName ? Role::where('name', $previousName)->value('id') : null);

        // Replace the primary role in the custom pivot.
        UserRole::where('user_id', $user->id)->update(['is_primary' => false]);
        UserRole::updateOrCreate(
            ['user_id' => $user->id, 'role_id' => $role->id],
            ['is_primary' => true, 'is_active' => true]
        );

        // Keep spatie's permission pivot in sync and revoke previous roles so
        // demoting a privileged user (e.g. Admin -> Tenant) revokes access.
        $user->syncRoles([$role]);

        RoleChangeLog::create([
            'user_id' => $user->id,
            'old_role_id' => $previousRoleId,
            'new_role_id' => $role->id,
            'action' => 'changed',
            'reason' => $reason,
            'ip_address' => request()->ip(),
            'user_agent' => (string) request()->userAgent(),
        ]);
    }
}
