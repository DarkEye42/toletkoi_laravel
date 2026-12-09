@extends('layouts.dashboard')

@section('title', 'Edit Profile')
@section('header', 'Profile Settings')

@section('content')
<div class="max-w-3xl space-y-8">

    {{-- Account Role Switching (Landlord / Renter / Tenant only) --}}
    @if($switchableRoles->isNotEmpty())
        <div class="rounded-2xl bg-white p-6 shadow-sm border border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-semibold text-dark">Account Mode</h3>
                <p class="text-xs text-muted mt-1 mb-0">
                    Current mode: <span class="font-bold text-primary">{{ $currentRole?->name }}</span>.
                    Switch between Landlord, Renter and Tenant modes.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @foreach($switchableRoles as $role)
                    <form action="{{ route('dashboard.role.switch') }}" method="POST">
                        @csrf
                        <input type="hidden" name="target_role" value="{{ $role->slug }}">
                        <button type="submit" class="rounded-lg border border-primary bg-primary/5 px-4 py-2 text-xs font-bold text-primary hover:bg-primary hover:text-white transition">
                            Switch to {{ $role->name }}
                        </button>
                    </form>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Profile Form --}}
    <form action="{{ route('dashboard.profile.update') }}" method="POST" class="rounded-2xl bg-white p-6 shadow-sm border border-gray-100 space-y-6">
        @csrf
        @method('PUT')

        <h3 class="text-lg font-semibold text-dark">Personal Information</h3>

        <div class="grid gap-6 sm:grid-cols-2">
            <div>
                <label for="name" class="block text-sm font-medium text-gray-700">Full Name *</label>
                <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required
                       class="mt-1 block w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2.5 text-xs font-medium text-gray-700 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="email" class="block text-sm font-medium text-gray-700">Email *</label>
                <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required
                       class="mt-1 block w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2.5 text-xs font-medium text-gray-700 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="phone" class="block text-sm font-medium text-gray-700">Phone</label>
                <input type="text" id="phone" name="phone" value="{{ old('phone', $user->profile?->phone) }}"
                       class="mt-1 block w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2.5 text-xs font-medium text-gray-700 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
            </div>

            <div>
                <label for="company_name" class="block text-sm font-medium text-gray-700">Company Name</label>
                <input type="text" id="company_name" name="company_name" value="{{ old('company_name', $user->profile?->company_name) }}"
                       class="mt-1 block w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2.5 text-xs font-medium text-gray-700 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
            </div>
        </div>

        <div>
            <label for="bio" class="block text-sm font-medium text-gray-700">Bio</label>
            <textarea id="bio" name="bio" rows="3" class="mt-1 block w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2.5 text-xs font-medium text-gray-700 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">{{ old('bio', $user->profile?->bio) }}</textarea>
        </div>

        <div>
            <label for="address" class="block text-sm font-medium text-gray-700">Address</label>
            <input type="text" id="address" name="address" value="{{ old('address', $user->profile?->address) }}"
                   class="mt-1 block w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2.5 text-xs font-medium text-gray-700 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
        </div>

        {{-- Location --}}
        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <label for="division_id" class="block text-sm font-medium text-gray-700">Division</label>
                <select id="division_id" name="division_id" class="mt-1 block w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2.5 text-xs font-medium text-gray-700 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                    <option value="">Select Division</option>
                    @foreach($divisions as $div)
                        <option value="{{ $div->id }}" {{ old('division_id', $user->profile?->division_id) == $div->id ? 'selected' : '' }}>{{ $div->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="district_id" class="block text-sm font-medium text-gray-700">District</label>
                <select id="district_id" name="district_id" class="mt-1 block w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2.5 text-xs font-medium text-gray-700 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                    <option value="">Select District</option>
                    @foreach($districts as $dist)
                        <option value="{{ $dist->id }}" {{ old('district_id', $user->profile?->district_id) == $dist->id ? 'selected' : '' }}>{{ $dist->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="area_id" class="block text-sm font-medium text-gray-700">Area</label>
                <select id="area_id" name="area_id" class="mt-1 block w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2.5 text-xs font-medium text-gray-700 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                    <option value="">Select Area</option>
                    @foreach($areas as $area)
                        <option value="{{ $area->id }}" {{ old('area_id', $user->profile?->area_id) == $area->id ? 'selected' : '' }}>{{ $area->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Social Links --}}
        <h4 class="font-medium text-dark pt-4 border-t border-gray-100">Social Links</h4>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="website" class="block text-sm font-medium text-gray-700">Website</label>
                <input type="url" id="website" name="website" value="{{ old('website', $user->profile?->website) }}" placeholder="https://"
                       class="mt-1 block w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2.5 text-xs font-medium text-gray-700 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
            </div>
            <div>
                <label for="social_facebook" class="block text-sm font-medium text-gray-700">Facebook</label>
                <input type="url" id="social_facebook" name="social_facebook" value="{{ old('social_facebook', $user->profile?->social_facebook) }}" placeholder="https://facebook.com/..."
                       class="mt-1 block w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2.5 text-xs font-medium text-gray-700 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
            </div>
            <div>
                <label for="social_instagram" class="block text-sm font-medium text-gray-700">Instagram</label>
                <input type="url" id="social_instagram" name="social_instagram" value="{{ old('social_instagram', $user->profile?->social_instagram) }}" placeholder="https://instagram.com/..."
                       class="mt-1 block w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2.5 text-xs font-medium text-gray-700 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
            </div>
            <div>
                <label for="social_linkedin" class="block text-sm font-medium text-gray-700">LinkedIn</label>
                <input type="url" id="social_linkedin" name="social_linkedin" value="{{ old('social_linkedin', $user->profile?->social_linkedin) }}" placeholder="https://linkedin.com/..."
                       class="mt-1 block w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2.5 text-xs font-medium text-gray-700 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
            </div>
        </div>

        <div class="flex justify-end pt-4">
            <button type="submit" class="rounded-lg bg-primary px-6 py-3 text-sm font-bold text-white shadow-sm hover:bg-primary-dark transition">
                Save Changes
            </button>
        </div>
    </form>

    {{-- Change Password --}}
    <form action="{{ route('dashboard.profile.update') }}" method="POST" class="rounded-2xl bg-white p-6 shadow-sm border border-gray-100 space-y-6">
        @csrf
        @method('PUT')

        <h3 class="text-lg font-semibold text-dark">Change Password</h3>

        <div>
            <label for="current_password" class="block text-sm font-medium text-gray-700">Current Password</label>
            <input type="password" id="current_password" name="current_password"
                   class="mt-1 block w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2.5 text-xs font-medium text-gray-700 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
            @error('current_password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="password" class="block text-sm font-medium text-gray-700">New Password</label>
                <input type="password" id="password" name="password"
                       class="mt-1 block w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2.5 text-xs font-medium text-gray-700 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                @error('password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-gray-700">Confirm Password</label>
                <input type="password" id="password_confirmation" name="password_confirmation"
                       class="mt-1 block w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2.5 text-xs font-medium text-gray-700 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
            </div>
        </div>

        <div class="flex justify-end pt-4">
            <button type="submit" class="rounded-lg bg-gray-900 px-6 py-3 text-sm font-bold text-white shadow-sm hover:bg-gray-800 transition">
                Update Password
            </button>
        </div>
    </form>

    {{-- Preferences --}}
    <form action="{{ route('dashboard.profile.preferences') }}" method="POST" class="rounded-2xl bg-white p-6 shadow-sm border border-gray-100 space-y-6">
        @csrf
        @method('PUT')

        <h3 class="text-lg font-semibold text-dark">Preferences</h3>

        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <label for="language" class="block text-sm font-medium text-gray-700">Language</label>
                <select id="language" name="language" class="mt-1 block w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2.5 text-xs font-medium text-gray-700 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                    <option value="bn" {{ old('language', $user->preferences?->language ?? 'bn') === 'bn' ? 'selected' : '' }}>বাংলা</option>
                    <option value="en" {{ old('language', $user->preferences?->language ?? 'bn') === 'en' ? 'selected' : '' }}>English</option>
                </select>
            </div>
            <div>
                <label for="currency" class="block text-sm font-medium text-gray-700">Currency</label>
                <select id="currency" name="currency" class="mt-1 block w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2.5 text-xs font-medium text-gray-700 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                    <option value="BDT" {{ old('currency', $user->preferences?->currency ?? 'BDT') === 'BDT' ? 'selected' : '' }}>BDT (৳)</option>
                    <option value="USD" {{ old('currency', $user->preferences?->currency ?? 'BDT') === 'USD' ? 'selected' : '' }}>USD ($)</option>
                </select>
            </div>
            <div>
                <label for="theme" class="block text-sm font-medium text-gray-700">Theme</label>
                <select id="theme" name="theme" class="mt-1 block w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2.5 text-xs font-medium text-gray-700 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                    @foreach(['light' => 'Light', 'dark' => 'Dark', 'system' => 'System'] as $value => $label)
                        <option value="{{ $value }}" {{ old('theme', $user->preferences?->theme ?? 'light') === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="space-y-3">
            <h4 class="font-medium text-dark">Notifications</h4>
            @foreach([
                'email_notifications' => 'Email notifications',
                'sms_notifications' => 'SMS notifications',
                'push_notifications' => 'Push notifications',
            ] as $field => $label)
                <label class="flex items-center gap-3 text-sm text-gray-700">
                    <input type="hidden" name="{{ $field }}" value="0">
                    <input type="checkbox" name="{{ $field }}" value="1"
                           {{ old($field, $user->preferences?->{$field} ?? false) ? 'checked' : '' }}
                           class="rounded border-gray-300 text-primary focus:ring-primary/20">
                    {{ $label }}
                </label>
            @endforeach
        </div>

        <div class="flex justify-end pt-4">
            <button type="submit" class="rounded-lg bg-primary px-6 py-3 text-sm font-bold text-white shadow-sm hover:bg-primary-dark transition">
                Save Preferences
            </button>
        </div>
    </form>
</div>
@endsection
