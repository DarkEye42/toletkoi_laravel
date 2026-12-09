@extends('layouts.dashboard')

@section('title', 'Search History')
@section('header', 'Search History')

@section('content')
<div class="space-y-6">
    <div class="card">
        <div class="card-body">
            <h4 class="text-xl font-bold text-dark">Search History</h4>
            <p class="text-sm text-muted mt-1 mb-0">Properties you recently viewed while searching for a home.</p>
        </div>
    </div>

    <div class="card">
        <div class="divide-y divide-gray-100">
            @forelse($views as $view)
                @php $listing = $view->listing; @endphp
                <div class="flex items-center gap-4 px-4 py-4">
                    @if($listing->primaryImage)
                        <img src="{{ Storage::disk('public')->url($listing->primaryImage->thumbnail_path ?: $listing->primaryImage->path) }}" alt="{{ $listing->title }}" class="h-16 w-20 rounded-lg object-cover">
                    @else
                        <div class="h-16 w-20 rounded-lg bg-primary/5 flex items-center justify-center">
                            <i class="material-icons text-primary/40">apartment</i>
                        </div>
                    @endif
                    <div class="min-w-0 flex-1">
                        <a href="{{ $listing->getUrl() }}" class="block truncate text-sm font-semibold text-dark hover:text-primary transition-colors">{{ $listing->title }}</a>
                        <p class="text-[11px] text-muted mb-0">{{ $listing->address }}</p>
                        <p class="text-[11px] text-muted mb-0">Viewed {{ $view->created_at->diffForHumans() }}</p>
                    </div>
                    <p class="text-sm font-bold text-dark mb-0 shrink-0">৳{{ number_format($listing->price) }}</p>
                </div>
            @empty
                <div class="p-10 text-center">
                    <i class="material-icons text-gray-300 text-[40px]">history</i>
                    <p class="text-sm font-semibold text-dark mt-2 mb-1">No viewing history yet</p>
                    <p class="text-xs text-muted mb-3">Properties you open will appear here.</p>
                    <a href="{{ route('listings.index') }}" class="btn btn-primary btn-sm">Browse Listings</a>
                </div>
            @endforelse
        </div>
        @if($views->hasPages())
            <div class="p-4">{{ $views->links() }}</div>
        @endif
    </div>
</div>
@endsection
