@extends('layouts.admin')

@section('title', 'Edit User')
@section('header', 'Edit User')

@section('content')
    <div class="max-w-2xl">
        <form method="POST" action="{{ route('admin.users.update', $user) }}" class="card">
            <div class="card-body p-6 space-y-4">
                @csrf @method('PUT')
                <div>
                    <label class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1 block">Name</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                        class="w-full px-3 py-2.5 bg-gray-50 border-gray-200 rounded-xl text-xs font-medium text-dark focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary">
                </div>
                <div>
                    <label class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1 block">Email</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                        class="w-full px-3 py-2.5 bg-gray-50 border-gray-200 rounded-xl text-xs font-medium text-dark focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary">
                </div>
                <div>
                    <label class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1 block">New password
                        <span class="normal-case font-medium text-gray-400">(leave blank to keep current)</span></label>
                    <input type="password" name="password"
                        class="w-full px-3 py-2.5 bg-gray-50 border-gray-200 rounded-xl text-xs font-medium text-dark focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary">
                </div>
                <label class="flex items-center gap-2 text-xs font-medium text-gray-600 cursor-pointer select-none">
                    <input type="checkbox" name="verified" value="1"
                        @checked(old('verified', $user->email_verified_at !== null))
                        class="rounded border-gray-300 text-primary focus:ring-primary/20">
                    Email verified
                </label>
            </div>
            <div class="card-body p-4 border-t border-gray-100 flex items-center justify-end gap-2">
                <a href="{{ route('admin.users.show', $user) }}" class="btn btn-secondary btn-sm">Cancel</a>
                <button type="submit" class="btn btn-primary btn-sm">Save changes</button>
            </div>
        </form>
    </div>
@endsection
