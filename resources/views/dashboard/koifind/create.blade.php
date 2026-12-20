@extends('layouts.dashboard')
@section('title', 'Post Request')
@section('header', 'Post Request')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="text-xl font-bold text-dark">Post a New Request</h3>
            <p class="mt-1 text-sm text-muted">Tell hunters what you're looking for. They will apply with a completion date and, for negotiable jobs, their bounty offer.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('dashboard.koifind.posts') }}" class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">My Posts</a>
            <a href="{{ route('dashboard.koifind.offers') }}" class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Manage Offers</a>
        </div>
    </div>

    @if($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-disc space-y-1 pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
        <form action="{{ route('dashboard.koifind.store') }}" method="POST" class="space-y-4">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-gray-700">Title *</label>
                    <input type="text" name="title" value="{{ old('title') }}" required placeholder="e.g. 2BR apartment in Dhanmondi under 20k" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary/20">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Property Type</label>
                    <select name="property_type_id" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary/20">
                        <option value="">Any</option>
                        @foreach($propertyTypes as $type)
                            <option value="{{ $type->id }}" @selected(old('property_type_id') == $type->id)>{{ $type->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Type *</label>
                    <select name="listing_type" required class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary/20">
                        <option value="rent" @selected(old('listing_type', 'rent') === 'rent')>Rent</option>
                        <option value="sale" @selected(old('listing_type') === 'sale')>Sale</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Min Budget (৳)</label>
                    <input type="number" name="budget_min" value="{{ old('budget_min') }}" min="0" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary/20">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Max Budget (৳)</label>
                    <input type="number" name="budget_max" value="{{ old('budget_max') }}" min="0" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary/20">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Bedrooms</label>
                    <input type="number" name="bedrooms" value="{{ old('bedrooms') }}" min="0" max="20" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary/20">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Preferred Area</label>
                    <input type="text" name="preferred_area" value="{{ old('preferred_area') }}" placeholder="e.g. Dhanmondi, Mirpur, Uttara" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary/20">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Preferred Move-in Date</label>
                    <input type="date" name="preferred_date" value="{{ old('preferred_date') }}" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary/20">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-gray-700">Additional Requirements</label>
                    <textarea name="description" rows="3" placeholder="Any specific requirements..." class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary/20">{{ old('description') }}</textarea>
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4" x-data="{ negotiable: @js((string) old('bounty_negotiable', '0') === '1') }">
                <h4 class="text-sm font-semibold text-dark">Bounty</h4>
                <p class="mt-1 text-xs text-muted">A fixed bounty must be at least ৳600. If negotiable, hunters offer ৳600–৳10,000 with their application.</p>
                <input type="hidden" name="bounty_negotiable" value="0">
                <label class="mt-3 inline-flex cursor-pointer items-center gap-2 text-sm font-medium text-gray-700">
                    <input type="checkbox" name="bounty_negotiable" value="1" x-model="negotiable" class="rounded border-gray-300 text-primary focus:ring-primary/20" @checked(old('bounty_negotiable'))>
                    Negotiable bounty
                </label>

                <div class="mt-3" x-show="!negotiable">
                    <label class="block text-sm font-medium text-gray-700">Fixed Bounty (৳) *</label>
                    <input type="number" name="bounty" value="{{ old('bounty') }}" min="600" max="1000000" step="1" :required="!negotiable" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary focus:ring-primary/20">
                    <p class="mt-1 text-xs text-muted">Minimum ৳600.</p>
                </div>

                <p class="mt-2 text-xs text-primary" x-show="negotiable" style="display: none;">Hunters will offer ৳600–৳10,000 with their application. You can accept the offer you prefer.</p>
            </div>

            <button type="submit" class="rounded-lg bg-primary px-6 py-3 text-sm font-bold text-white transition hover:bg-primary-dark">Post a New Request</button>
        </form>
    </div>
</div>
@endsection
