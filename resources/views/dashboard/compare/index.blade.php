@extends('layouts.dashboard')

@section('title', 'Compare Properties')
@section('header', 'Compare Properties')

@section('header-actions')
    @if($listings->count())
        <form method="POST" action="{{ route('dashboard.compare.clear') }}">
            @csrf
            @method('DELETE')
            <button type="submit" class="rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-600 transition hover:border-red-300 hover:text-red-600">
                Clear Comparison
            </button>
        </form>
    @endif
@endsection

@section('content')
<div class="space-y-6">
    <div class="card">
        <div class="card-body">
            <h4 class="text-xl font-bold text-dark">Compare Properties</h4>
            <p class="text-sm text-muted mt-1 mb-0">Compare up to {{ \App\Http\Controllers\User\CompareController::LIMIT }} saved properties side by side.</p>
        </div>
    </div>

    @if($listings->count())
        <div class="overflow-x-auto rounded-2xl border border-gray-100 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-gray-200">
                <tbody class="divide-y divide-gray-100">
                    <tr>
                        <th class="w-40 bg-gray-50 px-5 py-4 text-left text-xs font-semibold uppercase tracking-wide text-muted">Property</th>
                        @foreach($listings as $listing)
                            <td class="min-w-[220px] px-5 py-4 align-top">
                                <div class="relative">
                                    <div class="aspect-[4/3] overflow-hidden rounded-xl bg-gray-100">
                                        @if($listing->primaryImage)
                                            <img src="{{ Storage::disk('public')->url($listing->primaryImage->thumbnail_path ?: $listing->primaryImage->path) }}" alt="{{ $listing->title }}" class="h-full w-full object-cover">
                                        @else
                                            <div class="flex h-full items-center justify-center text-gray-300">
                                                <i class="material-icons text-[36px]">apartment</i>
                                            </div>
                                        @endif
                                    </div>
                                    <form method="POST" action="{{ route('dashboard.compare.remove', $listing) }}" class="absolute right-2 top-2">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="flex h-7 w-7 items-center justify-center rounded-full bg-white/95 text-red-600 shadow-sm transition hover:bg-red-50" title="Remove">
                                            <i class="material-icons text-[16px]">close</i>
                                        </button>
                                    </form>
                                </div>
                                <a href="{{ $listing->getUrl() }}" class="mt-3 block text-sm font-bold text-dark hover:text-primary">{{ $listing->title }}</a>
                                <p class="mt-1 text-[11px] text-muted">{{ $listing->address }}</p>
                            </td>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="bg-gray-50 px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted">Price</th>
                        @foreach($listings as $listing)
                            <td class="px-5 py-3 text-sm font-bold text-primary">৳{{ number_format((float) $listing->price) }} <span class="text-[10px] font-normal text-muted">/ {{ str_replace('_', ' ', $listing->price_type ?? 'monthly') }}</span></td>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="bg-gray-50 px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted">Type</th>
                        @foreach($listings as $listing)
                            <td class="px-5 py-3 text-sm text-gray-700">{{ $listing->propertyType?->name ?? '-' }} @if($listing->propertySubtype)<span class="text-muted">({{ $listing->propertySubtype->name }})</span>@endif</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="bg-gray-50 px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted">Location</th>
                        @foreach($listings as $listing)
                            <td class="px-5 py-3 text-sm text-gray-700">{{ collect([$listing->area?->name, $listing->district?->name, $listing->division?->name])->filter()->implode(', ') ?: '-' }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="bg-gray-50 px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted">Bedrooms</th>
                        @foreach($listings as $listing)
                            <td class="px-5 py-3 text-sm text-gray-700">{{ $listing->bedrooms ?: '-' }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="bg-gray-50 px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted">Bathrooms</th>
                        @foreach($listings as $listing)
                            <td class="px-5 py-3 text-sm text-gray-700">{{ $listing->bathrooms ?: '-' }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="bg-gray-50 px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted">Area</th>
                        @foreach($listings as $listing)
                            <td class="px-5 py-3 text-sm text-gray-700">{{ $listing->area_sqft ? number_format((float) $listing->area_sqft).' sqft' : '-' }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="bg-gray-50 px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted">Furnishing</th>
                        @foreach($listings as $listing)
                            <td class="px-5 py-3 text-sm capitalize text-gray-700">{{ str_replace('_', ' ', $listing->furnishing_status ?? '-') }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="bg-gray-50 px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-muted">Views</th>
                        @foreach($listings as $listing)
                            <td class="px-5 py-3 text-sm text-gray-700">{{ number_format($listing->stats->view_count ?? 0) }}</td>
                        @endforeach
                    </tr>
                </tbody>
            </table>
        </div>
    @else
        <div class="card">
            <div class="card-body p-12 text-center">
                <i class="material-icons text-gray-300 text-[44px]">compare_arrows</i>
                <h3 class="mt-3 text-lg font-semibold text-dark">No properties to compare</h3>
                <p class="mt-1 text-sm text-muted">Open a property and select “Add to Compare” to build your shortlist.</p>
                <a href="{{ route('listings.index') }}" class="mt-4 inline-flex rounded-lg bg-primary px-5 py-2.5 text-sm font-bold text-white hover:bg-primary-dark transition">Browse Listings</a>
            </div>
        </div>
    @endif
</div>
@endsection
