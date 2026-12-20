@extends('layouts.dashboard')
@section('title', 'KoiFind')
@section('header', 'KoiFind')

@section('content')
<div class="space-y-8">
    @if(session('success'))
        <div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('success') }}</div>
    @endif

    {{-- Create New Request --}}
    <div class="rounded-2xl bg-white p-6 shadow-sm border border-gray-100">
        <h3 class="text-lg font-semibold text-dark">Create KoiFind Request</h3>
        <p class="mt-1 text-sm text-muted">Tell us what you're looking for and agents will contact you with matching properties.</p>

        @if($errors->any())
            <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('dashboard.koifind.store') }}" method="POST" class="mt-4 space-y-4">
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
            <button type="submit" class="rounded-lg bg-primary px-6 py-3 text-sm font-bold text-white hover:bg-primary-dark transition">Submit Request</button>
        </form>
    </div>

    {{-- Previous Requests --}}
    @if($requests->count())
        <div>
            <h3 class="text-lg font-semibold text-dark mb-4">Previous Requests</h3>
            <div class="space-y-4">
                @foreach($requests as $req)
                    @php
                        $statusStyles = [
                            'pending' => 'bg-amber-50 text-amber-700',
                            'assigned' => 'bg-blue-50 text-blue-700',
                            'in_progress' => 'bg-indigo-50 text-indigo-700',
                            'completed' => 'bg-green-50 text-green-700',
                            'cancelled' => 'bg-gray-100 text-gray-600',
                        ];
                    @endphp
                    <a href="{{ route('dashboard.koifind.show', $req) }}" class="block rounded-2xl bg-white p-4 shadow-sm border border-gray-100 hover:border-primary/30 transition">
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <h4 class="font-medium text-dark">{{ $req->title }}</h4>
                                <p class="text-sm text-muted mt-1">
                                    {{ ucfirst($req->listing_type) }} · {{ $req->budget_min ? '৳'.number_format((float) $req->budget_min) : 'Any' }} – {{ $req->budget_max ? '৳'.number_format((float) $req->budget_max) : 'Any' }}
                                    · {{ $req->candidates_count ?? $req->candidates->count() }} candidates
                                </p>
                            </div>
                            <span class="inline-flex shrink-0 rounded-full px-2 py-1 text-xs font-medium {{ $statusStyles[$req->status] ?? 'bg-gray-50 text-gray-700' }}">{{ ucwords(str_replace('_', ' ', $req->status)) }}</span>
                        </div>
                    </a>
                @endforeach
            </div>
            <div class="mt-4">{{ $requests->links() }}</div>
        </div>
    @endif
</div>
@endsection
