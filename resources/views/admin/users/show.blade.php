@extends('layouts.admin')

@section('title', $user->name)
@section('header', 'User Detail')

@section('content')
    <div class="space-y-6">

        {{-- Identity card --}}
        <div class="card">
            <div class="card-body p-6 flex flex-col sm:flex-row sm:items-center gap-5">
                <div
                    class="w-16 h-16 rounded-2xl bg-primary/10 flex items-center justify-center text-primary font-black text-xl uppercase shrink-0">
                    {{ substr($user->name, 0, 1) }}
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-lg font-black text-dark mb-0">{{ $user->name }}</h2>
                        <span class="badge badge-secondary">{{ $user->getPrimaryRole()?->name ?? '—' }}</span>
                        <span class="badge {{ $user->email_verified_at ? 'badge-success' : 'badge-warning' }}">
                            {{ $user->email_verified_at ? 'Verified' : 'Unverified' }}</span>
                    </div>
                    <p class="text-xs text-muted mt-1 mb-0">{{ $user->email }} · Joined
                        {{ $user->created_at->format('M j, Y') }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-primary btn-sm">Edit</a>
                    <form method="POST" action="{{ route('admin.users.toggle-verified', $user) }}">
                        @csrf
                        <button type="submit"
                            class="btn {{ $user->email_verified_at ? 'btn-warning' : 'btn-success' }} btn-sm">
                            {{ $user->email_verified_at ? 'Mark unverified' : 'Mark verified' }}
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            {{-- Left column --}}
            <div class="lg:col-span-2 space-y-6">

                {{-- Activity stats --}}
                <div class="grid grid-cols-3 gap-4">
                    <div class="card"><div class="card-body p-4 text-center">
                            <p class="text-xl font-black text-dark mb-0">{{ number_format($stats['listings']) }}</p>
                            <p class="text-[10px] text-muted mb-0">Listings</p>
                        </div></div>
                    <div class="card"><div class="card-body p-4 text-center">
                            <p class="text-xl font-black text-dark mb-0">{{ number_format($stats['favorites']) }}</p>
                            <p class="text-[10px] text-muted mb-0">Favorites</p>
                        </div></div>
                    <div class="card"><div class="card-body p-4 text-center">
                            <p class="text-xl font-black text-dark mb-0">{{ number_format($stats['credits']) }}</p>
                            <p class="text-[10px] text-muted mb-0">Credit balance</p>
                        </div></div>
                </div>

                {{-- Listings --}}
                <div class="card">
                    <div class="card-header"><h5 class="text-base font-bold text-dark mb-0">Listings</h5></div>
                    <div class="overflow-x-auto">
                        <table class="table">
                            <thead>
                                <tr><th>Title</th><th>Status</th><th>Price</th></tr>
                            </thead>
                            <tbody>
                                @forelse ($user->listings()->latest()->limit(10)->get() as $listing)
                                    <tr>
                                        <td><a href="{{ route('admin.listings.show', $listing) }}"
                                                class="text-xs font-semibold text-dark hover:text-primary transition-colors">{{ Str::limit($listing->title, 40) }}</a>
                                        </td>
                                        <td><span class="badge badge-secondary">{{ ucfirst($listing->status) }}</span></td>
                                        <td class="text-xs font-bold text-dark">৳{{ number_format($listing->price) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-center text-xs text-muted py-6">No listings.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Role history --}}
                <div class="card">
                    <div class="card-header"><h5 class="text-base font-bold text-dark mb-0">Role History</h5></div>
                    <div class="card-body">
                        @forelse ($roleLogs as $log)
                            <div class="flex items-center justify-between py-2.5 {{ !$loop->last ? 'border-b border-gray-50' : '' }}">
                                <div>
                                    <p class="text-xs font-semibold text-dark mb-0">
                                        {{ $log->previousRole?->name ?? '—' }} → {{ $log->newRole?->name ?? '—' }}</p>
                                    <p class="text-[10px] text-muted mb-0">
                                        {{ $log->created_at->diffForHumans() }}
                                        @if ($log->reason) · {{ $log->reason }} @endif</p>
                                </div>
                                <span class="text-[10px] text-gray-400">{{ $log->ip_address }}</span>
                            </div>
                        @empty
                            <p class="text-xs text-muted text-center py-4 mb-0">No role changes recorded.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- Right column: role change --}}
            <div class="space-y-6">
                <div class="card">
                    <div class="card-header"><h5 class="text-base font-bold text-dark mb-0">Change Role</h5></div>
                    <form method="POST" action="{{ route('admin.users.change-role', $user) }}" class="card-body space-y-3">
                        @csrf
                        <div>
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1 block">New
                                role</label>
                            <select name="role" required
                                class="w-full px-3 py-2.5 bg-gray-50 border-gray-200 rounded-xl text-xs font-medium text-gray-600 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary cursor-pointer">
                                @foreach (\Spatie\Permission\Models\Role::orderBy('name')->get() as $role)
                                    <option value="{{ $role->name }}"
                                        @selected($role->name === $user->getPrimaryRole()?->name)>{{ $role->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1 block">Reason
                                (audited)</label>
                            <textarea name="reason" rows="3" maxlength="500"
                                class="w-full px-3 py-2.5 bg-gray-50 border-gray-200 rounded-xl text-xs font-medium text-dark focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
                                placeholder="Why is this role changing?"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm w-full">Update role</button>
                    </form>
                </div>

                <div class="card">
                    <div class="card-header"><h5 class="text-base font-bold text-dark mb-0 text-danger">Danger Zone</h5>
                    </div>
                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="card-body" x-data
                        @submit.prevent="if (confirm('Delete {{ addslashes($user->name) }}? This cannot be undone.')) $el.submit()">
                        @csrf @method('DELETE')
                        <p class="text-xs text-muted mb-3">Permanently removes this user and detaches their listings.</p>
                        <button type="submit" class="btn btn-danger btn-sm w-full">Delete user</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
