@extends('layouts.dashboard')

@section('title', 'My Listings')
@section('header', 'My Listings')

@section('header-actions')
<a href="{{ route('dashboard.listings.create') }}" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-dark transition">
     New Listing
</a>
@endsection

@section('content')
@if($listings->count())
    <div class="overflow-hidden rounded-2xl bg-white shadow-sm border border-gray-100">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-muted">Property</th>
                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-muted">Type</th>
                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-muted">Price</th>
                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-muted">Views</th>
                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-muted">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-muted">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @foreach($listings as $listing)
                    <tr class="hover:bg-gray-50">
                        <td class="whitespace-nowrap px-6 py-4">
                            <div class="flex items-center gap-3">
                                @if($listing->images->count())
                                    <img src="{{ Storage::disk('public')->url($listing->images->first()->path) }}" class="h-12 w-12 rounded-lg object-cover">
                                @else
                                    <div class="h-12 w-12 rounded-lg bg-gray-100 flex items-center justify-center text-gray-400 text-xl"></div>
                                @endif
                                <div>
                                    <p class="font-medium text-dark">{{ Str::limit($listing->title, 35) }}</p>
                                    <p class="text-xs text-muted">{{ $listing->created_at->format('M j, Y') }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="whitespace-nowrap px-6 py-4 text-sm text-muted">{{ $listing->propertyType->name ?? '-' }}</td>
                        <td class="whitespace-nowrap px-6 py-4 text-sm font-medium text-dark">৳{{ number_format($listing->price) }}</td>
                        <td class="whitespace-nowrap px-6 py-4 text-sm text-muted">{{ number_format($listing->stats->view_count ?? 0) }}</td>
                        <td class="whitespace-nowrap px-6 py-4">
                            <span class="inline-flex rounded-full px-2 py-1 text-xs font-medium
                                {{ $listing->status === 'active' ? 'bg-green-50 text-green-700' : '' }}
                                {{ $listing->status === 'pending' ? 'bg-yellow-50 text-yellow-700' : '' }}
                                {{ $listing->status === 'rejected' ? 'bg-red-50 text-red-700' : '' }}
                                {{ $listing->status === 'expired' ? 'bg-orange-50 text-orange-700' : '' }}
                                {{ in_array($listing->status, ['inactive', 'archived'], true) ? 'bg-gray-50 text-gray-700' : '' }}">
                                {{ $listing->statusLabel() }}
                            </span>
                            @include('dashboard.listings.partials.expiry', ['listing' => $listing, 'class' => 'mt-1 text-[11px]'])
                            @if($listing->status === 'rejected' && $listing->rejection_reason)
                                <p class="mt-1 max-w-[220px] text-[11px] text-red-600">{{ $listing->rejection_reason }}</p>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-6 py-4 text-sm">
                            <div class="flex items-center gap-2">
                                <a href="{{ route('dashboard.listings.show', $listing) }}" class="inline-flex items-center justify-center rounded-lg p-1.5 text-muted hover:bg-gray-100 hover:text-dark transition" title="Preview">
                                    <i class="material-icons text-[18px]">preview</i>
                                </a>
                                <a href="{{ route('dashboard.listings.analytics', $listing) }}" class="inline-flex items-center justify-center rounded-lg p-1.5 text-indigo-600 hover:bg-indigo-50 transition" title="Analytics">
                                    <i class="material-icons text-[18px]">insights</i>
                                </a>
                                @if($listing->status === 'active')
                                    <a href="{{ $listing->getUrl() }}" target="_blank" rel="noopener" class="inline-flex items-center justify-center rounded-lg p-1.5 text-muted hover:bg-gray-100 hover:text-dark transition" title="Public Page">
                                        <i class="material-icons text-[18px]">open_in_new</i>
                                    </a>
                                @endif
                                <a href="{{ route('dashboard.listings.edit', $listing) }}" class="inline-flex items-center justify-center rounded-lg p-1.5 text-primary hover:bg-primary/10 transition" title="Edit">
                                    <i class="material-icons text-[18px]">edit</i>
                                </a>
                                @if($listing->status === 'active' && $listing->promotions->isEmpty())
                                    <a href="{{ route('dashboard.listings.promote', $listing) }}" class="inline-flex items-center justify-center rounded-lg p-1.5 text-amber-600 hover:bg-amber-50 transition" title="Promote">
                                        <i class="material-icons text-[18px]">campaign</i>
                                    </a>
                                @endif
                                @if($listing->canBeReactivated())
                                    <form action="{{ route('dashboard.listings.reactivate', $listing) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="rounded-lg bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary hover:bg-primary hover:text-white transition" title="Reactivate">Reactivate</button>
                                    </form>
                                @endif
                                <form action="{{ route('dashboard.listings.duplicate', $listing) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center justify-center rounded-lg p-1.5 text-blue-600 hover:bg-blue-50 transition" title="Duplicate">
                                        <i class="material-icons text-[18px]">content_copy</i>
                                    </button>
                                </form>
                                <form action="{{ route('dashboard.listings.destroy', $listing) }}" method="POST" class="inline"
                                      onsubmit="return confirm('Are you sure you want to delete this listing?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center justify-center rounded-lg p-1.5 text-red-600 hover:bg-red-50 transition" title="Delete">
                                        <i class="material-icons text-[18px]">delete_outline</i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-6">
        {{ $listings->links() }}
    </div>
@else
    <div class="rounded-2xl bg-white p-12 text-center shadow-sm border border-gray-100">
        <div class="text-4xl"></div>
        <h3 class="mt-4 text-lg font-semibold text-dark">No listings yet</h3>
        <p class="mt-2 text-muted">Start by creating your first property listing.</p>
        <a href="{{ route('dashboard.listings.create') }}" class="mt-4 inline-flex rounded-lg bg-primary px-6 py-3 text-sm font-bold text-white hover:bg-primary-dark transition">
             Create Listing
        </a>
    </div>
@endif
@endsection
