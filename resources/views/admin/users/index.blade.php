@extends('layouts.admin')

@section('title', 'Users')
@section('header', 'User Management')

@section('content')
    <div class="space-y-6">

        {{-- Filters --}}
        <form method="GET" action="{{ route('admin.users.index') }}" class="card">
            <div class="card-body p-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <div class="relative lg:col-span-2">
                        <i class="material-icons absolute left-3 top-1/2 -translate-y-1/2 text-gray-300 text-[18px] pointer-events-none">search</i>
                        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search name or email..."
                            class="w-full pl-10 pr-4 py-2.5 bg-gray-50 border-gray-200 rounded-xl text-xs font-medium text-dark focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary placeholder:text-gray-400">
                    </div>

                    <select name="role"
                        class="w-full px-3 py-2.5 bg-gray-50 border-gray-200 rounded-xl text-xs font-medium text-gray-600 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary cursor-pointer">
                        <option value="">All roles</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->name }}" {{ request('role') === $role->name ? 'selected' : '' }}>
                                {{ $role->name }}</option>
                        @endforeach
                    </select>

                    <div class="flex gap-2 items-center">
                        <label
                            class="flex items-center gap-2 text-xs font-medium text-gray-600 cursor-pointer select-none">
                            <input type="checkbox" name="unverified" value="1" @checked(request()->boolean('unverified'))
                                class="rounded border-gray-300 text-primary focus:ring-primary/20">
                            Unverified only
                        </label>
                        <button type="submit" class="btn btn-primary btn-sm shrink-0">Filter</button>
                    </div>
                </div>
            </div>
        </form>

        {{-- User table --}}
        <div class="card">
            <div class="card-header flex items-center justify-between">
                <h5 class="text-base font-bold text-dark mb-0">
                    {{ $users->total() }} user{{ $users->total() == 1 ? '' : 's' }}
                </h5>
                <a href="{{ route('admin.users.create') }}" class="btn btn-primary btn-sm">
                    <i class="material-icons text-[16px]">person_add</i> Add user
                </a>
            </div>

            @if ($users->count())
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Joined</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($users as $user)
                                @php $primaryRole = $user->getPrimaryRole(); @endphp
                                <tr>
                                    <td>
                                        <div class="flex items-center gap-3">
                                            <div
                                                class="w-9 h-9 rounded-full bg-primary/10 flex items-center justify-center text-primary font-bold text-xs uppercase shrink-0">
                                                {{ substr($user->name, 0, 1) }}
                                            </div>
                                            <div class="min-w-0">
                                                <a href="{{ route('admin.users.show', $user) }}"
                                                    class="font-semibold text-dark text-xs hover:text-primary transition-colors line-clamp-1">
                                                    {{ $user->name }}
                                                </a>
                                                <div class="text-[10px] text-muted truncate">{{ $user->email }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span
                                            class="badge {{ in_array($primaryRole?->name, ['Admin', 'Super Admin']) ? 'badge-danger' : ($primaryRole?->name === 'Premium Landlord' ? 'badge-warning' : 'badge-secondary') }}">
                                            {{ $primaryRole?->name ?? '—' }}
                                        </span>
                                    </td>
                                    <td>
                                        <span
                                            class="badge {{ $user->email_verified_at ? 'badge-success' : 'badge-warning' }}">
                                            {{ $user->email_verified_at ? 'Verified' : 'Unverified' }}
                                        </span>
                                    </td>
                                    <td class="text-xs text-muted">{{ $user->created_at->format('M j, Y') }}</td>
                                    <td>
                                        <div class="flex items-center justify-end gap-2">
                                            <a href="{{ route('admin.users.edit', $user) }}"
                                                class="text-xs font-semibold text-primary hover:text-primary-dark transition-colors">Edit</a>
                                            <form method="POST" action="{{ route('admin.users.destroy', $user) }}"
                                                x-data
                                                @submit.prevent="if (confirm('Delete {{ addslashes($user->name) }}? This cannot be undone.')) $el.submit()">
                                                @csrf @method('DELETE')
                                                <button type="submit"
                                                    class="text-xs font-semibold text-danger hover:text-danger-dark transition-colors">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="card-body text-center py-10">
                    <i class="material-icons text-gray-300 text-4xl">group_off</i>
                    <p class="text-sm text-muted mt-2 mb-0">No users match these filters.</p>
                </div>
            @endif

            @if ($users->hasPages())
                <div class="card-body py-4 border-t border-gray-100">{{ $users->links() }}</div>
            @endif
        </div>
    </div>
@endsection
