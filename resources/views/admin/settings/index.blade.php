@extends('layouts.admin')

@section('title', 'Platform Settings')
@section('header', 'Platform Settings')

@section('content')
<form method="POST" action="{{ route('admin.settings.update') }}" class="max-w-4xl space-y-6">
    @csrf
    @method('PUT')

    @if($errors->any())
        <div class="rounded-xl bg-danger-light p-4 text-xs text-danger">
            <ul class="list-disc pl-4 space-y-1 mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        <div class="card-header">
            <h5 class="text-base font-bold text-dark mb-0">General &amp; Contact</h5>
        </div>
        <div class="card-body grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label">Site Name *</label>
                <input type="text" name="site_name" value="{{ old('site_name', $settings['site_name'] ?? 'ToLetKoi') }}" required class="input">
            </div>
            <div>
                <label class="label">Site Tagline</label>
                <input type="text" name="site_tagline" value="{{ old('site_tagline', $settings['site_tagline'] ?? '') }}" class="input">
            </div>
            <div>
                <label class="label">Contact Email *</label>
                <input type="email" name="contact_email" value="{{ old('contact_email', $settings['contact_email'] ?? '') }}" required class="input">
            </div>
            <div>
                <label class="label">Contact Phone</label>
                <input type="text" name="contact_phone" value="{{ old('contact_phone', $settings['contact_phone'] ?? '') }}" class="input">
            </div>
            <div class="sm:col-span-2">
                <label class="label">Contact Address</label>
                <input type="text" name="contact_address" value="{{ old('contact_address', $settings['contact_address'] ?? '') }}" class="input">
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="text-base font-bold text-dark mb-0">Property Rental &amp; Monetization Rules</h5>
        </div>
        <div class="card-body grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label">Default Listing Duration (days) *</label>
                <input type="number" name="default_listing_duration" min="1" max="365" value="{{ old('default_listing_duration', $settings['default_listing_duration'] ?? 30) }}" required class="input">
            </div>
            <div>
                <label class="label">Expired Retention Period (days) *</label>
                <input type="number" name="listing_retention_days" min="7" max="365" value="{{ old('listing_retention_days', $settings['listing_retention_days'] ?? 60) }}" required class="input">
            </div>
            <div>
                <label class="label">Contact Unlock Cost (credits) *</label>
                <input type="number" name="contact_unlock_credits" min="0" max="500" value="{{ old('contact_unlock_credits', $settings['contact_unlock_credits'] ?? 5) }}" required class="input">
            </div>
            <div>
                <label class="label">Max Images per Listing *</label>
                <input type="number" name="max_images_per_listing" min="1" max="12" value="{{ old('max_images_per_listing', $settings['max_images_per_listing'] ?? 6) }}" required class="input">
            </div>
            <div>
                <label class="label">Max Image Upload Size (KB) *</label>
                <input type="number" name="max_image_size_kb" min="256" max="10240" value="{{ old('max_image_size_kb', $settings['max_image_size_kb'] ?? 5120) }}" required class="input">
            </div>
            <div>
                <label class="label">Default Launch Division</label>
                <select name="launch_division_id" class="input">
                    <option value="">All Divisions</option>
                    @foreach($divisions as $division)
                        <option value="{{ $division->id }}" @selected((string) old('launch_division_id', $settings['launch_division_id'] ?? '') === (string) $division->id)>{{ $division->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">Default Locale *</label>
                <select name="default_locale" class="input">
                    <option value="en" @selected(old('default_locale', $settings['default_locale'] ?? 'en') === 'en')>English (en)</option>
                    <option value="bn" @selected(old('default_locale', $settings['default_locale'] ?? 'en') === 'bn')>Bangla (bn)</option>
                </select>
            </div>
            <div class="flex items-center pt-6">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="hidden" name="listing_approval_required" value="0">
                    <input type="checkbox" name="listing_approval_required" value="1"
                           @checked(old('listing_approval_required', ($settings['listing_approval_required'] ?? 'true') === 'true'))
                           class="h-4 w-4 rounded border-gray-300 text-primary">
                    <span class="text-sm font-medium text-dark">Require admin approval before publishing listings</span>
                </label>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="text-base font-bold text-dark mb-0">SEO Defaults</h5>
        </div>
        <div class="card-body space-y-4">
            <div>
                <label class="label">Default Meta Title</label>
                <input type="text" name="meta_title" value="{{ old('meta_title', $settings['meta_title'] ?? '') }}" class="input">
            </div>
            <div>
                <label class="label">Default Meta Description</label>
                <textarea name="meta_description" rows="3" class="input">{{ old('meta_description', $settings['meta_description'] ?? '') }}</textarea>
            </div>
        </div>
    </div>

    <div class="flex justify-end">
        <button type="submit" class="btn btn-primary">Save Settings</button>
    </div>
</form>
@endsection
