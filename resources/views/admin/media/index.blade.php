@extends('layouts.admin')

@section('title', 'Media Library')
@section('header', 'Media Library')

@section('content')
    @php
        $formatBytes = function (int $bytes): string {
            if ($bytes >= 1048576) {
                return round($bytes / 1048576, 2) . ' MB';
            }

            if ($bytes >= 1024) {
                return round($bytes / 1024) . ' KB';
            }

            return $bytes . ' B';
        };
    @endphp

    <div class="space-y-6">

        {{-- Storage stats --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="card">
                <div class="card-body p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-muted mb-1">Total images</p>
                    <p class="text-2xl font-bold text-dark mb-0">{{ number_format($stats['count']) }}</p>
                    <p class="text-[11px] text-muted mt-1 mb-0">{{ $formatBytes($stats['bytes']) }} recorded</p>
                </div>
            </div>
            <div class="card">
                <div class="card-body p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-muted mb-1">Disk usage</p>
                    <p class="text-2xl font-bold text-dark mb-0">{{ $formatBytes($stats['disk_bytes']) }}</p>
                    <p class="text-[11px] text-muted mt-1 mb-0">listings/ directory</p>
                </div>
            </div>
            <div class="card">
                <div class="card-body p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-muted mb-1">Orphaned files</p>
                    <p class="text-2xl font-bold {{ $stats['orphan_count'] > 0 ? 'text-danger' : 'text-dark' }} mb-0">
                        {{ number_format($stats['orphan_count']) }}
                    </p>
                    <p class="text-[11px] text-muted mt-1 mb-0">{{ $formatBytes($stats['orphan_bytes']) }} unreferenced</p>
                </div>
            </div>
            <div class="card">
                <div class="card-body p-4 flex flex-col justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wide text-muted mb-1">Maintenance</p>
                        <p class="text-[11px] text-muted mt-1 mb-0">Remove files with no database record.</p>
                    </div>
                    <form method="POST" action="{{ route('admin.media.clean-orphans') }}" class="mt-3"
                        onsubmit="return confirm('Delete every file that no image record references?')">
                        @csrf
                        <button type="submit" class="btn btn-sm w-full {{ $stats['orphan_count'] > 0 ? 'btn-danger' : 'btn-light' }}"
                            {{ $stats['orphan_count'] === 0 ? 'disabled' : '' }}>
                            Clean orphans
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Filters --}}
        <form method="GET" action="{{ route('admin.media.index') }}" class="card">
            <div class="card-body p-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <div class="relative lg:col-span-2">
                        <i
                            class="material-icons absolute left-3 top-1/2 -translate-y-1/2 text-gray-300 text-[18px] pointer-events-none">search</i>
                        <input type="text" name="q" value="{{ request('q') }}"
                            placeholder="Search filename or listing title..."
                            class="w-full pl-10 pr-4 py-2.5 bg-gray-50 border-gray-200 rounded-xl text-xs font-medium text-dark focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary placeholder:text-gray-400">
                    </div>

                    <select name="owner_id"
                        class="w-full px-3 py-2.5 bg-gray-50 border-gray-200 rounded-xl text-xs font-medium text-gray-600 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary cursor-pointer">
                        <option value="">All owners</option>
                        @foreach ($owners as $owner)
                            <option value="{{ $owner->id }}"
                                {{ (string) request('owner_id') === (string) $owner->id ? 'selected' : '' }}>
                                {{ $owner->name }}
                            </option>
                        @endforeach
                    </select>

                    <div class="flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm flex-1">Filter</button>
                        @if (request()->hasAny(['q', 'owner_id']))
                            <a href="{{ route('admin.media.index') }}" class="btn btn-light btn-sm">Clear</a>
                        @endif
                    </div>
                </div>
            </div>
        </form>

        {{-- Media grid --}}
        <div class="card">
            <div class="card-header flex items-center justify-between">
                <h5 class="text-base font-bold text-dark mb-0">
                    {{ $images->total() }} image{{ $images->total() == 1 ? '' : 's' }}
                </h5>
                @if (request()->hasAny(['q', 'owner_id']))
                    <a href="{{ route('admin.media.index') }}"
                        class="text-xs font-semibold text-primary hover:text-primary-dark transition-colors">Clear
                        filters</a>
                @endif
            </div>

            @if ($images->count())
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 p-4">
                    @foreach ($images as $image)
                        <div class="rounded-2xl border border-gray-100 bg-white overflow-hidden group">
                            <div class="aspect-[4/3] bg-gray-50 overflow-hidden">
                                <img src="{{ $image->getThumbnailUrl() }}" alt="{{ $image->original_name }}"
                                    loading="lazy"
                                    class="h-full w-full object-cover group-hover:scale-105 transition-transform duration-300">
                            </div>
                            <div class="p-4 space-y-2">
                                <p class="text-xs font-bold text-dark truncate mb-0"
                                    title="{{ $image->original_name }}">
                                    {{ $image->original_name ?: 'Untitled image' }}
                                </p>
                                <a href="{{ route('admin.listings.show', $image->listing) }}"
                                    class="block text-[11px] font-medium text-primary truncate hover:underline">
                                    {{ $image->listing->title }}
                                </a>
                                <div class="flex items-center justify-between text-[10px] text-muted">
                                    <span class="truncate">{{ $image->listing->user?->name ?? 'Unknown owner' }}</span>
                                    <span class="shrink-0">{{ $image->getReadableSize() ?? '—' }}</span>
                                </div>
                                <div class="flex items-center justify-between text-[10px] text-muted">
                                    <span>{{ $image->width }}×{{ $image->height }}</span>
                                    @if ($image->is_primary)
                                        <span class="bg-primary/10 text-primary px-2 py-0.5 rounded-full font-bold">Primary</span>
                                    @endif
                                </div>
                                <form method="POST" action="{{ route('admin.media.destroy', $image) }}"
                                    onsubmit="return confirm('Delete this image? The file and its thumbnail are removed permanently.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="w-full rounded-lg border border-danger/20 bg-danger/5 px-3 py-2 text-[11px] font-bold text-danger hover:bg-danger hover:text-white transition-colors">
                                        Delete image
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="px-4 py-3 border-t border-gray-100">
                    {{ $images->links() }}
                </div>
            @else
                <div class="p-10 text-center">
                    <i class="material-icons text-gray-300 text-[40px]">perm_media</i>
                    <p class="text-sm font-semibold text-dark mt-2 mb-1">No images found</p>
                    <p class="text-xs text-muted mb-0">
                        {{ request()->hasAny(['q', 'owner_id']) ? 'Try clearing the filters.' : 'Listing uploads will appear here.' }}
                    </p>
                </div>
            @endif
        </div>
    </div>
@endsection
