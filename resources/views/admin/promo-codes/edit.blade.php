<!blade>
@extends('layouts.admin')

@section('content')
<div class="max-w-2xl mx-auto">
    <h1 class="text-2xl font-bold mb-4">Edit Promo Code</h1>

    <form method="POST" action="{{ route('admin.promo-codes.update', $promoCode->id) }}">
        @csrf @method('PUT')

        <div class="mb-4">
            <label class="block text-sm font-medium mb-1">Code</label>
            <input type="text" name="code" required class="w-full border rounded px-3 py-2" value="{{ $promoCode->code }}" readonly />
            <input type="hidden" name="original_code" value="{{ $promoCode->code }}">
        </div>

        <div class="mb-4">
            <label class="block text-sm font-medium mb-1">Type</label>
            <select name="type" required class="w-full border rounded px-3 py-2">
                <option value="percent" {{ $promoCode->type == 'percent' ? 'selected' : '' }}>Percent</option>
                <option value="fixed" {{ $promoCode->type == 'fixed' ? 'selected' : '' }}>Fixed</option>
            </select>
        </div>

        <div class="mb-4">
            <label class="block text-sm font-medium mb-1">Value</label>
            <input type="number" name="value" step="0.01" required class="w-full border rounded px-3 py-2" value="{{ $promoCode->value }}" />
        </div>

        <div class="mb-4">
            <label class="block text-sm font-medium mb-1">Applies To</label>
            <select name="applies_to[]" multiple required class="w-full border rounded px-3 py-2">
                <option value="credit_package" {{ in_array('credit_package', $promoCode->applies_to) ? 'selected' : '' }}>Credit Package</option>
                <option value="subscription" {{ in_array('subscription', $promoCode->applies_to) ? 'selected' : '' }}>Subscription</option>
            </select>
        </div>

        <div class="mb-4">
            <label class="block text-sm font-medium mb-1">Per User Limit</label>
            <input type="number" name="per_user_limit" min="1" required class="w-full border rounded px-3 py-2" value="{{ $promoCode->per_user_limit }}" />
        </div>

        <div class="mb-4">
            <label class="block text-sm font-medium mb-1">Max Redemptions</label>
            <input type="number" name="max_redemptions" min="1" class="w-full border rounded px-3 py-2" value="{{ $promoCode->max_redemptions ?? '' }}" />
        </div>

        <div class="mb-4">
            <label class="block text-sm font-medium mb-1">Starts At</label>
            <input type="date" name="starts_at" required class="w-full border rounded px-3 py-2" value="{{ $promoCode->starts_at->format('Y-m-d') }}" />
        </div>

        <div class="mb-4">
            <label class="block text-sm font-medium mb-1">Ends At</label>
            <input type="date" name="ends_at" class="w-full border rounded px-3 py-2" value="{{ $promoCode->ends_at ? $promoCode->ends_at->format('Y-m-d') : '' }}" />
        </div>

        <div class="mb-6">
            <button type="submit" class="btn-primary">Update Promo Code</button>
            <a href="{{ route('admin.promo-codes.index') }}" class="text-secondary">Cancel</a>
        </div>
    </form>
</div>